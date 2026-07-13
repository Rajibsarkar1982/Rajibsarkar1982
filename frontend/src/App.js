import { BrowserRouter, Routes, Route, useLocation } from "react-router-dom";
import { AuthProvider } from "@/context/AuthContext";
import Login from "@/pages/Login";
import AuthCallback from "@/pages/AuthCallback";
import Dashboard from "@/pages/Dashboard";
import NewExpenditure from "@/pages/NewExpenditure";
import Approvals from "@/pages/Approvals";
import Payments from "@/pages/Payments";
import Reports from "@/pages/Reports";
import Search from "@/pages/Search";
import Team from "@/pages/Team";
import AppLayout from "@/components/app/AppLayout";
import ProtectedRoute from "@/components/app/ProtectedRoute";
import { Toaster } from "@/components/ui/sonner";
import "@/App.css";

function AppRouter() {
  const location = useLocation();
  // Detect OAuth callback synchronously during render.
  if (location.hash?.includes("session_id=")) {
    return <AuthCallback />;
  }
  return (
    <Routes>
      <Route path="/" element={<Login />} />
      <Route
        element={
          <ProtectedRoute>
            <AppLayout />
          </ProtectedRoute>
        }
      >
        <Route path="/dashboard" element={<Dashboard />} />
        <Route path="/new" element={<NewExpenditure />} />
        <Route
          path="/approvals"
          element={
            <ProtectedRoute adminOnly>
              <Approvals />
            </ProtectedRoute>
          }
        />
        <Route
          path="/payments"
          element={
            <ProtectedRoute adminOnly>
              <Payments />
            </ProtectedRoute>
          }
        />
        <Route path="/reports" element={<Reports />} />
        <Route path="/search" element={<Search />} />
        <Route
          path="/team"
          element={
            <ProtectedRoute adminOnly>
              <Team />
            </ProtectedRoute>
          }
        />
      </Route>
      <Route path="*" element={<Login />} />
    </Routes>
  );
}

export default function App() {
  return (
    <div className="App text-left">
      <BrowserRouter>
        <AuthProvider>
          <AppRouter />
          <Toaster position="top-right" />
        </AuthProvider>
      </BrowserRouter>
    </div>
  );
}
