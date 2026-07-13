import { useEffect, useState } from "react";
import api, { fmtMoney, fmtDate } from "@/lib/api";
import { Button } from "@/components/ui/button";
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogFooter,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { Label } from "@/components/ui/label";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { Badge } from "@/components/ui/badge";
import { toast } from "sonner";
import { Wallet } from "lucide-react";

const METHODS = ["Cash", "Bank Transfer", "UPI", "Cheque", "Card", "Other"];

export default function Payments() {
  const [items, setItems] = useState([]);
  const [active, setActive] = useState(null);
  const [method, setMethod] = useState(METHODS[0]);
  const [reference, setReference] = useState("");
  const [note, setNote] = useState("");
  const [busy, setBusy] = useState(false);
  const [tab, setTab] = useState("unpaid");

  const load = async () => {
    const params = { status: "approved" };
    if (tab === "unpaid") params.payment_status = "unpaid";
    if (tab === "paid") params.payment_status = "paid";
    const r = await api.get("/expenditures", { params });
    setItems(r.data);
  };
  useEffect(() => {
    load();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [tab]);

  const openPay = (row) => {
    setActive(row);
    setMethod(METHODS[0]);
    setReference("");
    setNote("");
  };

  const submitPay = async () => {
    setBusy(true);
    try {
      await api.post(`/expenditures/${active.id}/payment`, {
        method,
        reference,
        note,
      });
      toast.success("Payment recorded.");
      setActive(null);
      load();
    } catch (e) {
      toast.error(e?.response?.data?.detail || "Failed");
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="space-y-6" data-testid="payments-page">
      <div className="bg-white border border-border">
        <div className="px-6 py-4 border-b border-border flex items-center justify-between">
          <div>
            <div className="text-[10px] uppercase tracking-[0.25em] text-neutral-500">
              Approved expenditures
            </div>
            <div className="mt-1 font-bold text-lg tracking-tight">
              Payment Management
            </div>
          </div>
          <div className="flex border border-black" data-testid="payments-tabs">
            {["unpaid", "paid", "all"].map((t) => (
              <button
                key={t}
                onClick={() => setTab(t)}
                className={`px-4 py-2 text-xs uppercase tracking-widest transition-colors duration-200 ${
                  tab === t
                    ? "bg-black text-white"
                    : "bg-white text-neutral-700 hover:bg-neutral-100"
                }`}
                data-testid={`tab-${t}`}
              >
                {t}
              </button>
            ))}
          </div>
        </div>

        {items.length === 0 ? (
          <div className="p-10 text-center text-sm text-neutral-500">
            No expenditures under this filter.
          </div>
        ) : (
          <table className="w-full text-sm">
            <thead className="text-xs uppercase tracking-widest text-neutral-500 border-b border-border">
              <tr>
                <th className="text-left px-6 py-3">Head</th>
                <th className="text-left px-6 py-3">Operator</th>
                <th className="text-left px-6 py-3">Status</th>
                <th className="text-right px-6 py-3">Amount</th>
                <th className="text-right px-6 py-3">Approved</th>
                <th className="text-right px-6 py-3">Action</th>
              </tr>
            </thead>
            <tbody>
              {items.map((r) => (
                <tr key={r.id} className="border-b border-border hover:bg-neutral-50 transition-colors duration-200">
                  <td className="px-6 py-3 font-medium">{r.head}</td>
                  <td className="px-6 py-3 text-neutral-600">{r.operator_name}</td>
                  <td className="px-6 py-3">
                    {r.payment_status === "paid" ? (
                      <Badge className="rounded-none bg-emerald-600 text-white hover:bg-emerald-600">
                        Paid · {r.payment_method}
                      </Badge>
                    ) : (
                      <Badge className="rounded-none bg-amber-500 text-white hover:bg-amber-500">
                        Pending Payment
                      </Badge>
                    )}
                  </td>
                  <td className="px-6 py-3 text-right font-mono">
                    ₹ {fmtMoney(r.amount)}
                  </td>
                  <td className="px-6 py-3 text-right text-neutral-500 whitespace-nowrap">
                    {fmtDate(r.approved_at)}
                  </td>
                  <td className="px-6 py-3 text-right">
                    {r.payment_status === "paid" ? (
                      <span className="text-xs text-neutral-500">
                        Paid on {fmtDate(r.payment_date)}
                      </span>
                    ) : (
                      <Button
                        onClick={() => openPay(r)}
                        className="rounded-none h-8 bg-black text-white hover:bg-neutral-800 transition-colors duration-200"
                        data-testid={`pay-btn-${r.id}`}
                      >
                        <Wallet className="w-3 h-3 mr-1" /> Record Payment
                      </Button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>

      <Dialog open={!!active} onOpenChange={(o) => !o && setActive(null)}>
        <DialogContent className="rounded-none max-w-md" data-testid="pay-dialog">
          <DialogHeader>
            <DialogTitle>Record Payment</DialogTitle>
          </DialogHeader>
          {active && (
            <div className="space-y-4">
              <div className="border border-border p-4 bg-neutral-50">
                <div className="text-xs text-neutral-500 uppercase tracking-widest">
                  {active.head}
                </div>
                <div className="text-2xl font-mono mt-1">
                  ₹ {fmtMoney(active.amount)}
                </div>
                <div className="text-xs text-neutral-500 mt-1">
                  {active.operator_name}
                </div>
              </div>

              <div>
                <Label className="text-xs uppercase tracking-widest">Method</Label>
                <Select value={method} onValueChange={setMethod}>
                  <SelectTrigger
                    className="rounded-none mt-2 h-11"
                    data-testid="pay-method-select"
                  >
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent className="rounded-none">
                    {METHODS.map((m) => (
                      <SelectItem key={m} value={m}>
                        {m}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>
              <div>
                <Label className="text-xs uppercase tracking-widest">
                  Reference / Txn ID
                </Label>
                <Input
                  value={reference}
                  onChange={(e) => setReference(e.target.value)}
                  className="rounded-none mt-2 h-11"
                  placeholder="Optional"
                  data-testid="pay-reference"
                />
              </div>
              <div>
                <Label className="text-xs uppercase tracking-widest">Note</Label>
                <Textarea
                  value={note}
                  onChange={(e) => setNote(e.target.value)}
                  className="rounded-none mt-2"
                  placeholder="Optional"
                  data-testid="pay-note"
                />
              </div>
            </div>
          )}
          <DialogFooter>
            <Button
              className="rounded-none bg-black text-white hover:bg-neutral-800 transition-colors duration-200"
              onClick={submitPay}
              disabled={busy}
              data-testid="submit-payment-btn"
            >
              Mark as Paid
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  );
}
