# Auth-Gated App Testing Playbook (Emergent Google Auth)

## Step 1: Seed Test User & Session directly in MongoDB
```bash
mongosh --eval "
use('test_database');
var adminId = 'test-admin-' + Date.now();
var opId = 'test-op-' + Date.now();
var adminToken = 'test_session_admin_' + Date.now();
var opToken = 'test_session_op_' + Date.now();
var future = new Date(Date.now() + 7*24*60*60*1000);

db.users.insertOne({user_id: adminId, email: 'admin.test@example.com', name: 'Admin Test', role: 'admin', created_at: new Date().toISOString()});
db.users.insertOne({user_id: opId, email: 'operator.test@example.com', name: 'Operator Test', role: 'operator', created_at: new Date().toISOString()});
db.user_sessions.insertOne({user_id: adminId, session_token: adminToken, expires_at: future, created_at: new Date()});
db.user_sessions.insertOne({user_id: opId, session_token: opToken, expires_at: future, created_at: new Date()});
print('Admin token: ' + adminToken);
print('Operator token: ' + opToken);
"
```

## Step 2: Test Backend API
```bash
BASE_URL="https://<preview-url>"
curl "$BASE_URL/api/auth/me" -H "Authorization: Bearer $ADMIN_TOKEN"
curl "$BASE_URL/api/expenditures" -H "Authorization: Bearer $OP_TOKEN"
```

## Step 3: Browser Testing (Playwright)
```python
await page.context.add_cookies([{
    "name": "session_token", "value": ADMIN_TOKEN,
    "domain": "your-app.com", "path": "/",
    "httpOnly": True, "secure": True, "sameSite": "None"
}])
await page.goto("https://your-app.com/dashboard")
```

## Checklist
- [ ] users.user_id matches user_sessions.user_id
- [ ] expires_at is timezone-aware in the future
- [ ] session_token cookie has path=/, secure, sameSite=None
- [ ] Backend routes prefixed with /api
- [ ] `/api/auth/me` returns 200 for valid token
- [ ] Non-admin cannot access `/api/users` or `/api/expenditures/{id}/decision`

## Success Indicators
- ✅ `/api/auth/me` returns user with correct role
- ✅ Admin sees admin nav; Operator sees operator nav
- ✅ CRUD on expenditures, approval, payment, reports work

## Failure Indicators
- ❌ 401 on `/api/auth/me`
- ❌ Missing `session_token` cookie after `/api/auth/session`
- ❌ 403 when role mismatch (expected behavior — verify UI hides those actions)
