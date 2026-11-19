"""RTSP reconnect: a dropped Wi-Fi camera must come back fast (the dashboard video freezes meanwhile)."""

from rcis.video.rtsp_source import RTSPSource


def test_first_reconnect_is_almost_immediate_then_backs_off():
    src = RTSPSource("rtsp://cam", reconnect_delay_sec=5)
    assert [src._retry_delay(a) for a in (1, 2, 3, 4)] == [0.5, 5, 10, 20]
    assert src._retry_delay(10) == 60
