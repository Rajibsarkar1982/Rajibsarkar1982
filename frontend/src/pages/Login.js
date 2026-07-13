import { Button } from "@/components/ui/button";
import { ArrowRight, ShieldCheck, FileCheck2, Wallet } from "lucide-react";
import { useAuth } from "@/context/AuthContext";
import { useNavigate } from "react-router-dom";

// REMINDER: DO NOT HARDCODE THE URL, OR ADD ANY FALLBACKS OR REDIRECT URLS, THIS BREAKS THE AUTH
const startGoogleAuth = () => {
  const redirectUrl = window.location.origin + "/dashboard";
  window.location.href =
    `https://auth.emergentagent.com/?redirect=${encodeURIComponent(redirectUrl)}`;
};

export default function Login() {
  const { user, loading } = useAuth();
  const navigate = useNavigate();

  if (!loading && user) {
    navigate("/dashboard", { replace: true });
  }

  return (
    <div className="min-h-screen grid md:grid-cols-5 bg-white" data-testid="login-page">
      {/* Left: Marketing side */}
      <div className="md:col-span-3 relative border-b md:border-b-0 md:border-r border-border p-8 md:p-16 flex flex-col justify-between overflow-hidden">
        <div>
          <div className="text-[10px] tracking-[0.3em] uppercase text-neutral-500">
            Ledger OS · Est. 2026
          </div>
          <div className="mt-2 font-black text-3xl md:text-5xl tracking-tight text-neutral-900">
            Daily Expenditure<br />Management System
          </div>
          <p className="mt-6 max-w-md text-neutral-600 leading-relaxed">
            An audit-ready ledger where operators file expenditures under any head, supervisors
            approve with bill preview, and payments are tracked to the last rupee.
          </p>
        </div>

        <div className="mt-16 grid grid-cols-1 md:grid-cols-3 gap-6 text-sm">
          <div className="border-l-2 border-black pl-4">
            <FileCheck2 className="w-4 h-4 mb-3" />
            <div className="font-bold">File</div>
            <div className="text-neutral-500">
              Operators upload bills — JPG, PNG or PDF — under a named head.
            </div>
          </div>
          <div className="border-l-2 border-black pl-4">
            <ShieldCheck className="w-4 h-4 mb-3" />
            <div className="font-bold">Approve</div>
            <div className="text-neutral-500">
              Supervisors review the bill and approve or reject with a reason.
            </div>
          </div>
          <div className="border-l-2 border-black pl-4">
            <Wallet className="w-4 h-4 mb-3" />
            <div className="font-bold">Pay</div>
            <div className="text-neutral-500">
              Track paid vs. pending. Print bank-statement-style reports.
            </div>
          </div>
        </div>

        <div
          className="pointer-events-none absolute -bottom-16 -right-16 w-96 h-96 rounded-full border border-neutral-200"
          aria-hidden
        />
        <div
          className="pointer-events-none absolute -top-8 right-32 w-32 h-32 border border-neutral-200"
          aria-hidden
        />
      </div>

      {/* Right: Sign-in */}
      <div className="md:col-span-2 p-8 md:p-16 flex flex-col justify-center">
        <div className="max-w-sm w-full mx-auto">
          <div className="text-[10px] tracking-[0.3em] uppercase text-neutral-500">
            Sign In
          </div>
          <div className="mt-2 font-bold text-2xl tracking-tight text-neutral-900">
            Continue with your Google account
          </div>
          <p className="mt-3 text-sm text-neutral-600">
            The first person to sign in becomes the Admin. Everyone else joins as an Operator.
          </p>

          <Button
            onClick={startGoogleAuth}
            data-testid="google-login-btn"
            className="mt-8 w-full rounded-none h-12 bg-black text-white hover:bg-neutral-800 transition-colors duration-200 justify-between px-4"
          >
            <span className="flex items-center gap-3">
              <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden>
                <path
                  fill="#EA4335"
                  d="M12 10.2v3.9h5.5c-.24 1.3-1.6 3.8-5.5 3.8-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.9 3.3 14.7 2.3 12 2.3 6.9 2.3 2.8 6.4 2.8 11.5S6.9 20.7 12 20.7c6.9 0 9.2-4.8 9.2-7.3 0-.5-.05-.9-.13-1.2H12z"
                />
              </svg>
              Sign in with Google
            </span>
            <ArrowRight className="w-4 h-4" />
          </Button>

          <div className="mt-8 text-[11px] uppercase tracking-widest text-neutral-400">
            Secured by Emergent Auth · Session lasts 7 days
          </div>
        </div>
      </div>
    </div>
  );
}
