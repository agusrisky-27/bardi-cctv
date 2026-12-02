"""scripts/cari_kamera.py: find RTSP cameras on the local network without logging in."""

import importlib.util
from pathlib import Path

_spec = importlib.util.spec_from_file_location("cari_kamera", Path(__file__).parents[2] / "scripts" / "cari_kamera.py")
kam = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(kam)


def test_hikvision_ezviz_reply_is_recognised_from_the_mac_realm():
    reply = ('RTSP/1.0 401 Unauthorized\r\nCSeq: 2\r\n'
             'WWW-Authenticate: Digest realm="bcbac2d1a9f3", nonce="abc", stale="FALSE"\r\n\r\n')
    info = kam.parse_reply(reply)
    assert info["status"] == "401 Unauthorized"
    assert info["realm"] == "bcbac2d1a9f3"
    assert kam.guess_brand(554, info) == "Hikvision/EZVIZ (butuh password/verification code)"


def test_open_stream_and_unknown_replies():
    assert kam.parse_reply("RTSP/1.0 200 OK\r\nServer: Rtsp Server/3.0\r\n\r\n") == {
        "status": "200 OK", "server": "Rtsp Server/3.0", "realm": ""}
    assert kam.guess_brand(8554, kam.parse_reply("RTSP/1.0 200 OK\r\n\r\n")) == "kamera RTSP port 8554 (mis. BARDI), tanpa password?"
    assert kam.parse_reply("") == {"status": "", "server": "", "realm": ""}
    assert kam.guess_brand(554, kam.parse_reply("")) == "port terbuka, tidak menjawab RTSP"


def test_subnet_hosts_skip_own_address():
    hosts = kam.subnet_hosts("192.168.88.37")
    assert len(hosts) == 253 and "192.168.88.37" not in hosts and hosts[0] == "192.168.88.1"
