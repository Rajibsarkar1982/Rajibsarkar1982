import { useEffect, useState } from "react";
import api from "@/lib/api";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import { Badge } from "@/components/ui/badge";
import { toast } from "sonner";
import { useAuth } from "@/context/AuthContext";

export default function Team() {
  const { user } = useAuth();
  const [users, setUsers] = useState([]);

  const load = async () => {
    const r = await api.get("/users");
    setUsers(r.data);
  };
  useEffect(() => {
    load();
  }, []);

  const changeRole = async (u, role) => {
    try {
      await api.patch(`/users/${u.user_id}/role`, { role });
      toast.success(`${u.name} is now ${role}.`);
      load();
    } catch (e) {
      toast.error(e?.response?.data?.detail || "Failed");
    }
  };

  return (
    <div className="bg-white border border-border" data-testid="team-page">
      <div className="px-6 py-4 border-b border-border">
        <div className="text-[10px] uppercase tracking-[0.25em] text-neutral-500">
          Access Control
        </div>
        <div className="mt-1 font-bold text-lg tracking-tight">Team &amp; Roles</div>
      </div>
      <table className="w-full text-sm">
        <thead className="text-xs uppercase tracking-widest text-neutral-500 border-b border-border">
          <tr>
            <th className="text-left px-6 py-3">User</th>
            <th className="text-left px-6 py-3">Email</th>
            <th className="text-left px-6 py-3">Role</th>
            <th className="text-right px-6 py-3">Change Role</th>
          </tr>
        </thead>
        <tbody>
          {users.map((u) => (
            <tr key={u.user_id} className="border-b border-border">
              <td className="px-6 py-3">
                <div className="flex items-center gap-3">
                  <Avatar className="rounded-none w-8 h-8">
                    <AvatarImage src={u.picture} alt={u.name} />
                    <AvatarFallback className="rounded-none bg-black text-white text-xs">
                      {u.name?.[0]?.toUpperCase() || "?"}
                    </AvatarFallback>
                  </Avatar>
                  <div>
                    <div className="font-medium">
                      {u.name}
                      {u.user_id === user?.user_id && (
                        <span className="ml-2 text-[10px] uppercase tracking-widest text-neutral-500">
                          You
                        </span>
                      )}
                    </div>
                  </div>
                </div>
              </td>
              <td className="px-6 py-3 text-neutral-600">{u.email}</td>
              <td className="px-6 py-3">
                <Badge
                  className={`rounded-none ${
                    u.role === "admin"
                      ? "bg-black text-white hover:bg-black"
                      : "border border-black bg-white text-black hover:bg-white"
                  }`}
                >
                  {u.role}
                </Badge>
              </td>
              <td className="px-6 py-3 text-right">
                <Select
                  value={u.role}
                  onValueChange={(v) => changeRole(u, v)}
                >
                  <SelectTrigger
                    className="rounded-none w-40 ml-auto h-9"
                    data-testid={`role-select-${u.user_id}`}
                  >
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent className="rounded-none">
                    <SelectItem value="admin">Admin</SelectItem>
                    <SelectItem value="operator">Operator</SelectItem>
                  </SelectContent>
                </Select>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
