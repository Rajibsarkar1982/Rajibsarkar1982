import { useEffect, useMemo, useState } from "react";
import api, { fmtMoney, fmtDate, fmtDateShort } from "@/lib/api";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import { Label } from "@/components/ui/label";
import { Checkbox } from "@/components/ui/checkbox";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { Badge } from "@/components/ui/badge";
import { useAuth } from "@/context/AuthContext";
import { Printer, Search as SearchIcon } from "lucide-react";

function statusLabel(s) {
  if (s === "approved") return "Approved";
  if (s === "rejected") return "Rejected";
  return "Pending";
}

export default function Search() {
  const { user } = useAuth();
  const [q, setQ] = useState("");
  const [head, setHead] = useState("__all__");
  const [status, setStatus] = useState("__all__");
  const [payment, setPayment] = useState("__all__");
  const [from, setFrom] = useState("");
  const [to, setTo] = useState("");
  const [heads, setHeads] = useState([]);
  const [rows, setRows] = useState([]);
  const [selected, setSelected] = useState(new Set());

  useEffect(() => {
    api.get("/expenditures/heads").then((r) => setHeads(r.data));
  }, []);

  const search = async () => {
    const params = {};
    if (q) params.q = q;
    if (head && head !== "__all__") params.head = head;
    if (status && status !== "__all__") params.status = status;
    if (payment && payment !== "__all__") params.payment_status = payment;
    if (from) params.date_from = from;
    if (to) params.date_to = to;
    const r = await api.get("/expenditures", { params });
    setRows(r.data);
    setSelected(new Set());
  };
  useEffect(() => {
    search();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const toggle = (id) => {
    const next = new Set(selected);
    next.has(id) ? next.delete(id) : next.add(id);
    setSelected(next);
  };
  const toggleAll = () => {
    if (selected.size === rows.length) setSelected(new Set());
    else setSelected(new Set(rows.map((r) => r.id)));
  };

  const printRows = useMemo(
    () => (selected.size === 0 ? rows : rows.filter((r) => selected.has(r.id))),
    [rows, selected]
  );

  const totals = useMemo(() => {
    return printRows.reduce(
      (acc, r) => {
        acc.total += r.amount;
        if (r.status === "approved") acc.approved += r.amount;
        if (r.payment_status === "paid") acc.paid += r.amount;
        else if (r.status === "approved") acc.unpaid += r.amount;
        return acc;
      },
      { total: 0, approved: 0, paid: 0, unpaid: 0 }
    );
  }, [printRows]);

  return (
    <div className="space-y-6" data-testid="search-page">
      {/* Filters */}
      <div className="bg-white border border-border p-6 grid md:grid-cols-6 gap-4 print:hidden">
        <div className="md:col-span-2">
          <Label className="text-[10px] uppercase tracking-widest text-neutral-500">
            Search
          </Label>
          <Input
            value={q}
            onChange={(e) => setQ(e.target.value)}
            className="rounded-none mt-2 h-11"
            placeholder="Head, description, operator…"
            data-testid="search-q"
          />
        </div>
        <div>
          <Label className="text-[10px] uppercase tracking-widest text-neutral-500">
            Head
          </Label>
          <Select value={head} onValueChange={setHead}>
            <SelectTrigger className="rounded-none mt-2 h-11" data-testid="search-head">
              <SelectValue placeholder="All" />
            </SelectTrigger>
            <SelectContent className="rounded-none">
              <SelectItem value="__all__">All</SelectItem>
              {heads.map((h) => (
                <SelectItem key={h} value={h}>
                  {h}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
        <div>
          <Label className="text-[10px] uppercase tracking-widest text-neutral-500">
            Status
          </Label>
          <Select value={status} onValueChange={setStatus}>
            <SelectTrigger className="rounded-none mt-2 h-11" data-testid="search-status">
              <SelectValue />
            </SelectTrigger>
            <SelectContent className="rounded-none">
              <SelectItem value="__all__">All</SelectItem>
              <SelectItem value="pending">Pending</SelectItem>
              <SelectItem value="approved">Approved</SelectItem>
              <SelectItem value="rejected">Rejected</SelectItem>
            </SelectContent>
          </Select>
        </div>
        <div>
          <Label className="text-[10px] uppercase tracking-widest text-neutral-500">
            Payment
          </Label>
          <Select value={payment} onValueChange={setPayment}>
            <SelectTrigger className="rounded-none mt-2 h-11" data-testid="search-payment">
              <SelectValue />
            </SelectTrigger>
            <SelectContent className="rounded-none">
              <SelectItem value="__all__">All</SelectItem>
              <SelectItem value="paid">Paid</SelectItem>
              <SelectItem value="unpaid">Unpaid</SelectItem>
            </SelectContent>
          </Select>
        </div>
        <div>
          <Label className="text-[10px] uppercase tracking-widest text-neutral-500">
            From
          </Label>
          <Input
            type="date"
            value={from}
            onChange={(e) => setFrom(e.target.value)}
            className="rounded-none mt-2 h-11"
            data-testid="search-from"
          />
        </div>
        <div>
          <Label className="text-[10px] uppercase tracking-widest text-neutral-500">
            To
          </Label>
          <Input
            type="date"
            value={to}
            onChange={(e) => setTo(e.target.value)}
            className="rounded-none mt-2 h-11"
            data-testid="search-to"
          />
        </div>
        <div className="md:col-span-6 flex gap-3">
          <Button
            onClick={search}
            className="rounded-none h-11 bg-black text-white hover:bg-neutral-800 transition-colors duration-200"
            data-testid="search-btn"
          >
            <SearchIcon className="w-4 h-4 mr-2" /> Search
          </Button>
          <Button
            variant="outline"
            onClick={() => window.print()}
            className="rounded-none h-11 border-black hover:bg-neutral-100 transition-colors duration-200"
            data-testid="print-btn"
          >
            <Printer className="w-4 h-4 mr-2" />
            Print {selected.size > 0 ? `(${selected.size} selected)` : `(${rows.length} rows)`}
          </Button>
        </div>
      </div>

      {/* Table (screen) */}
      <div className="bg-white border border-border print:hidden">
        <div className="px-6 py-4 border-b border-border flex items-center justify-between">
          <div className="font-bold text-sm">
            {rows.length} {rows.length === 1 ? "result" : "results"}
          </div>
          <label className="flex items-center gap-2 text-xs text-neutral-500">
            <Checkbox
              checked={selected.size === rows.length && rows.length > 0}
              onCheckedChange={toggleAll}
              className="rounded-none"
              data-testid="select-all"
            />
            <span>Select all</span>
          </label>
        </div>
        {rows.length === 0 ? (
          <div className="p-8 text-center text-sm text-neutral-500">
            No matches. Try widening your filters.
          </div>
        ) : (
          <table className="w-full text-sm" data-testid="search-table">
            <thead className="text-xs uppercase tracking-widest text-neutral-500 border-b border-border">
              <tr>
                <th className="px-4 py-3"></th>
                <th className="text-left px-4 py-3">Date</th>
                <th className="text-left px-4 py-3">Head</th>
                <th className="text-left px-4 py-3">Operator</th>
                <th className="text-left px-4 py-3">Status</th>
                <th className="text-left px-4 py-3">Payment</th>
                <th className="text-right px-4 py-3">Amount</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((r) => (
                <tr
                  key={r.id}
                  className="border-b border-border hover:bg-neutral-50 transition-colors duration-200"
                >
                  <td className="px-4 py-3">
                    <Checkbox
                      checked={selected.has(r.id)}
                      onCheckedChange={() => toggle(r.id)}
                      className="rounded-none"
                      data-testid={`row-select-${r.id}`}
                    />
                  </td>
                  <td className="px-4 py-3 whitespace-nowrap text-neutral-500">
                    {fmtDateShort(r.created_at)}
                  </td>
                  <td className="px-4 py-3 font-medium">{r.head}</td>
                  <td className="px-4 py-3 text-neutral-600">{r.operator_name}</td>
                  <td className="px-4 py-3">
                    <Badge
                      className={`rounded-none ${
                        r.status === "approved"
                          ? "bg-black text-white hover:bg-black"
                          : r.status === "rejected"
                            ? "bg-red-600 text-white hover:bg-red-600"
                            : "border border-black bg-white text-black hover:bg-white"
                      }`}
                    >
                      {statusLabel(r.status)}
                    </Badge>
                  </td>
                  <td className="px-4 py-3">
                    {r.status === "approved" ? (
                      r.payment_status === "paid" ? (
                        <Badge className="rounded-none bg-emerald-600 text-white hover:bg-emerald-600">
                          Paid
                        </Badge>
                      ) : (
                        <Badge className="rounded-none bg-amber-500 text-white hover:bg-amber-500">
                          Pending
                        </Badge>
                      )
                    ) : (
                      <span className="text-neutral-400 text-xs">—</span>
                    )}
                  </td>
                  <td className="px-4 py-3 text-right font-mono">
                    ₹ {fmtMoney(r.amount)}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>

      {/* Print statement */}
      <div className="hidden print:block" data-testid="print-statement">
        <div className="flex items-start justify-between border-b-2 border-black pb-4">
          <div>
            <div className="text-[10px] uppercase tracking-[0.3em] text-neutral-500">
              Expenditure Statement
            </div>
            <div className="text-2xl font-black tracking-tight">Ledger OS</div>
          </div>
          <div className="text-right text-xs text-neutral-600">
            <div>Generated: {fmtDate(new Date().toISOString())}</div>
            <div>Requested by: {user?.name} ({user?.role})</div>
            {(from || to) && (
              <div>
                Period: {from || "—"} → {to || "—"}
              </div>
            )}
            {head !== "__all__" && <div>Head: {head}</div>}
          </div>
        </div>

        <table className="w-full text-xs mt-6 border-collapse">
          <thead>
            <tr className="border-b border-black">
              <th className="text-left py-2">Date</th>
              <th className="text-left py-2">Head</th>
              <th className="text-left py-2">Operator</th>
              <th className="text-left py-2">Description</th>
              <th className="text-left py-2">Approval</th>
              <th className="text-left py-2">Payment</th>
              <th className="text-right py-2">Amount (₹)</th>
            </tr>
          </thead>
          <tbody>
            {printRows.map((r) => (
              <tr key={r.id} className="border-b border-neutral-300">
                <td className="py-2 whitespace-nowrap">{fmtDateShort(r.created_at)}</td>
                <td className="py-2">{r.head}</td>
                <td className="py-2">{r.operator_name}</td>
                <td className="py-2">{r.description || "—"}</td>
                <td className="py-2">{statusLabel(r.status)}</td>
                <td className="py-2">
                  {r.status === "approved"
                    ? r.payment_status === "paid"
                      ? `Paid · ${r.payment_method || ""}`
                      : "Pending"
                    : "—"}
                </td>
                <td className="py-2 text-right font-mono">{fmtMoney(r.amount)}</td>
              </tr>
            ))}
          </tbody>
          <tfoot>
            <tr className="border-t-2 border-black">
              <td colSpan={6} className="py-2 text-right font-bold">
                Total
              </td>
              <td className="py-2 text-right font-mono font-bold">
                {fmtMoney(totals.total)}
              </td>
            </tr>
            <tr>
              <td colSpan={6} className="py-1 text-right text-neutral-600">
                Approved
              </td>
              <td className="py-1 text-right font-mono">{fmtMoney(totals.approved)}</td>
            </tr>
            <tr>
              <td colSpan={6} className="py-1 text-right text-neutral-600">
                Paid
              </td>
              <td className="py-1 text-right font-mono">{fmtMoney(totals.paid)}</td>
            </tr>
            <tr>
              <td colSpan={6} className="py-1 text-right text-neutral-600">
                Unpaid (Approved)
              </td>
              <td className="py-1 text-right font-mono">{fmtMoney(totals.unpaid)}</td>
            </tr>
          </tfoot>
        </table>

        <div className="mt-8 text-[10px] text-neutral-500">
          This statement is a computer-generated document. Amounts are in Indian Rupees.
        </div>
      </div>
    </div>
  );
}
