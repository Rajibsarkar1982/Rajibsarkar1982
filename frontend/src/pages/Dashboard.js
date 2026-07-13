import { useEffect, useState } from "react";
import { useAuth } from "@/context/AuthContext";
import api, { fmtMoney, fmtDate } from "@/lib/api";
import { Card, CardContent } from "@/components/ui/card";
import { Badge } from "@/components/ui/badge";
import { Link } from "react-router-dom";
import { ArrowUpRight, CircleAlert, CheckCircle2, Clock } from "lucide-react";

function Metric({ label, value, sub, testId, accent }) {
  return (
    <div
      className={`bg-white border border-border p-6 ${accent || ""}`}
      data-testid={testId}
    >
      <div className="text-[10px] uppercase tracking-[0.25em] text-neutral-500">
        {label}
      </div>
      <div className="mt-3 font-black tracking-tight text-3xl md:text-4xl text-neutral-900 font-mono">
        {value}
      </div>
      {sub && <div className="mt-2 text-xs text-neutral-500">{sub}</div>}
    </div>
  );
}

function statusBadge(status) {
  if (status === "approved")
    return (
      <Badge className="rounded-none bg-black text-white hover:bg-black">
        Approved
      </Badge>
    );
  if (status === "rejected")
    return (
      <Badge className="rounded-none bg-red-600 text-white hover:bg-red-600">
        Rejected
      </Badge>
    );
  return (
    <Badge className="rounded-none border border-black bg-white text-black hover:bg-white">
      Pending
    </Badge>
  );
}

function payBadge(status) {
  if (status === "paid")
    return (
      <Badge className="rounded-none bg-emerald-600 text-white hover:bg-emerald-600">
        Paid
      </Badge>
    );
  return (
    <Badge className="rounded-none bg-amber-500 text-white hover:bg-amber-500">
      Pending
    </Badge>
  );
}

export default function Dashboard() {
  const { user } = useAuth();
  const [stats, setStats] = useState(null);
  const [recent, setRecent] = useState([]);
  const [pendingPayments, setPendingPayments] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    (async () => {
      try {
        const [s, r, p] = await Promise.all([
          api.get("/reports/stats"),
          api.get("/expenditures", { params: { mine: user?.role === "operator" } }),
          api.get("/expenditures", {
            params: { status: "approved", payment_status: "unpaid" },
          }),
        ]);
        setStats(s.data);
        setRecent(r.data.slice(0, 6));
        setPendingPayments(p.data);
      } finally {
        setLoading(false);
      }
    })();
  }, [user]);

  return (
    <div className="space-y-8" data-testid="dashboard-page">
      {/* North star row */}
      <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
        <Metric
          label={user?.role === "admin" ? "Total Ledger" : "Your Ledger"}
          value={`₹ ${fmtMoney(stats?.total)}`}
          sub={`${stats?.count || 0} entries · all-time`}
          testId="metric-total"
        />
        <Metric
          label="Pending Approvals"
          value={stats?.pending_count || 0}
          sub={`₹ ${fmtMoney(stats?.pending_amount)} awaiting review`}
          testId="metric-pending"
        />
        <Metric
          label="Paid"
          value={`₹ ${fmtMoney(stats?.paid_amount)}`}
          sub="Approved & settled"
          testId="metric-paid"
        />
        <Metric
          label="Unpaid (Approved)"
          value={`₹ ${fmtMoney(stats?.unpaid_amount)}`}
          sub="Awaiting payment"
          testId="metric-unpaid"
        />
      </div>

      {/* Pending payment notices for operators */}
      {user?.role === "operator" && (
        <div
          className="bg-white border border-border"
          data-testid="operator-notices"
        >
          <div className="px-6 py-4 border-b border-border flex items-center gap-2">
            <CircleAlert className="w-4 h-4" />
            <div className="font-bold text-sm">Pending Payment Notices</div>
          </div>
          {pendingPayments.filter((e) => e.operator_id === user.user_id).length === 0 ? (
            <div className="p-6 text-sm text-neutral-500">
              You have no unpaid approved expenditures. All clear.
            </div>
          ) : (
            <ul className="divide-y divide-border">
              {pendingPayments
                .filter((e) => e.operator_id === user.user_id)
                .map((e) => (
                  <li
                    key={e.id}
                    className="px-6 py-4 flex items-center justify-between"
                    data-testid={`notice-${e.id}`}
                  >
                    <div>
                      <div className="text-sm font-medium">{e.head}</div>
                      <div className="text-xs text-neutral-500">
                        Approved on {fmtDate(e.approved_at)}
                      </div>
                    </div>
                    <div className="font-mono text-sm">₹ {fmtMoney(e.amount)}</div>
                  </li>
                ))}
            </ul>
          )}
        </div>
      )}

      {/* Recent activity */}
      <div className="bg-white border border-border">
        <div className="px-6 py-4 border-b border-border flex items-center justify-between">
          <div className="font-bold text-sm">Recent Activity</div>
          <Link
            to="/search"
            className="text-xs uppercase tracking-widest text-neutral-500 hover:text-black transition-colors duration-200 flex items-center gap-1"
            data-testid="see-all-link"
          >
            See all <ArrowUpRight className="w-3 h-3" />
          </Link>
        </div>
        {loading ? (
          <div className="p-6 text-sm text-neutral-500">Loading…</div>
        ) : recent.length === 0 ? (
          <div className="p-8 text-sm text-neutral-500 text-center">
            No expenditures yet. Create your first one from “New Expenditure”.
          </div>
        ) : (
          <table className="w-full text-sm" data-testid="recent-table">
            <thead className="text-xs uppercase tracking-widest text-neutral-500 border-b border-border">
              <tr>
                <th className="text-left px-6 py-3">Head</th>
                <th className="text-left px-6 py-3">Operator</th>
                <th className="text-left px-6 py-3">Status</th>
                <th className="text-left px-6 py-3">Payment</th>
                <th className="text-right px-6 py-3">Amount</th>
                <th className="text-right px-6 py-3">Date</th>
              </tr>
            </thead>
            <tbody>
              {recent.map((r) => (
                <tr
                  key={r.id}
                  className="border-b border-border hover:bg-neutral-50 transition-colors duration-200"
                >
                  <td className="px-6 py-3 font-medium">{r.head}</td>
                  <td className="px-6 py-3 text-neutral-600">{r.operator_name}</td>
                  <td className="px-6 py-3">{statusBadge(r.status)}</td>
                  <td className="px-6 py-3">
                    {r.status === "approved" ? payBadge(r.payment_status) : "—"}
                  </td>
                  <td className="px-6 py-3 text-right font-mono">
                    ₹ {fmtMoney(r.amount)}
                  </td>
                  <td className="px-6 py-3 text-right text-neutral-500 whitespace-nowrap">
                    {fmtDate(r.created_at)}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>
    </div>
  );
}
