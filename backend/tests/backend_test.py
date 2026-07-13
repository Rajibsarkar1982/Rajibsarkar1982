"""End-to-end backend tests for Daily Expenditure Management System."""
import io
import time
import pytest


# --- Health & Auth ---
class TestHealthAndAuth:
    def test_health(self, api, base_url):
        r = api.get(f"{base_url}/api/")
        assert r.status_code == 200
        data = r.json()
        assert data["status"] == "ok"

    def test_me_unauth_returns_401(self, api, base_url):
        r = api.get(f"{base_url}/api/auth/me")
        assert r.status_code == 401

    def test_expenditures_unauth_returns_401(self, api, base_url):
        r = api.get(f"{base_url}/api/expenditures")
        assert r.status_code == 401

    def test_me_admin(self, api, base_url, admin_headers, admin_ctx):
        r = api.get(f"{base_url}/api/auth/me", headers=admin_headers)
        assert r.status_code == 200
        d = r.json()
        assert d["role"] == "admin"
        assert d["email"] == admin_ctx["email"]

    def test_me_operator(self, api, base_url, operator_headers, operator_ctx):
        r = api.get(f"{base_url}/api/auth/me", headers=operator_headers)
        assert r.status_code == 200
        d = r.json()
        assert d["role"] == "operator"
        assert d["email"] == operator_ctx["email"]


# --- Expenditure CRUD ---
class TestExpenditureCRUD:
    def test_operator_creates_expenditure_no_bill(self, api, base_url, operator_headers):
        r = api.post(
            f"{base_url}/api/expenditures",
            headers=operator_headers,
            data={"head": "Groceries", "amount": "125.50", "description": "TEST no bill"},
        )
        assert r.status_code == 200, r.text
        d = r.json()
        assert d["status"] == "pending"
        assert d["payment_status"] == "unpaid"
        assert d["head"] == "Groceries"
        assert d["amount"] == 125.5
        assert d["bill_file_id"] is None
        # persistence check
        r2 = api.get(f"{base_url}/api/expenditures/{d['id']}", headers=operator_headers)
        assert r2.status_code == 200
        assert r2.json()["id"] == d["id"]

    def test_operator_creates_expenditure_with_png(self, api, base_url, operator_headers):
        # Minimal valid PNG
        png = bytes.fromhex(
            "89504E470D0A1A0A0000000D49484452000000010000000108060000001F15C489"
            "0000000A49444154789C6300010000000500010D0A2DB40000000049454E44AE426082"
        )
        files = {"bill": ("TEST_receipt.png", io.BytesIO(png), "image/png")}
        data = {"head": "Utilities", "amount": "75.00", "description": "TEST png bill"}
        r = api.post(
            f"{base_url}/api/expenditures",
            headers=operator_headers,
            data=data,
            files=files,
        )
        assert r.status_code == 200, r.text
        j = r.json()
        assert j["bill_file_id"] is not None
        assert j["bill_content_type"] == "image/png"

    def test_bill_rejects_unsupported_mime(self, api, base_url, operator_headers):
        files = {"bill": ("TEST_note.txt", io.BytesIO(b"hello"), "text/plain")}
        data = {"head": "Misc", "amount": "5.00", "description": "TEST bad mime"}
        r = api.post(
            f"{base_url}/api/expenditures",
            headers=operator_headers, data=data, files=files
        )
        assert r.status_code == 400

    def test_amount_validation(self, api, base_url, operator_headers):
        r = api.post(
            f"{base_url}/api/expenditures",
            headers=operator_headers,
            data={"head": "X", "amount": "0", "description": ""},
        )
        assert r.status_code == 400

    def test_head_required(self, api, base_url, operator_headers):
        r = api.post(
            f"{base_url}/api/expenditures",
            headers=operator_headers,
            data={"head": "   ", "amount": "10", "description": ""},
        )
        assert r.status_code == 400


# --- Role Scoping ---
class TestRoleScoping:
    def test_operator_sees_only_own(self, api, base_url,
                                     operator_headers, operator2_headers, operator_ctx):
        # operator2 creates an item
        api.post(f"{base_url}/api/expenditures", headers=operator2_headers,
                 data={"head": "Op2Head", "amount": "10", "description": "TEST op2"})
        # operator sees only own
        r = api.get(f"{base_url}/api/expenditures", headers=operator_headers)
        assert r.status_code == 200
        docs = r.json()
        for d in docs:
            assert d["operator_id"] == operator_ctx["user_id"]

    def test_admin_sees_all_and_filters(self, api, base_url, admin_headers, operator_headers):
        # Ensure at least one expenditure exists (test isolation w/ parallel workers)
        api.post(f"{base_url}/api/expenditures", headers=operator_headers,
                 data={"head": "Groceries", "amount": "1", "description": "TEST filter"})
        r = api.get(f"{base_url}/api/expenditures", headers=admin_headers)
        assert r.status_code == 200
        docs = r.json()
        assert len(docs) >= 1
        # Filter by status
        r2 = api.get(f"{base_url}/api/expenditures?status=pending", headers=admin_headers)
        assert r2.status_code == 200
        assert all(d["status"] == "pending" for d in r2.json())
        # Filter by head
        r3 = api.get(f"{base_url}/api/expenditures?head=Groceries", headers=admin_headers)
        assert r3.status_code == 200
        assert all(d["head"].lower() == "groceries" for d in r3.json())

    def test_operator_cannot_view_other_operators_expenditure(
        self, api, base_url, admin_headers, operator2_headers, operator_headers
    ):
        # create by operator2
        r = api.post(f"{base_url}/api/expenditures", headers=operator2_headers,
                     data={"head": "Private", "amount": "20", "description": "TEST private"})
        exp_id = r.json()["id"]
        # operator tries to fetch
        r2 = api.get(f"{base_url}/api/expenditures/{exp_id}", headers=operator_headers)
        assert r2.status_code == 403


# --- Approval flow ---
class TestApprovalFlow:
    @pytest.fixture
    def exp_id(self, api, base_url, operator_headers):
        r = api.post(f"{base_url}/api/expenditures", headers=operator_headers,
                     data={"head": "AppFlow", "amount": "200", "description": "TEST approve"})
        return r.json()["id"]

    @pytest.fixture
    def exp_id_reject(self, api, base_url, operator_headers):
        r = api.post(f"{base_url}/api/expenditures", headers=operator_headers,
                     data={"head": "AppFlow", "amount": "300", "description": "TEST reject"})
        return r.json()["id"]

    def test_operator_cannot_decide(self, api, base_url, operator_headers, exp_id):
        r = api.post(f"{base_url}/api/expenditures/{exp_id}/decision",
                     headers=operator_headers,
                     json={"decision": "approve"})
        assert r.status_code == 403

    def test_admin_approves(self, api, base_url, admin_headers, exp_id):
        r = api.post(f"{base_url}/api/expenditures/{exp_id}/decision",
                     headers=admin_headers,
                     json={"decision": "approve"})
        assert r.status_code == 200
        assert r.json()["status"] == "approved"
        # verify persistence
        r2 = api.get(f"{base_url}/api/expenditures/{exp_id}", headers=admin_headers)
        assert r2.json()["status"] == "approved"

    def test_admin_rejects(self, api, base_url, admin_headers, exp_id_reject):
        r = api.post(f"{base_url}/api/expenditures/{exp_id_reject}/decision",
                     headers=admin_headers,
                     json={"decision": "reject", "reason": "invalid"})
        assert r.status_code == 200
        d = r.json()
        assert d["status"] == "rejected"
        assert d["rejection_reason"] == "invalid"

    def test_cannot_double_decide(self, api, base_url, admin_headers, exp_id):
        api.post(f"{base_url}/api/expenditures/{exp_id}/decision",
                 headers=admin_headers, json={"decision": "approve"})
        r = api.post(f"{base_url}/api/expenditures/{exp_id}/decision",
                     headers=admin_headers, json={"decision": "approve"})
        assert r.status_code == 400


# --- Payment flow ---
class TestPaymentFlow:
    def test_payment_only_on_approved(self, api, base_url, admin_headers,
                                       operator_headers):
        # create pending
        r = api.post(f"{base_url}/api/expenditures", headers=operator_headers,
                     data={"head": "PayFlow", "amount": "50", "description": "TEST pay"})
        exp_id = r.json()["id"]
        # try payment before approval
        r2 = api.post(f"{base_url}/api/expenditures/{exp_id}/payment",
                      headers=admin_headers,
                      json={"method": "cash"})
        assert r2.status_code == 400
        # approve
        api.post(f"{base_url}/api/expenditures/{exp_id}/decision",
                 headers=admin_headers, json={"decision": "approve"})
        # now pay
        r3 = api.post(f"{base_url}/api/expenditures/{exp_id}/payment",
                      headers=admin_headers,
                      json={"method": "bank", "reference": "TXN123", "note": "TEST"})
        assert r3.status_code == 200
        d = r3.json()
        assert d["payment_status"] == "paid"
        assert d["payment_method"] == "bank"
        # verify persistence
        r4 = api.get(f"{base_url}/api/expenditures/{exp_id}", headers=admin_headers)
        assert r4.json()["payment_status"] == "paid"

    def test_operator_cannot_mark_payment(self, api, base_url, operator_headers,
                                           admin_headers):
        r = api.post(f"{base_url}/api/expenditures", headers=operator_headers,
                     data={"head": "OpPay", "amount": "10"})
        exp_id = r.json()["id"]
        api.post(f"{base_url}/api/expenditures/{exp_id}/decision",
                 headers=admin_headers, json={"decision": "approve"})
        r2 = api.post(f"{base_url}/api/expenditures/{exp_id}/payment",
                      headers=operator_headers, json={"method": "cash"})
        assert r2.status_code == 403


# --- Reports ---
class TestReports:
    def test_summary_monthly(self, api, base_url, admin_headers):
        r = api.get(f"{base_url}/api/reports/summary?period=monthly", headers=admin_headers)
        assert r.status_code == 200
        rows = r.json()
        assert isinstance(rows, list)
        for row in rows:
            assert "period" in row and "head" in row
            assert "paid_total" in row and "unpaid_total" in row
            assert "total" in row and "count" in row

    def test_summary_weekly(self, api, base_url, admin_headers):
        r = api.get(f"{base_url}/api/reports/summary?period=weekly", headers=admin_headers)
        assert r.status_code == 200
        assert isinstance(r.json(), list)

    def test_stats(self, api, base_url, admin_headers):
        r = api.get(f"{base_url}/api/reports/stats", headers=admin_headers)
        assert r.status_code == 200
        d = r.json()
        for k in ["total", "count", "pending_count", "pending_amount",
                  "approved_amount", "paid_amount", "unpaid_amount"]:
            assert k in d

    def test_heads_distinct(self, api, base_url, admin_headers):
        r = api.get(f"{base_url}/api/expenditures/heads", headers=admin_headers)
        assert r.status_code == 200
        heads = r.json()
        assert isinstance(heads, list)


# --- File streaming ---
class TestFileStreaming:
    @pytest.fixture
    def exp_with_bill(self, api, base_url, operator_headers):
        png = bytes.fromhex(
            "89504E470D0A1A0A0000000D49484452000000010000000108060000001F15C489"
            "0000000A49444154789C6300010000000500010D0A2DB40000000049454E44AE426082"
        )
        files = {"bill": ("TEST_file.png", io.BytesIO(png), "image/png")}
        r = api.post(f"{base_url}/api/expenditures", headers=operator_headers,
                     data={"head": "FileTest", "amount": "1"}, files=files)
        j = r.json()
        return j

    def test_download_with_query_token(self, api, base_url, operator_ctx, exp_with_bill):
        fid = exp_with_bill["bill_file_id"]
        if not fid:
            pytest.skip("Bill upload failed (storage init issue)")
        r = api.get(f"{base_url}/api/files/{fid}?auth={operator_ctx['token']}")
        assert r.status_code == 200
        assert r.headers.get("content-type", "").startswith("image/png")

    def test_download_wrong_token(self, api, base_url, exp_with_bill):
        fid = exp_with_bill["bill_file_id"]
        if not fid:
            pytest.skip("Bill upload failed (storage init issue)")
        r = api.get(f"{base_url}/api/files/{fid}?auth=invalid_token")
        assert r.status_code == 401

    def test_download_other_operator_forbidden(self, api, base_url,
                                                exp_with_bill, operator2_ctx):
        fid = exp_with_bill["bill_file_id"]
        if not fid:
            pytest.skip("Bill upload failed (storage init issue)")
        r = api.get(f"{base_url}/api/files/{fid}?auth={operator2_ctx['token']}")
        assert r.status_code == 403


# --- Team management ---
class TestTeam:
    def test_operator_cannot_list_users(self, api, base_url, operator_headers):
        r = api.get(f"{base_url}/api/users", headers=operator_headers)
        assert r.status_code == 403

    def test_admin_lists_users(self, api, base_url, admin_headers):
        r = api.get(f"{base_url}/api/users", headers=admin_headers)
        assert r.status_code == 200
        assert isinstance(r.json(), list)

    def test_role_toggle(self, api, base_url, admin_headers, operator_ctx):
        # promote operator to admin
        r = api.patch(f"{base_url}/api/users/{operator_ctx['user_id']}/role",
                      headers=admin_headers, json={"role": "admin"})
        assert r.status_code == 200
        assert r.json()["role"] == "admin"
        # demote back
        r2 = api.patch(f"{base_url}/api/users/{operator_ctx['user_id']}/role",
                       headers=admin_headers, json={"role": "operator"})
        assert r2.status_code == 200
        assert r2.json()["role"] == "operator"

    def test_cannot_demote_only_admin(self, api, base_url, mongo_db):
        """Create isolated single-admin scenario."""
        from datetime import datetime, timedelta, timezone
        import uuid
        uid = f"solo-admin-{uuid.uuid4().hex[:8]}"
        token = f"solo_token_{uuid.uuid4().hex}"
        mongo_db.users.insert_one({
            "user_id": uid, "email": f"solo.{uid}@test.com",
            "name": "Solo", "role": "admin",
            "created_at": datetime.now(timezone.utc).isoformat(),
        })
        mongo_db.user_sessions.insert_one({
            "user_id": uid, "session_token": token,
            "expires_at": datetime.now(timezone.utc) + timedelta(days=1),
            "created_at": datetime.now(timezone.utc),
        })
        try:
            # Delete all other admins temporarily by demoting them
            other_admins = list(mongo_db.users.find({"role": "admin", "user_id": {"$ne": uid}}))
            for a in other_admins:
                mongo_db.users.update_one({"user_id": a["user_id"]},
                                          {"$set": {"role": "operator"}})
            r = api.patch(f"{base_url}/api/users/{uid}/role",
                          headers={"Authorization": f"Bearer {token}"},
                          json={"role": "operator"})
            assert r.status_code == 400
        finally:
            # restore
            for a in other_admins:
                mongo_db.users.update_one({"user_id": a["user_id"]},
                                          {"$set": {"role": "admin"}})
            mongo_db.users.delete_one({"user_id": uid})
            mongo_db.user_sessions.delete_one({"session_token": token})
