"""scripts/pasang.py: the .env editing it does must keep the owner's existing values and comments."""

import importlib.util
from pathlib import Path

spec = importlib.util.spec_from_file_location("pasang", Path(__file__).resolve().parents[2] / "scripts" / "pasang.py")
pasang = importlib.util.module_from_spec(spec)
spec.loader.exec_module(pasang)


def test_set_env_replaces_values_keeps_comments_and_appends_new_keys():
    text = "# MySQL\nRCIS_MYSQL_HOST=127.0.0.1\nRCIS_MYSQL_PASSWORD=\n\nTELEGRAM_TOKEN=lama\n"
    out = pasang.set_env(text, {"RCIS_MYSQL_PASSWORD": "rahasia", "RCIS_ENGINE_SECRET": "abc"})
    assert out == "# MySQL\nRCIS_MYSQL_HOST=127.0.0.1\nRCIS_MYSQL_PASSWORD=rahasia\n\nTELEGRAM_TOKEN=lama\nRCIS_ENGINE_SECRET=abc\n"


def test_values_with_spaces_or_hash_are_quoted_and_read_back():
    out = pasang.set_env("ADMIN_NAME=Admin\n", {"ADMIN_NAME": "Pak Budi #1"})
    assert out == 'ADMIN_NAME="Pak Budi #1"\n'
    assert pasang.read_env_text(out)["ADMIN_NAME"] == "Pak Budi #1"


def test_read_env_ignores_comments_and_strips_quotes():
    env = pasang.read_env_text('# x\nA=1\nB="dua tiga"\n  C = \nexport D=4\n')
    assert env == {"A": "1", "B": "dua tiga", "C": "", "D": "4"}


def test_rtsp_address_is_shown_without_the_password():
    assert pasang.host_port("rtsp://admin:rahasia@192.168.1.20:554/Streaming/101") == "192.168.1.20:554"
    assert pasang.host_port("") == "(KOSONG)"
