"""RTSP reconnect: a dropped Wi-Fi camera must come back fast (the dashboard video freezes meanwhile)."""

from rcis.video.rtsp_source import RTSPSource


def test_first_reconnect_is_almost_immediate_then_backs_off():
    src = RTSPSource("rtsp://cam", reconnect_delay_sec=5)
    assert [src._retry_delay(a) for a in (1, 2, 3, 4)] == [0.5, 5, 10, 20]
    assert src._retry_delay(10) == 60


def test_log_hides_password_with_a_raw_at_sign():
    masked = RTSPSource("rtsp://admin:ab@cd@192.168.1.5:554/x")._mask_url_credentials("rtsp://admin:ab@cd@192.168.1.5:554/x")
    assert masked == "rtsp://***:***@192.168.1.5:554/x"
