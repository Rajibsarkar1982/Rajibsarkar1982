"""Daily Expenditure Management System - FastAPI backend."""
from __future__ import annotations

import logging
import os
import uuid
from datetime import datetime, timedelta, timezone
from pathlib import Path
from typing import List, Literal, Optional

import requests
from dotenv import load_dotenv
from fastapi import (
    APIRouter,
    Cookie,
    Depends,
    FastAPI,
    File,
    Form,
    Header,
    HTTPException,
    Query,
    Response,
    UploadFile,
)
from fastapi.responses import Response as FastAPIResponse
from motor.motor_asyncio import AsyncIOMotorClient
from pydantic import BaseModel, ConfigDict, Field
from starlette.middleware.cors import CORSMiddleware
from starlette.responses import JSONResponse

from storage import APP_NAME, get_object, init_storage, put_object

ROOT_DIR = Path(__file__).parent
load_dotenv(ROOT_DIR / ".env")

logging.basicConfig(level=logging.INFO)
logger = logging.getLogger("expenditure")

# --- Mongo ---
mongo_url = os.environ["MONGO_URL"]
client = AsyncIOMotorClient(mongo_url)
db = client[os.environ["DB_NAME"]]

# --- Constants ---
EMERGENT_AUTH_SESSION_URL = (
    "https://demobackend.emergentagent.com/auth/v1/env/oauth/session-data"
)
ALLOWED_BILL_MIMES = {
    "image/jpeg",
    "image/jpg",
    "image/png",
    "application/pdf",
}
MAX_BILL_BYTES = 10 * 1024 * 1024  # 10 MB
SESSION_TTL_DAYS = 7

app = FastAPI(title="Daily Expenditure Management System")
api = APIRouter(prefix="/api")


# =============================================================================
# Models
# =============================================================================
Role = Literal["admin", "operator"]
ExpStatus = Literal["pending", "approved", "rejected"]
PayStatus = Literal["unpaid", "paid"]


class UserOut(BaseModel):
    model_config = ConfigDict(extra="ignore")
    user_id: str
    email: str
    name: str
    picture: Optional[str] = None
    role: Role
    created_at: Optional[str] = None


class ExpenditureCreate(BaseModel):
    head: str
    amount: float
    description: Optional[str] = ""


class RoleUpdate(BaseModel):
    role: Role


class ApprovalDecision(BaseModel):
    decision: Literal["approve", "reject"]
    reason: Optional[str] = ""


class PaymentUpdate(BaseModel):
    method: str
    reference: Optional[str] = ""
    note: Optional[str] = ""


class ExpenditureOut(BaseModel):
    model_config = ConfigDict(extra="ignore")
    id: str
    head: str
    amount: float
    description: str = ""
    operator_id: str
    operator_name: str
    operator_email: str
    status: ExpStatus
    payment_status: PayStatus
    bill_file_id: Optional[str] = None
    bill_filename: Optional[str] = None
    bill_content_type: Optional[str] = None
    approver_id: Optional[str] = None
    approver_name: Optional[str] = None
    approved_at: Optional[str] = None
    rejection_reason: Optional[str] = None
    payment_method: Optional[str] = None
    payment_reference: Optional[str] = None
    payment_note: Optional[str] = None
    payment_date: Optional[str] = None
    created_at: str
    updated_at: str


# =============================================================================
# Auth helpers
# =============================================================================
async def get_current_user(
    session_token: Optional[str] = Cookie(default=None),
    authorization: Optional[str] = Header(default=None),
) -> dict:
    """Resolve session token from cookie or Authorization header; return user."""
    token = session_token
    if not token and authorization:
        parts = authorization.split(" ", 1)
        if len(parts) == 2 and parts[0].lower() == "bearer":
            token = parts[1]
        else:
            token = authorization
    if not token:
        raise HTTPException(status_code=401, detail="Not authenticated")

    session_doc = await db.user_sessions.find_one(
        {"session_token": token}, {"_id": 0}
    )
    if not session_doc:
        raise HTTPException(status_code=401, detail="Invalid session")

    expires_at = session_doc.get("expires_at")
    if isinstance(expires_at, str):
        expires_at = datetime.fromisoformat(expires_at)
    if expires_at and expires_at.tzinfo is None:
        expires_at = expires_at.replace(tzinfo=timezone.utc)
    if not expires_at or expires_at < datetime.now(timezone.utc):
        raise HTTPException(status_code=401, detail="Session expired")

    user = await db.users.find_one(
        {"user_id": session_doc["user_id"]}, {"_id": 0}
    )
    if not user:
        raise HTTPException(status_code=401, detail="User not found")
    return user


async def require_admin(user: dict = Depends(get_current_user)) -> dict:
    if user.get("role") != "admin":
        raise HTTPException(status_code=403, detail="Admin only")
    return user


# =============================================================================
# Startup
# =============================================================================
@app.on_event("startup")
async def on_startup():
    try:
        init_storage()
        logger.info("Object storage initialized")
    except Exception as e:
        logger.error(f"Storage init failed: {e}")
    # Ensure indexes
    await db.users.create_index("email", unique=True)
    await db.users.create_index("user_id", unique=True)
    await db.user_sessions.create_index("session_token", unique=True)
    await db.expenditures.create_index("created_at")
    await db.expenditures.create_index("head")
    await db.expenditures.create_index("operator_id")


@app.on_event("shutdown")
async def on_shutdown():
    client.close()


# =============================================================================
# Auth Routes
# =============================================================================
@api.post("/auth/session")
async def create_session(payload: dict, response: Response):
    """Exchange Emergent session_id for a session_token, set httpOnly cookie."""
    session_id = payload.get("session_id")
    if not session_id:
        raise HTTPException(status_code=400, detail="session_id required")

    r = requests.get(
        EMERGENT_AUTH_SESSION_URL,
        headers={"X-Session-ID": session_id},
        timeout=15,
    )
    if r.status_code != 200:
        raise HTTPException(status_code=401, detail="Auth exchange failed")
    data = r.json()

    email = data["email"]
    name = data.get("name", email.split("@")[0])
    picture = data.get("picture")
    session_token = data["session_token"]

    # Find or create user. First user with no existing admin becomes admin.
    existing = await db.users.find_one({"email": email}, {"_id": 0})
    if existing:
        # Refresh name/picture if changed
        await db.users.update_one(
            {"email": email},
            {"$set": {"name": name, "picture": picture}},
        )
        user = await db.users.find_one({"email": email}, {"_id": 0})
    else:
        admin_count = await db.users.count_documents({"role": "admin"})
        role: Role = "admin" if admin_count == 0 else "operator"
        user_id = f"user_{uuid.uuid4().hex[:12]}"
        user = {
            "user_id": user_id,
            "email": email,
            "name": name,
            "picture": picture,
            "role": role,
            "created_at": datetime.now(timezone.utc).isoformat(),
        }
        await db.users.insert_one(user)
        user.pop("_id", None)

    # Persist session
    expires_at = datetime.now(timezone.utc) + timedelta(days=SESSION_TTL_DAYS)
    await db.user_sessions.update_one(
        {"session_token": session_token},
        {
            "$set": {
                "session_token": session_token,
                "user_id": user["user_id"],
                "expires_at": expires_at,
                "created_at": datetime.now(timezone.utc),
            }
        },
        upsert=True,
    )

    # Cookie (path=/, secure, samesite=none) as per playbook
    response.set_cookie(
        key="session_token",
        value=session_token,
        max_age=SESSION_TTL_DAYS * 24 * 60 * 60,
        httponly=True,
        secure=True,
        samesite="none",
        path="/",
    )
    return {"user": _user_public(user), "session_token": session_token}


@api.get("/auth/me")
async def me(user: dict = Depends(get_current_user)):
    return _user_public(user)


@api.post("/auth/logout")
async def logout(
    response: Response,
    session_token: Optional[str] = Cookie(default=None),
):
    if session_token:
        await db.user_sessions.delete_one({"session_token": session_token})
    response.delete_cookie("session_token", path="/", samesite="none", secure=True)
    return {"ok": True}


def _user_public(u: dict) -> dict:
    return {
        "user_id": u["user_id"],
        "email": u["email"],
        "name": u["name"],
        "picture": u.get("picture"),
        "role": u["role"],
        "created_at": u.get("created_at"),
    }


# =============================================================================
# Users / Roles (Admin)
# =============================================================================
@api.get("/users")
async def list_users(_: dict = Depends(require_admin)):
    users = await db.users.find({}, {"_id": 0}).sort("created_at", -1).to_list(1000)
    return [_user_public(u) for u in users]


@api.patch("/users/{user_id}/role")
async def update_role(
    user_id: str, payload: RoleUpdate, admin: dict = Depends(require_admin)
):
    if user_id == admin["user_id"] and payload.role != "admin":
        # Prevent demoting yourself if you're the only admin
        admin_count = await db.users.count_documents({"role": "admin"})
        if admin_count <= 1:
            raise HTTPException(
                status_code=400,
                detail="Cannot demote the only admin",
            )
    res = await db.users.update_one(
        {"user_id": user_id}, {"$set": {"role": payload.role}}
    )
    if res.matched_count == 0:
        raise HTTPException(status_code=404, detail="User not found")
    user = await db.users.find_one({"user_id": user_id}, {"_id": 0})
    return _user_public(user)


# =============================================================================
# Expenditure Routes
# =============================================================================
def _iso_now() -> str:
    return datetime.now(timezone.utc).isoformat()


def _exp_out(doc: dict) -> dict:
    doc = {**doc}
    doc.pop("_id", None)
    return doc


@api.post("/expenditures")
async def create_expenditure(
    head: str = Form(...),
    amount: float = Form(...),
    description: str = Form(""),
    bill: Optional[UploadFile] = File(default=None),
    user: dict = Depends(get_current_user),
):
    head = head.strip()
    if not head:
        raise HTTPException(status_code=400, detail="Head is required")
    if amount <= 0:
        raise HTTPException(status_code=400, detail="Amount must be > 0")

    bill_file_id = None
    bill_filename = None
    bill_content_type = None

    if bill is not None and bill.filename:
        content_type = bill.content_type or "application/octet-stream"
        if content_type not in ALLOWED_BILL_MIMES:
            raise HTTPException(
                status_code=400,
                detail=f"Bill type not allowed: {content_type}",
            )
        data = await bill.read()
        if len(data) > MAX_BILL_BYTES:
            raise HTTPException(status_code=400, detail="Bill too large (max 10 MB)")
        ext = (bill.filename.rsplit(".", 1)[-1] if "." in bill.filename else "bin").lower()
        path = f"{APP_NAME}/bills/{user['user_id']}/{uuid.uuid4().hex}.{ext}"
        result = put_object(path, data, content_type)

        bill_file_id = str(uuid.uuid4())
        bill_filename = bill.filename
        bill_content_type = content_type
        await db.files.insert_one(
            {
                "id": bill_file_id,
                "storage_path": result["path"],
                "original_filename": bill.filename,
                "content_type": content_type,
                "size": result.get("size", len(data)),
                "uploaded_by": user["user_id"],
                "is_deleted": False,
                "created_at": _iso_now(),
            }
        )

    now = _iso_now()
    exp = {
        "id": str(uuid.uuid4()),
        "head": head,
        "amount": float(amount),
        "description": description or "",
        "operator_id": user["user_id"],
        "operator_name": user["name"],
        "operator_email": user["email"],
        "status": "pending",
        "payment_status": "unpaid",
        "bill_file_id": bill_file_id,
        "bill_filename": bill_filename,
        "bill_content_type": bill_content_type,
        "approver_id": None,
        "approver_name": None,
        "approved_at": None,
        "rejection_reason": None,
        "payment_method": None,
        "payment_reference": None,
        "payment_note": None,
        "payment_date": None,
        "created_at": now,
        "updated_at": now,
    }
    await db.expenditures.insert_one(exp)
    return _exp_out(exp)


@api.get("/expenditures")
async def list_expenditures(
    status: Optional[ExpStatus] = None,
    payment_status: Optional[PayStatus] = None,
    head: Optional[str] = None,
    q: Optional[str] = None,
    date_from: Optional[str] = None,
    date_to: Optional[str] = None,
    mine: bool = False,
    user: dict = Depends(get_current_user),
):
    query: dict = {}
    if status:
        query["status"] = status
    if payment_status:
        query["payment_status"] = payment_status
    if head:
        query["head"] = {"$regex": f"^{head}$", "$options": "i"}
    if q:
        query["$or"] = [
            {"head": {"$regex": q, "$options": "i"}},
            {"description": {"$regex": q, "$options": "i"}},
            {"operator_name": {"$regex": q, "$options": "i"}},
        ]
    if date_from or date_to:
        rng: dict = {}
        if date_from:
            rng["$gte"] = date_from
        if date_to:
            rng["$lte"] = date_to
        query["created_at"] = rng
    if user["role"] == "operator" or mine:
        query["operator_id"] = user["user_id"]

    docs = (
        await db.expenditures.find(query, {"_id": 0})
        .sort("created_at", -1)
        .to_list(2000)
    )
    return docs


@api.get("/expenditures/heads")
async def list_heads(user: dict = Depends(get_current_user)):
    """Distinct head names for filter dropdowns."""
    match: dict = {}
    if user["role"] == "operator":
        match["operator_id"] = user["user_id"]
    heads = await db.expenditures.distinct("head", match)
    return sorted(heads)


@api.get("/expenditures/{exp_id}")
async def get_expenditure(exp_id: str, user: dict = Depends(get_current_user)):
    doc = await db.expenditures.find_one({"id": exp_id}, {"_id": 0})
    if not doc:
        raise HTTPException(status_code=404, detail="Not found")
    if user["role"] == "operator" and doc["operator_id"] != user["user_id"]:
        raise HTTPException(status_code=403, detail="Forbidden")
    return doc


@api.post("/expenditures/{exp_id}/decision")
async def decide_expenditure(
    exp_id: str,
    payload: ApprovalDecision,
    admin: dict = Depends(require_admin),
):
    doc = await db.expenditures.find_one({"id": exp_id}, {"_id": 0})
    if not doc:
        raise HTTPException(status_code=404, detail="Not found")
    if doc["status"] != "pending":
        raise HTTPException(status_code=400, detail="Already decided")
    new_status: ExpStatus = "approved" if payload.decision == "approve" else "rejected"
    update = {
        "status": new_status,
        "approver_id": admin["user_id"],
        "approver_name": admin["name"],
        "approved_at": _iso_now(),
        "rejection_reason": payload.reason if new_status == "rejected" else None,
        "updated_at": _iso_now(),
    }
    await db.expenditures.update_one({"id": exp_id}, {"$set": update})
    doc.update(update)
    return doc


@api.post("/expenditures/{exp_id}/payment")
async def mark_payment(
    exp_id: str,
    payload: PaymentUpdate,
    admin: dict = Depends(require_admin),
):
    doc = await db.expenditures.find_one({"id": exp_id}, {"_id": 0})
    if not doc:
        raise HTTPException(status_code=404, detail="Not found")
    if doc["status"] != "approved":
        raise HTTPException(status_code=400, detail="Only approved expenditures can be paid")
    update = {
        "payment_status": "paid",
        "payment_method": payload.method,
        "payment_reference": payload.reference or "",
        "payment_note": payload.note or "",
        "payment_date": _iso_now(),
        "updated_at": _iso_now(),
    }
    await db.expenditures.update_one({"id": exp_id}, {"$set": update})
    doc.update(update)
    return doc


@api.delete("/expenditures/{exp_id}")
async def delete_expenditure(
    exp_id: str, user: dict = Depends(get_current_user)
):
    doc = await db.expenditures.find_one({"id": exp_id}, {"_id": 0})
    if not doc:
        raise HTTPException(status_code=404, detail="Not found")
    # Only operator (own pending) or admin can delete
    if user["role"] != "admin":
        if doc["operator_id"] != user["user_id"] or doc["status"] != "pending":
            raise HTTPException(status_code=403, detail="Forbidden")
    await db.expenditures.delete_one({"id": exp_id})
    return {"ok": True}


# =============================================================================
# Bill file streaming
# =============================================================================
@api.get("/files/{file_id}")
async def download_file(
    file_id: str,
    authorization: Optional[str] = Header(default=None),
    session_token: Optional[str] = Cookie(default=None),
    auth: Optional[str] = Query(default=None),
):
    # Auth: cookie, header, or query param (for <iframe>/<img> preview)
    token = session_token
    if not token and authorization:
        parts = authorization.split(" ", 1)
        token = parts[1] if len(parts) == 2 else authorization
    if not token and auth:
        token = auth
    if not token:
        raise HTTPException(status_code=401, detail="Not authenticated")

    session_doc = await db.user_sessions.find_one({"session_token": token}, {"_id": 0})
    if not session_doc:
        raise HTTPException(status_code=401, detail="Invalid session")
    expires_at = session_doc["expires_at"]
    if isinstance(expires_at, str):
        expires_at = datetime.fromisoformat(expires_at)
    if expires_at.tzinfo is None:
        expires_at = expires_at.replace(tzinfo=timezone.utc)
    if expires_at < datetime.now(timezone.utc):
        raise HTTPException(status_code=401, detail="Session expired")
    user = await db.users.find_one({"user_id": session_doc["user_id"]}, {"_id": 0})
    if not user:
        raise HTTPException(status_code=401, detail="User not found")

    record = await db.files.find_one({"id": file_id, "is_deleted": False}, {"_id": 0})
    if not record:
        raise HTTPException(status_code=404, detail="File not found")

    # Operator can only view files on their own expenditure
    if user["role"] != "admin" and record.get("uploaded_by") != user["user_id"]:
        # allow if referenced by any expenditure owned by the user (safety net)
        owned = await db.expenditures.find_one(
            {"bill_file_id": file_id, "operator_id": user["user_id"]}, {"_id": 0}
        )
        if not owned:
            raise HTTPException(status_code=403, detail="Forbidden")

    data, ctype = get_object(record["storage_path"])
    return FastAPIResponse(
        content=data,
        media_type=record.get("content_type", ctype),
        headers={
            "Content-Disposition": f'inline; filename="{record.get("original_filename", "bill")}"'
        },
    )


# =============================================================================
# Reports
# =============================================================================
@api.get("/reports/summary")
async def report_summary(
    period: Literal["weekly", "monthly"] = "monthly",
    head: Optional[str] = None,
    user: dict = Depends(get_current_user),
):
    """
    Aggregated totals per head grouped by week or month.
    Only counts approved expenditures.
    """
    match: dict = {"status": "approved"}
    if head:
        match["head"] = {"$regex": f"^{head}$", "$options": "i"}
    if user["role"] == "operator":
        match["operator_id"] = user["user_id"]

    docs = await db.expenditures.find(match, {"_id": 0}).to_list(5000)

    buckets: dict = {}
    for d in docs:
        created = d.get("created_at", "")
        try:
            dt = datetime.fromisoformat(created)
        except Exception:
            continue
        if period == "monthly":
            key = dt.strftime("%Y-%m")
        else:
            iso_year, iso_week, _ = dt.isocalendar()
            key = f"{iso_year}-W{iso_week:02d}"
        h = d["head"]
        bucket = buckets.setdefault(
            (key, h),
            {
                "period": key,
                "head": h,
                "total": 0.0,
                "count": 0,
                "paid_total": 0.0,
                "paid_count": 0,
                "unpaid_total": 0.0,
                "unpaid_count": 0,
            },
        )
        bucket["total"] += d["amount"]
        bucket["count"] += 1
        if d.get("payment_status") == "paid":
            bucket["paid_total"] += d["amount"]
            bucket["paid_count"] += 1
        else:
            bucket["unpaid_total"] += d["amount"]
            bucket["unpaid_count"] += 1

    rows = sorted(
        buckets.values(),
        key=lambda x: (x["period"], x["head"]),
        reverse=True,
    )
    return rows


@api.get("/reports/stats")
async def report_stats(user: dict = Depends(get_current_user)):
    """Top-level metrics for dashboards."""
    match: dict = {}
    if user["role"] == "operator":
        match["operator_id"] = user["user_id"]

    docs = await db.expenditures.find(match, {"_id": 0}).to_list(5000)
    total = sum(d["amount"] for d in docs)
    pending_count = sum(1 for d in docs if d["status"] == "pending")
    pending_amount = sum(d["amount"] for d in docs if d["status"] == "pending")
    approved_amount = sum(d["amount"] for d in docs if d["status"] == "approved")
    unpaid_amount = sum(
        d["amount"]
        for d in docs
        if d["status"] == "approved" and d["payment_status"] != "paid"
    )
    paid_amount = sum(
        d["amount"]
        for d in docs
        if d["status"] == "approved" and d["payment_status"] == "paid"
    )
    return {
        "total": total,
        "count": len(docs),
        "pending_count": pending_count,
        "pending_amount": pending_amount,
        "approved_amount": approved_amount,
        "paid_amount": paid_amount,
        "unpaid_amount": unpaid_amount,
    }


# =============================================================================
# Root / Health
# =============================================================================
@api.get("/")
async def root():
    return {"service": "Daily Expenditure Management System", "status": "ok"}


# Mount router + CORS
app.include_router(api)
app.add_middleware(
    CORSMiddleware,
    allow_credentials=True,
    allow_origins=os.environ.get("CORS_ORIGINS", "*").split(","),
    allow_methods=["*"],
    allow_headers=["*"],
)
