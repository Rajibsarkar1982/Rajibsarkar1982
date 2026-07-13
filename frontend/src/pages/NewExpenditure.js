import { useState } from "react";
import { useNavigate } from "react-router-dom";
import api from "@/lib/api";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import { Textarea } from "@/components/ui/textarea";
import { toast } from "sonner";
import { UploadCloud, FileText, X } from "lucide-react";

const ACCEPT = "image/jpeg,image/jpg,image/png,application/pdf";
const MAX_MB = 10;

export default function NewExpenditure() {
  const navigate = useNavigate();
  const [head, setHead] = useState("");
  const [amount, setAmount] = useState("");
  const [description, setDescription] = useState("");
  const [file, setFile] = useState(null);
  const [submitting, setSubmitting] = useState(false);

  const onFile = (f) => {
    if (!f) return setFile(null);
    if (!ACCEPT.split(",").includes(f.type)) {
      toast.error("Only JPG, PNG or PDF are allowed.");
      return;
    }
    if (f.size > MAX_MB * 1024 * 1024) {
      toast.error(`File too large (max ${MAX_MB} MB).`);
      return;
    }
    setFile(f);
  };

  const submit = async (e) => {
    e.preventDefault();
    if (!head.trim() || !amount) {
      toast.error("Head and amount are required.");
      return;
    }
    const fd = new FormData();
    fd.append("head", head.trim());
    fd.append("amount", amount);
    fd.append("description", description);
    if (file) fd.append("bill", file);

    setSubmitting(true);
    try {
      await api.post("/expenditures", fd, {
        headers: { "Content-Type": "multipart/form-data" },
      });
      toast.success("Expenditure submitted for approval.");
      navigate("/dashboard");
    } catch (err) {
      toast.error(err?.response?.data?.detail || "Failed to submit");
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="max-w-3xl" data-testid="new-expenditure-page">
      <div className="bg-white border border-border">
        <div className="px-6 md:px-8 py-5 border-b border-border">
          <div className="text-[10px] uppercase tracking-[0.25em] text-neutral-500">
            Data Entry
          </div>
          <div className="mt-1 font-bold text-xl tracking-tight">
            New Expenditure
          </div>
        </div>
        <form onSubmit={submit} className="p-6 md:p-8 space-y-6">
          <div className="grid md:grid-cols-2 gap-6">
            <div>
              <Label htmlFor="head" className="text-xs uppercase tracking-widest">
                Head / Name
              </Label>
              <Input
                id="head"
                data-testid="input-head"
                value={head}
                onChange={(e) => setHead(e.target.value)}
                placeholder="e.g. Office Rent, Fuel, Salary — John"
                className="rounded-none mt-2 h-11"
                required
              />
              <div className="mt-1 text-[11px] text-neutral-500">
                Any name. Reports will group by this head.
              </div>
            </div>
            <div>
              <Label htmlFor="amount" className="text-xs uppercase tracking-widest">
                Amount (₹)
              </Label>
              <Input
                id="amount"
                data-testid="input-amount"
                type="number"
                min="0.01"
                step="0.01"
                value={amount}
                onChange={(e) => setAmount(e.target.value)}
                placeholder="0.00"
                className="rounded-none mt-2 h-11 font-mono"
                required
              />
            </div>
          </div>

          <div>
            <Label htmlFor="description" className="text-xs uppercase tracking-widest">
              Description (optional)
            </Label>
            <Textarea
              id="description"
              data-testid="input-description"
              value={description}
              onChange={(e) => setDescription(e.target.value)}
              className="rounded-none mt-2"
              placeholder="Add context for the supervisor…"
              rows={4}
            />
          </div>

          <div>
            <Label className="text-xs uppercase tracking-widest">
              Bill Upload (JPG / PNG / PDF · max {MAX_MB} MB)
            </Label>
            <label
              htmlFor="bill-upload"
              className="mt-2 block border border-dashed border-neutral-300 hover:border-black transition-colors duration-200 cursor-pointer p-6 text-center"
              data-testid="bill-upload-dropzone"
            >
              <input
                id="bill-upload"
                type="file"
                accept={ACCEPT}
                onChange={(e) => onFile(e.target.files?.[0] || null)}
                className="hidden"
                data-testid="input-bill"
              />
              {!file ? (
                <div className="flex flex-col items-center gap-2">
                  <UploadCloud className="w-6 h-6 text-neutral-500" />
                  <div className="text-sm font-medium">Click to upload a bill</div>
                  <div className="text-xs text-neutral-500">
                    or drag & drop supported by your browser
                  </div>
                </div>
              ) : (
                <div className="flex items-center justify-between text-left">
                  <div className="flex items-center gap-3 min-w-0">
                    <FileText className="w-5 h-5" />
                    <div className="min-w-0">
                      <div className="text-sm font-medium truncate">{file.name}</div>
                      <div className="text-xs text-neutral-500">
                        {(file.size / 1024).toFixed(1)} KB · {file.type}
                      </div>
                    </div>
                  </div>
                  <button
                    type="button"
                    className="p-2 hover:bg-neutral-100 transition-colors duration-200"
                    onClick={(e) => {
                      e.preventDefault();
                      setFile(null);
                    }}
                    data-testid="clear-bill-btn"
                  >
                    <X className="w-4 h-4" />
                  </button>
                </div>
              )}
            </label>
          </div>

          <div className="flex items-center gap-3">
            <Button
              type="submit"
              data-testid="submit-expenditure-btn"
              disabled={submitting}
              className="rounded-none h-11 bg-black text-white hover:bg-neutral-800 transition-colors duration-200 px-6"
            >
              {submitting ? "Submitting…" : "Submit for Approval"}
            </Button>
            <Button
              type="button"
              variant="outline"
              onClick={() => navigate("/dashboard")}
              className="rounded-none h-11 border-black hover:bg-neutral-100 transition-colors duration-200"
              data-testid="cancel-btn"
            >
              Cancel
            </Button>
          </div>
        </form>
      </div>
    </div>
  );
}
