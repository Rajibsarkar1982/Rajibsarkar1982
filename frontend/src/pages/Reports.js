import { useEffect, useMemo, useState } from "react";
import api, { fmtMoney } from "@/lib/api";
import { Button } from "@/components/ui/button";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { Label } from "@/components/ui/label";
import {
  BarChart,
  Bar,
  XAxis,
  YAxis,
  ResponsiveContainer,
  Tooltip,
  Legend,
} from "recharts";

export default function Reports() {
  const [period, setPeriod] = useState("monthly");
  const [head, setHead] = useState("__all__");
  const [heads, setHeads] = useState([]);
  const [rows, setRows] = useState([]);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    api.get("/expenditures/heads").then((r) => setHeads(r.data));
  }, []);

  const load = async () => {
    setLoading(true);
    try {
      const params = { period };
      if (head && head !== "__all__") params.head = head;
      const r = await api.get("/reports/summary", { params });
      setRows(r.data);
    } finally {
      setLoading(false);
    }
  };
  useEffect(() => {
    load();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [period, head]);

  const totals = useMemo(() => {
    return rows.reduce(
      (acc, r) => {
        acc.total += r.total;
        acc.paid += r.paid_total;
        acc.unpaid += r.unpaid_total;
        acc.count += r.count;
        return acc;
      },
      { total: 0, paid: 0, unpaid: 0, count: 0 }
    );
  }, [rows]);

  // Chart data grouped by period
  const chartData = useMemo(() => {
    const map = new Map();
    for (const r of rows) {
      const b = map.get(r.period) || { period: r.period, Paid: 0, Unpaid: 0 };
      b.Paid += r.paid_total;
      b.Unpaid += r.unpaid_total;
      map.set(r.period, b);
    }
    return Array.from(map.values()).sort((a, b) => a.period.localeCompare(b.period));
  }, [rows]);

  return (
    <div className="space-y-6" data-testid="reports-page">
      {/* Filters */}
      <div className="bg-white border border-border p-6 grid md:grid-cols-4 gap-4 items-end">
        <div>
          <Label className="text-[10px] uppercase tracking-widest text-neutral-500">
            Period
          </Label>
          <Select value={period} onValueChange={setPeriod}>
            <SelectTrigger className="rounded-none mt-2 h-11" data-testid="period-select">
              <SelectValue />
            </SelectTrigger>
            <SelectContent className="rounded-none">
              <SelectItem value="weekly">Weekly</SelectItem>
              <SelectItem value="monthly">Monthly</SelectItem>
            </SelectContent>
          </Select>
        </div>
        <div>
          <Label className="text-[10px] uppercase tracking-widest text-neutral-500">
            Head / Name
          </Label>
          <Select value={head} onValueChange={setHead}>
            <SelectTrigger className="rounded-none mt-2 h-11" data-testid="head-select">
              <SelectValue />
            </SelectTrigger>
            <SelectContent className="rounded-none">
              <SelectItem value="__all__">All heads</SelectItem>
              {heads.map((h) => (
                <SelectItem key={h} value={h}>
                  {h}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
        <div className="md:col-span-2 flex md:justify-end">
          <Button
            variant="outline"
            onClick={() => window.print()}
            className="rounded-none h-11 border-black hover:bg-neutral-100 transition-colors duration-200"
            data-testid="print-report-btn"
          >
            Print Report
          </Button>
        </div>
      </div>

      {/* Totals */}
      <div className="grid md:grid-cols-4 gap-4">
        {[
          { label: "Approved Total", value: `₹ ${fmtMoney(totals.total)}` },
          { label: "Paid", value: `₹ ${fmtMoney(totals.paid)}` },
          { label: "Unpaid", value: `₹ ${fmtMoney(totals.unpaid)}` },
          { label: "Entries", value: totals.count },
        ].map((m) => (
          <div key={m.label} className="bg-white border border-border p-6">
            <div className="text-[10px] uppercase tracking-[0.25em] text-neutral-500">
              {m.label}
            </div>
            <div className="mt-3 text-3xl font-black font-mono tracking-tight">
              {m.value}
            </div>
          </div>
        ))}
      </div>

      {/* Chart */}
      <div className="bg-white border border-border p-6">
        <div className="text-[10px] uppercase tracking-[0.25em] text-neutral-500 mb-4">
          {period === "monthly" ? "Monthly" : "Weekly"} totals
        </div>
        <div className="h-72">
          <ResponsiveContainer width="100%" height="100%">
            <BarChart data={chartData}>
              <XAxis dataKey="period" stroke="#525252" fontSize={11} />
              <YAxis stroke="#525252" fontSize={11} />
              <Tooltip
                contentStyle={{ borderRadius: 0, border: "1px solid #E4E4E7" }}
              />
              <Legend />
              <Bar dataKey="Paid" stackId="a" fill="#059669" />
              <Bar dataKey="Unpaid" stackId="a" fill="#D97706" />
            </BarChart>
          </ResponsiveContainer>
        </div>
      </div>

      {/* Table */}
      <div className="bg-white border border-border">
        <div className="px-6 py-4 border-b border-border font-bold text-sm">
          Breakdown by Head × Period
        </div>
        {loading ? (
          <div className="p-6 text-sm text-neutral-500">Loading…</div>
        ) : rows.length === 0 ? (
          <div className="p-8 text-center text-sm text-neutral-500">
            No approved expenditures for this filter.
          </div>
        ) : (
          <table className="w-full text-sm" data-testid="report-table">
            <thead className="text-xs uppercase tracking-widest text-neutral-500 border-b border-border">
              <tr>
                <th className="text-left px-6 py-3">Period</th>
                <th className="text-left px-6 py-3">Head</th>
                <th className="text-right px-6 py-3">Entries</th>
                <th className="text-right px-6 py-3">Paid</th>
                <th className="text-right px-6 py-3">Unpaid</th>
                <th className="text-right px-6 py-3">Total</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((r, i) => (
                <tr
                  key={`${r.period}-${r.head}-${i}`}
                  className="border-b border-border hover:bg-neutral-50 transition-colors duration-200"
                >
                  <td className="px-6 py-3 font-medium">{r.period}</td>
                  <td className="px-6 py-3">{r.head}</td>
                  <td className="px-6 py-3 text-right font-mono">{r.count}</td>
                  <td className="px-6 py-3 text-right font-mono text-emerald-700">
                    ₹ {fmtMoney(r.paid_total)}
                  </td>
                  <td className="px-6 py-3 text-right font-mono text-amber-700">
                    ₹ {fmtMoney(r.unpaid_total)}
                  </td>
                  <td className="px-6 py-3 text-right font-mono font-bold">
                    ₹ {fmtMoney(r.total)}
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
