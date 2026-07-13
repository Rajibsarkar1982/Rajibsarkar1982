import { useEffect, useState } from "react";
import api, { API, fmtMoney, fmtDate } from "@/lib/api";
import { Button } from "@/components/ui/button";
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogFooter,
} from "@/components/ui/dialog";
import { Textarea } from "@/components/ui/textarea";
import { Badge } from "@/components/ui/badge";
import { toast } from "sonner";
import { FileText, Check, X, ExternalLink } from "lucide-react";

function BillPreview({ exp }) {
  if (!exp.bill_file_id)
    return (
      <div className="border border-dashed border-neutral-300 p-8 text-center text-sm text-neutral-500">
        No bill attached
      </div>
    );
  const url = `${API}/files/${exp.bill_file_id}`;
  const isPdf = exp.bill_content_type === "application/pdf";
  return (
    <div className="border border-border bg-neutral-50">
      <div className="flex items-center justify-between px-4 py-3 border-b border-border bg-white">
        <div className="flex items-center gap-2 text-xs">
          <FileText className="w-4 h-4" />
          <span className="font-medium">{exp.bill_filename}</span>
          <span className="text-neutral-500">· {exp.bill_content_type}</span>
        </div>
        <a
          href={url}
          target="_blank"
          rel="noreferrer"
          className="text-xs uppercase tracking-widest text-neutral-500 hover:text-black transition-colors duration-200 flex items-center gap-1"
          data-testid="open-bill-btn"
        >
          Open <ExternalLink className="w-3 h-3" />
        </a>
      </div>
      <div className="h-96">
        {isPdf ? (
          <iframe
            src={url}
            title="Bill preview"
            className="w-full h-full"
            data-testid="bill-iframe"
          />
        ) : (
          <img
            src={url}
            alt="Bill preview"
            className="w-full h-full object-contain bg-white"
            data-testid="bill-image"
          />
        )}
      </div>
    </div>
  );
}

export default function Approvals() {
  const [items, setItems] = useState([]);
  const [active, setActive] = useState(null);
  const [reason, setReason] = useState("");
  const [busy, setBusy] = useState(false);

  const load = async () => {
    const r = await api.get("/expenditures", { params: { status: "pending" } });
    setItems(r.data);
  };
  useEffect(() => {
    load();
  }, []);

  const decide = async (decision) => {
    if (!active) return;
    if (decision === "reject" && !reason.trim()) {
      toast.error("Please provide a reason for rejection.");
      return;
    }
    setBusy(true);
    try {
      await api.post(`/expenditures/${active.id}/decision`, {
        decision,
        reason,
      });
      toast.success(`Expenditure ${decision === "approve" ? "approved" : "rejected"}.`);
      setActive(null);
      setReason("");
      load();
    } catch (e) {
      toast.error(e?.response?.data?.detail || "Failed");
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="space-y-6" data-testid="approvals-page">
      <div className="bg-white border border-border">
        <div className="px-6 py-4 border-b border-border">
          <div className="text-[10px] uppercase tracking-[0.25em] text-neutral-500">
            Awaiting decision
          </div>
          <div className="mt-1 font-bold text-lg tracking-tight">
            {items.length} pending {items.length === 1 ? "entry" : "entries"}
          </div>
        </div>
        {items.length === 0 ? (
          <div className="p-10 text-center text-sm text-neutral-500">
            All clear. No expenditures are waiting for approval.
          </div>
        ) : (
          <table className="w-full text-sm">
            <thead className="text-xs uppercase tracking-widest text-neutral-500 border-b border-border">
              <tr>
                <th className="text-left px-6 py-3">Head</th>
                <th className="text-left px-6 py-3">Operator</th>
                <th className="text-left px-6 py-3">Bill</th>
                <th className="text-right px-6 py-3">Amount</th>
                <th className="text-right px-6 py-3">Submitted</th>
                <th className="text-right px-6 py-3">Action</th>
              </tr>
            </thead>
            <tbody>
              {items.map((r) => (
                <tr key={r.id} className="border-b border-border hover:bg-neutral-50 transition-colors duration-200">
                  <td className="px-6 py-3 font-medium">{r.head}</td>
                  <td className="px-6 py-3 text-neutral-600">{r.operator_name}</td>
                  <td className="px-6 py-3">
                    {r.bill_file_id ? (
                      <Badge className="rounded-none bg-neutral-100 text-neutral-800 hover:bg-neutral-100">
                        Attached
                      </Badge>
                    ) : (
                      <span className="text-neutral-400 text-xs">—</span>
                    )}
                  </td>
                  <td className="px-6 py-3 text-right font-mono">₹ {fmtMoney(r.amount)}</td>
                  <td className="px-6 py-3 text-right text-neutral-500 whitespace-nowrap">
                    {fmtDate(r.created_at)}
                  </td>
                  <td className="px-6 py-3 text-right">
                    <Button
                      onClick={() => setActive(r)}
                      className="rounded-none h-8 bg-black text-white hover:bg-neutral-800 transition-colors duration-200"
                      data-testid={`review-btn-${r.id}`}
                    >
                      Review
                    </Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>

      <Dialog open={!!active} onOpenChange={(o) => !o && setActive(null)}>
        <DialogContent className="rounded-none max-w-3xl" data-testid="review-dialog">
          <DialogHeader>
            <DialogTitle className="tracking-tight">
              Review · {active?.head}
            </DialogTitle>
          </DialogHeader>
          {active && (
            <div className="space-y-4">
              <div className="grid grid-cols-2 gap-4 text-sm">
                <div>
                  <div className="text-[10px] uppercase tracking-widest text-neutral-500">
                    Operator
                  </div>
                  <div>{active.operator_name}</div>
                  <div className="text-neutral-500 text-xs">{active.operator_email}</div>
                </div>
                <div>
                  <div className="text-[10px] uppercase tracking-widest text-neutral-500">
                    Amount
                  </div>
                  <div className="font-mono text-lg">₹ {fmtMoney(active.amount)}</div>
                </div>
                <div className="col-span-2">
                  <div className="text-[10px] uppercase tracking-widest text-neutral-500">
                    Description
                  </div>
                  <div className="text-neutral-700">
                    {active.description || <span className="text-neutral-400">—</span>}
                  </div>
                </div>
              </div>
              <BillPreview exp={active} />
              <div>
                <div className="text-[10px] uppercase tracking-widest text-neutral-500 mb-2">
                  Reason (required for rejection)
                </div>
                <Textarea
                  className="rounded-none"
                  value={reason}
                  onChange={(e) => setReason(e.target.value)}
                  data-testid="reject-reason"
                  placeholder="Reason will be visible to the operator"
                />
              </div>
            </div>
          )}
          <DialogFooter className="gap-2">
            <Button
              variant="outline"
              className="rounded-none border-red-600 text-red-700 hover:bg-red-50 transition-colors duration-200"
              onClick={() => decide("reject")}
              disabled={busy}
              data-testid="reject-btn"
            >
              <X className="w-4 h-4 mr-1" /> Reject
            </Button>
            <Button
              className="rounded-none bg-black text-white hover:bg-neutral-800 transition-colors duration-200"
              onClick={() => decide("approve")}
              disabled={busy}
              data-testid="approve-btn"
            >
              <Check className="w-4 h-4 mr-1" /> Approve
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  );
}
