import { NavLink, useLocation, Outlet } from "react-router-dom";
import {
  LayoutDashboard,
  PlusSquare,
  Inbox,
  Wallet,
  BarChart3,
  Search,
  Users,
  LogOut,
} from "lucide-react";
import { useAuth } from "@/context/AuthContext";
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import { Button } from "@/components/ui/button";

const linkClass = ({ isActive }) =>
  `group flex items-center gap-3 px-4 py-2.5 border-l-2 transition-colors duration-200 ${
    isActive
      ? "border-black bg-neutral-100 text-neutral-900"
      : "border-transparent text-neutral-500 hover:text-neutral-900 hover:bg-neutral-50"
  }`;

function Sidebar() {
  const { user, logout } = useAuth();
  const isAdmin = user?.role === "admin";

  return (
    <aside
      className="hidden md:flex md:flex-col w-64 border-r border-border bg-white h-screen sticky top-0"
      data-testid="app-sidebar"
    >
      <div className="px-6 py-6 border-b border-border">
        <div className="text-[10px] tracking-[0.25em] uppercase text-neutral-400">
          Ledger OS
        </div>
        <div className="mt-1 font-black text-2xl tracking-tight text-neutral-900">
          Expenditure
        </div>
      </div>
      <nav className="flex-1 py-4">
        <NavLink to="/dashboard" className={linkClass} data-testid="nav-dashboard">
          <LayoutDashboard className="w-4 h-4" />
          <span className="text-sm">Dashboard</span>
        </NavLink>
        <NavLink to="/new" className={linkClass} data-testid="nav-new">
          <PlusSquare className="w-4 h-4" />
          <span className="text-sm">New Expenditure</span>
        </NavLink>
        {isAdmin && (
          <NavLink to="/approvals" className={linkClass} data-testid="nav-approvals">
            <Inbox className="w-4 h-4" />
            <span className="text-sm">Approvals</span>
          </NavLink>
        )}
        {isAdmin && (
          <NavLink to="/payments" className={linkClass} data-testid="nav-payments">
            <Wallet className="w-4 h-4" />
            <span className="text-sm">Payments</span>
          </NavLink>
        )}
        <NavLink to="/reports" className={linkClass} data-testid="nav-reports">
          <BarChart3 className="w-4 h-4" />
          <span className="text-sm">Reports</span>
        </NavLink>
        <NavLink to="/search" className={linkClass} data-testid="nav-search">
          <Search className="w-4 h-4" />
          <span className="text-sm">Bill Search &amp; Print</span>
        </NavLink>
        {isAdmin && (
          <NavLink to="/team" className={linkClass} data-testid="nav-team">
            <Users className="w-4 h-4" />
            <span className="text-sm">Team</span>
          </NavLink>
        )}
      </nav>
      <div className="border-t border-border p-4">
        <div className="flex items-center gap-3">
          <Avatar className="h-9 w-9 rounded-none">
            <AvatarImage src={user?.picture} alt={user?.name} />
            <AvatarFallback className="rounded-none bg-black text-white text-xs">
              {user?.name?.[0]?.toUpperCase() || "?"}
            </AvatarFallback>
          </Avatar>
          <div className="min-w-0 flex-1">
            <div className="text-sm font-medium truncate">{user?.name}</div>
            <div className="text-[10px] uppercase tracking-widest text-neutral-500">
              {user?.role}
            </div>
          </div>
          <Button
            variant="ghost"
            size="icon"
            className="rounded-none hover:bg-neutral-100"
            onClick={logout}
            data-testid="logout-btn"
            title="Log out"
          >
            <LogOut className="w-4 h-4" />
          </Button>
        </div>
      </div>
    </aside>
  );
}

function TopBar() {
  const { user, logout } = useAuth();
  const location = useLocation();
  const title = ({
    "/dashboard": "Dashboard",
    "/new": "New Expenditure",
    "/approvals": "Approvals Queue",
    "/payments": "Payments",
    "/reports": "Reports",
    "/search": "Bill Search & Print",
    "/team": "Team",
  })[location.pathname] || "Expenditure";
  return (
    <header
      className="border-b border-border bg-white sticky top-0 z-20 print:hidden"
      data-testid="app-topbar"
    >
      <div className="flex items-center justify-between px-6 md:px-10 h-16">
        <div>
          <div className="text-[10px] tracking-[0.25em] uppercase text-neutral-400">
            {user?.role === "admin" ? "Supervisor" : "Operator"}
          </div>
          <div className="text-lg font-bold tracking-tight text-neutral-900">
            {title}
          </div>
        </div>
        <div className="md:hidden flex items-center gap-2">
          <span className="text-xs text-neutral-500">{user?.email}</span>
          <Button
            variant="ghost"
            size="icon"
            onClick={logout}
            className="rounded-none"
            data-testid="logout-btn-mobile"
          >
            <LogOut className="w-4 h-4" />
          </Button>
        </div>
      </div>
    </header>
  );
}

function MobileNav() {
  const { user } = useAuth();
  const isAdmin = user?.role === "admin";
  const items = [
    { to: "/dashboard", label: "Home", icon: LayoutDashboard },
    { to: "/new", label: "New", icon: PlusSquare },
    isAdmin && { to: "/approvals", label: "Approve", icon: Inbox },
    isAdmin && { to: "/payments", label: "Pay", icon: Wallet },
    { to: "/reports", label: "Reports", icon: BarChart3 },
    { to: "/search", label: "Search", icon: Search },
  ].filter(Boolean);
  return (
    <nav
      className="md:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-border z-30 print:hidden"
      data-testid="app-mobilenav"
    >
      <div className="grid grid-cols-6 text-[10px]">
        {items.map(({ to, label, icon: Icon }) => (
          <NavLink
            key={to}
            to={to}
            className={({ isActive }) =>
              `flex flex-col items-center py-2 gap-1 transition-colors duration-200 ${
                isActive ? "text-black" : "text-neutral-500"
              }`
            }
          >
            <Icon className="w-4 h-4" />
            <span className="uppercase tracking-widest">{label}</span>
          </NavLink>
        ))}
      </div>
    </nav>
  );
}

export default function AppLayout() {
  return (
    <div className="min-h-screen flex bg-white">
      <Sidebar />
      <div className="flex-1 flex flex-col min-w-0">
        <TopBar />
        <main className="flex-1 p-4 md:p-10 pb-24 md:pb-10 bg-[#FAFAFA]" data-testid="app-main">
          <Outlet />
        </main>
        <MobileNav />
      </div>
    </div>
  );
}
