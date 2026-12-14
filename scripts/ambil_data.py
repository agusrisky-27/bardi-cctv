"""Download the models and the demo videos from the team Google Drive folder 'deteksi' and put them in place.

    python scripts/ambil_data.py                 # link from RCIS_DATA_DRIVE_URL in .env
    python scripts/ambil_data.py LINK_FOLDER     # or the link itself

The link is shared privately (WhatsApp), never written in the repo: the dining-room clips show guests' faces.
Files already present are kept. Works on Windows, macOS and Linux (needs `pip install gdown`).
"""

import os
import shutil
import sys
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
# Drive file name -> path in the project (scripts/uji.sh demo and scripts/demo.py use these paths)
# Kitchen/parking = source videos; the demo clips with simulated hours are cut from them by scripts/buat_klip_demo.py
VIDEOS = {
    "uji_13_dapur_restoran.mp4": "data/videos/uji_13_dapur_restoran.mp4",
    "uji_19_dapur_vietnam.mp4": "data/videos/uji_19_dapur_vietnam.mp4",
    "cctv3_parkiran.mp4": "data/videos/uji_16_parkir_mobil_jepang.mp4",
    "uji_16_parkir_mobil_jepang.mp4": "data/videos/uji_16_parkir_mobil_jepang.mp4",
    # CCTV 2 Social Monkey: the DVR clock said 05:04 (outside opening hours), the clip name sets the demo clock
    "ch14_20261107050425.mp4": "data/videos/socialmonkey_ch14/ch14_20261107120425.mp4",
    "ch14_20261107120425.mp4": "data/videos/socialmonkey_ch14/ch14_20261107120425.mp4",
}
CLIPS_ZIPS = {
    "cctv1_ruang_makan.zip": "data/videos/bababistro/Floor_utama_A5_12",
    "cctv2_socialmonkey.zip": "data/videos/socialmonkey_ch14",
}


def place(downloaded: Path, root: Path) -> list:
    """Move every known file from the downloaded folder (any depth) into the project. Returns what was placed."""
    done = []

    def put(src: Path, dst: Path) -> None:
        if dst.exists():
            print(f"  sudah ada, dilewati: {dst.relative_to(root)}")
            return
        dst.parent.mkdir(parents=True, exist_ok=True)
        shutil.move(str(src), dst)
        done.append(dst)
        print(f"  ok: {dst.relative_to(root)}")

    for f in sorted(p for p in downloaded.rglob("*") if p.is_file()):
        if f.suffix == ".pt":
            put(f, root / "models" / f.name)
        elif f.name.endswith(".mlpackage.zip"):  # CoreML (Mac only): a folder, zipped with ditto --keepParent
            pkg = root / "models" / f.name[:-len(".zip")]
            if pkg.exists():
                print(f"  sudah ada, dilewati: {pkg.relative_to(root)}")
                continue
            with zipfile.ZipFile(f) as z:
                for name in z.namelist():
                    parts = Path(name).parts
                    if name.endswith("/") or parts[0] != pkg.name or ".." in parts:
                        continue  # only files under <name>.mlpackage/, nothing outside models/
                    dst = root / "models" / Path(*parts)
                    dst.parent.mkdir(parents=True, exist_ok=True)
                    dst.write_bytes(z.read(name))
            done.append(pkg)
            print(f"  ok: {pkg.relative_to(root)}")
        elif f.name in VIDEOS:
            put(f, root / VIDEOS[f.name])
        elif f.name.startswith("ch14_20261107") and f.suffix == ".mp4":
            put(f, root / "data/videos/socialmonkey_ch14" / f.name)
        elif f.name in CLIPS_ZIPS:
            out = root / CLIPS_ZIPS[f.name]
            out.mkdir(parents=True, exist_ok=True)
            with zipfile.ZipFile(f) as z:
                for name in z.namelist():
                    clip = Path(name).name  # flat: a "../" in the zip cannot leave the clip folder
                    if clip.endswith(".mp4"):
                        with z.open(name) as src:
                            dst = out / clip
                            if not dst.exists():
                                dst.write_bytes(src.read())
                                done.append(dst)
            print(f"  ok: {CLIPS_ZIPS[f.name]}/ ({len(list(out.glob('*.mp4')))} klip)")
    return done


def _drive_url() -> str:
    if len(sys.argv) > 1:
        return sys.argv[1]
    sys.path.insert(0, str(ROOT / "src"))
    from rcis.config.settings import load_dotenv
    load_dotenv()
    return os.environ.get("RCIS_DATA_DRIVE_URL", "").strip()


def main() -> int:
    url = _drive_url()
    if not url:
        print("Link folder Drive 'deteksi' belum ada. Isi RCIS_DATA_DRIVE_URL di .env (minta link ke Risky), "
              "atau: python scripts/ambil_data.py LINK")
        return 1
    try:
        import gdown
    except ImportError:
        print("gdown belum terpasang: pip install gdown")
        return 1
    tmp = ROOT / "data" / "unduhan_deteksi"  # kept on failure: running again resumes the ±3 GB download
    print("Mengunduh folder Drive 'deteksi' (±3 GB, bisa lama)...")
    if not gdown.download_folder(url, output=str(tmp), quiet=False, resume=True):
        print("Unduhan gagal. Cek link (akses: 'Siapa saja yang memiliki link') dan internet, lalu jalankan lagi.")
        return 1
    placed = place(tmp, ROOT)
    shutil.rmtree(tmp, ignore_errors=True)
    print(f"Selesai: {len(placed)} file baru.")
    print("Membuat klip demo dapur/parkiran (jam simulasi)...")
    import subprocess
    return subprocess.call([sys.executable, str(ROOT / "scripts" / "buat_klip_demo.py")])


if __name__ == "__main__":
    sys.exit(main())
