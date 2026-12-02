#!/usr/bin/env python3
"""Find RTSP cameras (CCTV) on the local network: IP, port, and a brand guess. Never logs in, never sends a password.

    python scripts/cari_kamera.py                  # scan the /24 subnet of this laptop
    python scripts/cari_kamera.py --subnet 192.168.88.0
    python scripts/cari_kamera.py --ip 192.168.88.94

Ports: 554 (Hikvision/EZVIZ/most CCTV), 8554 (BARDI and others). A camera that answers "401 Unauthorized" needs its
password / verification code: the owner types it into .env (RCIS_RTSP_URL / RCIS_RTSP_URL_N), never into chat or git.
Light: one TCP connect per address (0.4 s timeout) and one unauthenticated RTSP DESCRIBE per open port.
"""

from __future__ import annotations

import argparse
import re
import socket
import sys
from concurrent.futures import ThreadPoolExecutor

PORTS = (554, 8554)


def parse_reply(text: str) -> dict:
    """Status line, Server header and Digest realm of an RTSP reply (empty strings when missing)."""
    status = re.match(r"RTSP/1\.\d\s+(\d{3}\s*[^\r\n]*)", text or "")
    server = re.search(r"^Server:\s*([^\r\n]+)", text or "", re.I | re.M)
    realm = re.search(r'realm="([^"]*)"', text or "", re.I)
    return {"status": status.group(1).strip() if status else "", "server": server.group(1).strip() if server else "",
            "realm": realm.group(1) if realm else ""}


def guess_brand(port: int, info: dict) -> str:
    if not info["status"]:
        return "port terbuka, tidak menjawab RTSP"
    if info["status"].startswith("401"):
        if re.fullmatch(r"[0-9a-f]{12}", info["realm"].lower()) or "hik" in (info["realm"] + info["server"]).lower():
            return "Hikvision/EZVIZ (butuh password/verification code)"
        return "kamera RTSP, butuh password"
    if info["status"].startswith("200"):
        return f"kamera RTSP port {port}" + (" (mis. BARDI)" if port == 8554 else "") + ", tanpa password?"
    return f"RTSP menjawab {info['status']}"


def subnet_hosts(ip: str) -> list[str]:
    base = ip.rsplit(".", 1)[0]
    return [f"{base}.{i}" for i in range(1, 255) if f"{base}.{i}" != ip]


def own_ip() -> str:
    """This laptop's LAN address (UDP connect sends no packet)."""
    s = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
    try:
        s.connect(("10.255.255.255", 1))
        return s.getsockname()[0]
    finally:
        s.close()


def probe(ip: str, port: int, timeout: float = 0.4) -> dict | None:
    try:
        with socket.create_connection((ip, port), timeout=timeout) as c:
            c.settimeout(2)
            c.sendall(f"DESCRIBE rtsp://{ip}:{port}/ RTSP/1.0\r\nCSeq: 2\r\nAccept: application/sdp\r\n\r\n".encode())
            try:
                reply = c.recv(2048).decode("latin-1")
            except OSError:
                reply = ""
    except OSError:
        return None
    info = parse_reply(reply)
    return {"ip": ip, "port": port, **info, "dugaan": guess_brand(port, info)}


def main() -> int:
    ap = argparse.ArgumentParser(description=__doc__.split("\n\n")[0])
    ap.add_argument("--subnet", help="alamat mana pun di subnet /24, mis. 192.168.88.0 (bawaan: subnet laptop ini)")
    ap.add_argument("--ip", help="cek satu alamat saja")
    a = ap.parse_args()
    me = own_ip()
    hosts = [a.ip] if a.ip else subnet_hosts(a.subnet or me)
    print(f"Laptop: {me}. Memeriksa {len(hosts)} alamat, port {', '.join(map(str, PORTS))} ...", flush=True)
    with ThreadPoolExecutor(64) as ex:
        found = [r for r in ex.map(lambda hp: probe(*hp), [(h, p) for h in hosts for p in PORTS]) if r]
    if not found:
        print("Tidak ada kamera RTSP. Cek: laptop di Wi-Fi yang sama dengan kamera? kamera menyala? (kamera yang "
              "tersambung ke Wi-Fi NVR tidak terlihat dari Wi-Fi kantor)")
        return 1
    print(f"\n{'IP':<16}{'Port':<6}{'Jawaban':<22}Dugaan")
    for r in sorted(found, key=lambda r: tuple(map(int, r["ip"].split(".")))):
        print(f"{r['ip']:<16}{r['port']:<6}{(r['status'] or '-')[:21]:<22}{r['dugaan']}")
    print("\nAlamat RTSP: Hikvision/EZVIZ rtsp://admin:<KODE>@IP:554/Streaming/Channels/102 (101 = kualitas penuh); "
          "BARDI rtsp://<user>:<pass>@IP:8554/... . Isi sendiri di .env, jangan ditulis di chat/git.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
