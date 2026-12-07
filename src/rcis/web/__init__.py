"""
Video server for the Laravel dashboard (dashboard/): live annotated video (MJPEG) and
face-blurred alert photos. Statistics are served by Laravel from MySQL.

Run together with the pipeline:  python -m rcis.cli --rtsp --web

Security: without RCIS_WEB_PASSWORD the server only listens on 127.0.0.1 (this Mac).
With a password it listens on the local network. Access then needs either the password (HTTP Basic)
or a short-lived link signed by the Laravel dashboard with the same secret (?exp=...&sig=...), so
logged-in bosses/petugas see the video on their phones without a second password prompt.
"""

from __future__ import annotations

import hashlib
import hmac
import logging
import os
from pathlib import Path
import re
import secrets
import threading
import time
from typing import Optional

from fastapi import Depends, FastAPI, HTTPException, Request, status
from fastapi.responses import FileResponse, Response, StreamingResponse
from fastapi.security import HTTPBasic, HTTPBasicCredentials

logger = logging.getLogger("rcis.web")
VIEWER_GRACE_SECONDS = 3.0  # keep encoding this long after the last viewer read a frame


def sign(secret: str, exp: int) -> str:
    """Same as Laravel: hash_hmac('sha256', (string) $exp, $secret)."""
    return hmac.new(secret.encode(), str(exp).encode(), hashlib.sha256).hexdigest()


class LiveState:
    """Latest annotated JPEG + live counters, written by the pipeline thread, read by HTTP handlers."""

    def __init__(self) -> None:
        self._lock = threading.Lock()
        self._jpeg: Optional[bytes] = None
        self._seq = 0
        self._stats: dict = {}
        self._last_view = 0.0

    def set(self, jpeg: bytes, stats: dict) -> None:
        with self._lock:
            self._jpeg, self._stats = jpeg, stats
            self._seq += 1

    def frame(self) -> tuple[int, Optional[bytes]]:
        with self._lock:
            return self._seq, self._jpeg

    def viewed(self) -> None:
        self._last_view = time.time()

    def watched(self) -> bool:
        """Someone has the live video open: only then the pipeline spends CPU on JPEG encoding."""
        return time.time() - self._last_view < VIEWER_GRACE_SECONDS

    def stats(self) -> dict:
        with self._lock:
            return dict(self._stats)


def create_app(live: Optional[LiveState] = None, password: Optional[str] = None,
               alerts_dir: str | Path = "data/alerts") -> FastAPI:
    app = FastAPI(title="RCIS Video", docs_url=None, redoc_url=None)
    basic = HTTPBasic(auto_error=False)

    def auth(request: Request, creds: Optional[HTTPBasicCredentials] = Depends(basic)) -> None:
        if password is None:
            return  # localhost-only mode
        exp, sig = request.query_params.get("exp", ""), request.query_params.get("sig", "")
        if exp.isdigit() and int(exp) >= time.time() and hmac.compare_digest(sig, sign(password, int(exp))):
            return  # link signed by the Laravel dashboard for a logged-in user
        if creds is not None and secrets.compare_digest(creds.password.encode(), password.encode()):
            return
        raise HTTPException(status.HTTP_401_UNAUTHORIZED, headers={"WWW-Authenticate": "Basic"})

    @app.get("/alert-snapshot/{name}", dependencies=[Depends(auth)])
    def alert_snapshot(name: str) -> FileResponse:
        path = Path(alerts_dir) / name
        # strict file-name check: no path separators, only our own face-blurred .jpg files
        if not re.fullmatch(r"[A-Za-z0-9_\-]+\.jpg", name) or not path.is_file():
            raise HTTPException(404, "Foto tidak ditemukan")
        return FileResponse(path, headers={"Cache-Control": "no-store"})

    @app.get("/snapshot.jpg", dependencies=[Depends(auth)])
    def snapshot() -> Response:
        if live is None:
            raise HTTPException(404, "Snapshot hanya ada saat pipeline berjalan dengan --web")
        live.viewed()
        deadline = time.monotonic() + 0.6
        _, jpeg = live.frame()
        while jpeg is None and time.monotonic() < deadline:
            time.sleep(0.05)
            _, jpeg = live.frame()
        if jpeg is None:
            raise HTTPException(404, "Belum ada frame kamera")
        return Response(content=jpeg, media_type="image/jpeg", headers={"Cache-Control": "no-store"})

    @app.get("/video", dependencies=[Depends(auth)])
    def video() -> StreamingResponse:
        if live is None:
            raise HTTPException(404, "Video live hanya ada saat pipeline berjalan dengan --web")

        def mjpeg():
            live.viewed()
            last, _ = live.frame()  # wait for a fresh frame, not one left from an earlier viewer
            while True:
                live.viewed()
                seq, jpeg = live.frame()
                if jpeg is not None and seq != last:
                    last = seq
                    yield b"--frame\r\nContent-Type: image/jpeg\r\n\r\n" + jpeg + b"\r\n"
                time.sleep(0.05)

        return StreamingResponse(mjpeg(), media_type="multipart/x-mixed-replace; boundary=frame")

    return app


def start_server(app: FastAPI, port: int = 8000, password: Optional[str] = None) -> None:
    """Run uvicorn in a daemon thread so the pipeline keeps the main thread (OpenCV/MPS)."""
    import uvicorn

    host = "0.0.0.0" if password else "127.0.0.1"
    server = uvicorn.Server(uvicorn.Config(app, host=host, port=port, log_level="warning"))
    threading.Thread(target=server.run, name="rcis-web", daemon=True).start()
    where = f"http://<IP-Mac>:{port} (password aktif)" if password else f"http://127.0.0.1:{port} (hanya Mac ini)"
    logger.info("Video live untuk dashboard Laravel: %s", where)


def web_password() -> Optional[str]:
    return os.environ.get("RCIS_WEB_PASSWORD") or None
