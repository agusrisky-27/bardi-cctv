"""In-memory stand-in for the MySQL `rcis` database, so tests never touch the real one.

Same tables/columns as dashboard/database/rcis.sql (Laravel migration 2026_11_09_000000_create_rcis_tables).
"""

from __future__ import annotations

import sqlite3

from rcis.storage import Storage

SCHEMA = """
CREATE TABLE visits (id INTEGER PRIMARY KEY AUTOINCREMENT, camera_id INTEGER NOT NULL DEFAULT 1, track_id INTEGER NOT NULL, entered_at TEXT NOT NULL,
    exited_at TEXT, entry_side TEXT, gender_est TEXT, gender_conf REAL, total_seconds REAL, role TEXT NOT NULL DEFAULT 'customer',
    age_est TEXT, age_conf REAL);
CREATE TABLE zone_events (id INTEGER PRIMARY KEY AUTOINCREMENT, camera_id INTEGER NOT NULL DEFAULT 1, track_id INTEGER NOT NULL, zone_name TEXT NOT NULL,
    enter_at TEXT NOT NULL, exit_at TEXT, seconds REAL, is_sitting INTEGER NOT NULL DEFAULT 0);
CREATE TABLE table_sessions (id INTEGER PRIMARY KEY AUTOINCREMENT, camera_id INTEGER NOT NULL DEFAULT 1, table_zone TEXT NOT NULL, seated_at TEXT NOT NULL,
    food_arrived_at TEXT, wait_seconds REAL, left_at TEXT, area TEXT, party_size INTEGER,
    cleaned_at TEXT, clean_seconds REAL, composition TEXT);
CREATE TABLE alerts (id INTEGER PRIMARY KEY AUTOINCREMENT, camera_id INTEGER NOT NULL DEFAULT 1, type TEXT NOT NULL, zone_name TEXT, created_at TEXT NOT NULL,
    snapshot_path_blurred TEXT);
CREATE TABLE line_crossings (id INTEGER PRIMARY KEY AUTOINCREMENT, camera_id INTEGER NOT NULL DEFAULT 1, track_id INTEGER NOT NULL, direction TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'customer',
    entry_side TEXT, crossed_at TEXT NOT NULL, door TEXT);
CREATE TABLE live_status (id INTEGER PRIMARY KEY, people_now INTEGER, tables_occupied INTEGER,
    tables_waiting_food INTEGER, count_in INTEGER,
    count_out INTEGER, fps REAL, tables_json TEXT, counts_json TEXT, updated_at TEXT NOT NULL);
CREATE TABLE kitchen_staff (id INTEGER PRIMARY KEY AUTOINCREMENT, camera_id INTEGER NOT NULL DEFAULT 1, minute_at TEXT NOT NULL,
    people_avg REAL NOT NULL, people_max INTEGER NOT NULL);
CREATE TABLE vehicle_crossings (id INTEGER PRIMARY KEY AUTOINCREMENT, camera_id INTEGER NOT NULL DEFAULT 1, vehicle TEXT NOT NULL, direction TEXT NOT NULL,
    gate TEXT, crossed_at TEXT NOT NULL);
CREATE TABLE passersby (id INTEGER PRIMARY KEY AUTOINCREMENT, camera_id INTEGER NOT NULL DEFAULT 1, kind TEXT NOT NULL,
    passed_at TEXT NOT NULL, glanced INTEGER NOT NULL DEFAULT 0, slowed INTEGER NOT NULL DEFAULT 0, glance_known INTEGER NOT NULL DEFAULT 0);
CREATE TABLE cameras (id INTEGER PRIMARY KEY, location TEXT NOT NULL, features TEXT NOT NULL, updated_at TEXT NOT NULL,
    name TEXT, enabled INTEGER NOT NULL DEFAULT 1, cleaning TEXT);
CREATE TABLE cleaning_events (id INTEGER PRIMARY KEY AUTOINCREMENT, camera_id INTEGER NOT NULL DEFAULT 1,
    schedule TEXT NOT NULL, table_zone TEXT NOT NULL, started_at TEXT NOT NULL, ended_at TEXT NOT NULL, snapshot_path TEXT);
"""


def memory_storage() -> Storage:
    conn = sqlite3.connect(":memory:", check_same_thread=False)
    conn.executescript(SCHEMA)
    return Storage(lambda: conn, placeholder="?")
