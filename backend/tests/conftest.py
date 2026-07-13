"""Shared fixtures for backend tests.

Seeds admin + operator users and sessions directly in MongoDB (per auth_testing.md)
because Emergent Google OAuth cannot be automated.
"""
import os
import time
import uuid
from datetime import datetime, timedelta, timezone

import pytest
import requests
from pymongo import MongoClient

BASE_URL = os.environ["REACT_APP_BACKEND_URL"].rstrip("/") if os.environ.get(
    "REACT_APP_BACKEND_URL"
) else "https://cost-management-6.preview.emergentagent.com"

MONGO_URL = os.environ.get("MONGO_URL", "mongodb://localhost:27017")
DB_NAME = os.environ.get("DB_NAME", "test_database")


def _make_user(role: str):
    uid = f"test-{role}-{uuid.uuid4().hex[:8]}"
    email = f"{role}.pytest.{uuid.uuid4().hex[:6]}@example.com"
    token = f"test_pytest_{role}_{uuid.uuid4().hex}"
    return uid, email, token


@pytest.fixture(scope="session")
def mongo_db():
    c = MongoClient(MONGO_URL)
    yield c[DB_NAME]
    c.close()


@pytest.fixture(scope="session")
def admin_ctx(mongo_db):
    uid, email, token = _make_user("admin")
    mongo_db.users.insert_one({
        "user_id": uid, "email": email, "name": "Pytest Admin",
        "role": "admin", "created_at": datetime.now(timezone.utc).isoformat(),
    })
    mongo_db.user_sessions.insert_one({
        "user_id": uid, "session_token": token,
        "expires_at": datetime.now(timezone.utc) + timedelta(days=7),
        "created_at": datetime.now(timezone.utc),
    })
    yield {"user_id": uid, "email": email, "token": token}
    # cleanup
    mongo_db.users.delete_one({"user_id": uid})
    mongo_db.user_sessions.delete_one({"session_token": token})


@pytest.fixture(scope="session")
def operator_ctx(mongo_db):
    uid, email, token = _make_user("operator")
    mongo_db.users.insert_one({
        "user_id": uid, "email": email, "name": "Pytest Operator",
        "role": "operator", "created_at": datetime.now(timezone.utc).isoformat(),
    })
    mongo_db.user_sessions.insert_one({
        "user_id": uid, "session_token": token,
        "expires_at": datetime.now(timezone.utc) + timedelta(days=7),
        "created_at": datetime.now(timezone.utc),
    })
    yield {"user_id": uid, "email": email, "token": token}
    mongo_db.users.delete_one({"user_id": uid})
    mongo_db.user_sessions.delete_one({"session_token": token})


@pytest.fixture(scope="session")
def operator2_ctx(mongo_db):
    """A second operator to test cross-operator isolation."""
    uid, email, token = _make_user("operator2")
    mongo_db.users.insert_one({
        "user_id": uid, "email": email, "name": "Pytest Operator 2",
        "role": "operator", "created_at": datetime.now(timezone.utc).isoformat(),
    })
    mongo_db.user_sessions.insert_one({
        "user_id": uid, "session_token": token,
        "expires_at": datetime.now(timezone.utc) + timedelta(days=7),
        "created_at": datetime.now(timezone.utc),
    })
    yield {"user_id": uid, "email": email, "token": token}
    mongo_db.users.delete_one({"user_id": uid})
    mongo_db.user_sessions.delete_one({"session_token": token})


@pytest.fixture
def api():
    s = requests.Session()
    yield s
    s.close()


@pytest.fixture
def base_url():
    return BASE_URL


def _headers(token):
    return {"Authorization": f"Bearer {token}"}


@pytest.fixture
def admin_headers(admin_ctx):
    return _headers(admin_ctx["token"])


@pytest.fixture
def operator_headers(operator_ctx):
    return _headers(operator_ctx["token"])


@pytest.fixture
def operator2_headers(operator2_ctx):
    return _headers(operator2_ctx["token"])


@pytest.fixture(scope="session", autouse=True)
def cleanup_test_expenditures(mongo_db):
    """Cleanup any expenditures created by pytest users at session teardown."""
    yield
    mongo_db.expenditures.delete_many({"operator_email": {"$regex": ".pytest."}})
    mongo_db.files.delete_many({"original_filename": {"$regex": "^TEST_"}})
