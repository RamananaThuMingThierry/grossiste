import React, { useEffect, useState } from "react";
import axios from "axios";
import { NavLink, Outlet, useLocation, useNavigate } from "react-router-dom";

const navigation = [
    { to: "/cashier/dashboard", label: "Tableau de bord" },
    { to: "/cashier/checkout", label: "Encaissement" },
    { to: "/cashier/transactions", label: "Transactions" },
    { to: "/cashier/orders", label: "Commandes" },
    { to: "/cashier/returns", label: "Retours" },
    { to: "/cashier/counts", label: "Comptages" },
];

function LogoutModal({ open, saving, error, onCancel, onConfirm }) {
    if (!open) return null;

    return <div className="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget && !saving) onCancel(); }}><section role="alertdialog" aria-modal="true" aria-labelledby="cashier-layout-logout-title" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"><h2 id="cashier-layout-logout-title" className="text-lg font-semibold text-slate-950">Confirmer la dÃ©connexion</h2><p className="mt-2 text-sm text-slate-600">Voulez-vous vraiment vous dÃ©connecter ?</p>{error && <p role="alert" className="mt-4 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">{error}</p>}<div className="mt-6 flex justify-end gap-3"><button type="button" disabled={saving} onClick={onCancel} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-700 disabled:opacity-50">Annuler</button><button type="button" disabled={saving} onClick={onConfirm} className="h-10 rounded-lg bg-rose-700 px-4 text-sm font-semibold text-white disabled:opacity-50">{saving ? "DÃ©connexionâ€¦" : "Me dÃ©connecter"}</button></div></section></div>;
}

export function CashierLayout() {
    const navigate = useNavigate();
    const location = useLocation();
    const [user, setUser] = useState(null);
    const [loading, setLoading] = useState(true);
    const [logoutOpen, setLogoutOpen] = useState(false);
    const [logoutSaving, setLogoutSaving] = useState(false);
    const [logoutError, setLogoutError] = useState("");

    useEffect(() => {
        let isMounted = true;
        axios.get("/api/account/profile")
            .then(({ data }) => { if (isMounted) setUser(data.user); })
            .catch((error) => {
                if ([401, 419].includes(error.response?.status)) navigate("/login", { replace: true });
                else if (isMounted) setLogoutError("Impossible de charger votre compte.");
            })
            .finally(() => { if (isMounted) setLoading(false); });

        return () => { isMounted = false; };
    }, [navigate]);

    async function logout() {
        setLogoutSaving(true);
        setLogoutError("");
        try {
            await axios.post("/api/logout");
            navigate("/login", { replace: true });
        } catch (error) {
            if ([401, 419].includes(error.response?.status)) navigate("/login", { replace: true });
            else setLogoutError(error.response?.data?.message || "La dÃ©connexion a Ã©chouÃ©. RÃ©essayez.");
        } finally {
            setLogoutSaving(false);
        }
    }

    if (loading) return <main className="flex min-h-screen items-center justify-center bg-slate-50 text-sm text-slate-600">Chargement de votre espace caissierâ€¦</main>;

    return <div className="min-h-screen bg-slate-50 text-slate-900">
        <aside className="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-slate-200 bg-white md:flex"><div className="border-b border-slate-100 px-6 py-5"><p className="text-lg font-bold tracking-tight text-emerald-900">AntaStock</p><p className="mt-1 text-xs font-medium uppercase tracking-wider text-slate-500">Espace caissier</p></div><nav aria-label="Navigation caissier" className="flex-1 space-y-1 p-3">{navigation.map((item) => <NavLink key={item.to} to={item.to} className={({ isActive }) => `block rounded-xl px-4 py-3 text-sm transition ${isActive || (item.to !== "/cashier/dashboard" && location.pathname.startsWith(`${item.to}/`)) ? "bg-emerald-50 font-semibold text-emerald-900" : "text-slate-600 hover:bg-slate-50 hover:text-slate-950"}`}>{item.label}</NavLink>)}</nav><div className="border-t border-slate-100 p-4"><p className="truncate text-sm font-semibold text-slate-900">{user?.name}</p><p className="mt-1 text-xs text-slate-500">{user?.matricule}</p></div></aside>
        <div className="md:pl-64"><header className="sticky top-0 z-30 border-b border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:px-6"><div className="flex items-center justify-between gap-4"><div className="md:hidden"><p className="font-bold text-emerald-900">AntaStock</p><p className="text-xs text-slate-500">Espace caissier</p></div><div className="hidden items-center gap-3 md:flex">{user?.avatar_url ? <img src={user.avatar_url} alt={`Photo de ${user.name}`} className="h-9 w-9 rounded-full object-cover" /> : <div aria-hidden="true" className="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-100 text-sm font-semibold text-emerald-900">{user?.name?.trim().charAt(0).toUpperCase() ?? "C"}</div>}<div><p className="text-sm font-semibold text-slate-900">{user?.name}</p><p className="text-xs text-slate-500">{user?.warehouses?.map((warehouse) => warehouse.name).join(", ") || "Caissier"}</p></div></div><button type="button" onClick={() => { setLogoutError(""); setLogoutOpen(true); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Se dÃ©connecter</button></div><nav aria-label="Navigation caissier mobile" className="mt-3 flex gap-2 overflow-x-auto pb-1 md:hidden">{navigation.map((item) => <NavLink key={item.to} to={item.to} className={({ isActive }) => `shrink-0 rounded-lg px-3 py-2 text-xs font-medium ${isActive ? "bg-emerald-100 text-emerald-900" : "bg-slate-100 text-slate-600"}`}>{item.label}</NavLink>)}</nav></header><main className="w-full p-4 sm:p-6 lg:p-8"><Outlet /></main></div>
        <LogoutModal open={logoutOpen} saving={logoutSaving} error={logoutError} onCancel={() => setLogoutOpen(false)} onConfirm={logout} />
    </div>;
}
