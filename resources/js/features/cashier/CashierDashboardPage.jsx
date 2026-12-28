import React, { useEffect, useState } from "react";
import axios from "axios";
import { Link } from "react-router-dom";

function amount(value, currency) {
    if (value === null || value === undefined) return "—";
    return `${Number(value).toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}`;
}

export function CashierDashboardPage() {
    const [session, setSession] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    useEffect(() => {
        let isMounted = true;
        axios.get("/api/admin/cash/sessions/open-options")
            .then(({ data }) => { if (isMounted) setSession(data.active_session); })
            .catch((requestError) => { if (isMounted) setError(requestError.response?.data?.message || "Impossible de charger votre session."); })
            .finally(() => { if (isMounted) setLoading(false); });

        return () => { isMounted = false; };
    }, []);

    return <section className="space-y-6">
        <header><p className="text-sm font-semibold uppercase tracking-wide text-emerald-800">Espace caissier</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Tableau de bord</h1><p className="mt-2 text-sm text-slate-600">Retrouvez rapidement vos encaissements et opérations de caisse.</p></header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
        <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><h2 className="font-semibold text-slate-950">Ma session</h2>{loading ? <p className="mt-3 text-sm text-slate-500">Chargement…</p> : session ? <div className="mt-3 flex flex-wrap items-end justify-between gap-4"><div><p className="text-sm font-medium text-slate-800">{session.reference} · {session.cash_register?.name}</p><p className="mt-1 text-sm text-slate-500">{session.status_label} · Montant initial : {amount(session.opening_amount, session.currency)}</p></div>{session.status === "OPEN" && <Link to="/cashier/transactions" className="rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white">Enregistrer une transaction</Link>}</div> : <div className="mt-3"><p className="text-sm text-slate-600">Aucune session n’est ouverte.</p><Link to="/cashier/session-start" className="mt-3 inline-flex rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white">Démarrer ma session</Link></div>}</section>
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">{[
            { to: "/cashier/checkout", title: "Encaissement", text: "Enregistrer un règlement client." },
            { to: "/cashier/transactions", title: "Transactions", text: "Consulter les mouvements de caisse." },
            { to: "/cashier/orders", title: "Commandes", text: "Consulter et préparer les commandes clients." },
            { to: "/cashier/returns", title: "Retours", text: "Enregistrer ou suivre les retours clients." },
            { to: "/cashier/counts", title: "Comptages", text: "Consulter et effectuer un comptage de caisse." },
        ].map((item) => <Link key={item.to} to={item.to} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-300 hover:shadow"><h2 className="font-semibold text-slate-950">{item.title}</h2><p className="mt-2 text-sm leading-6 text-slate-600">{item.text}</p><span className="mt-4 inline-block text-sm font-semibold text-emerald-800">Ouvrir →</span></Link>)}</div>
    </section>;
}
