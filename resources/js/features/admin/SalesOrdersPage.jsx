import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";
import { useLocation, useNavigate } from "react-router-dom";

const statuses = [
    ["", "Tous les statuts"],
    ["DRAFT", "Brouillon"],
    ["VALIDATED", "Validée"],
    ["CANCELLED", "Annulée"],
];

export function SalesOrdersPage() {
    const navigate = useNavigate();
    const location = useLocation();
    const basePath = location.pathname.startsWith("/cashier/") ? "/cashier/orders" : "/admin/sales/orders";
    const [orders, setOrders] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [status, setStatus] = useState("");
    const [page, setPage] = useState(1);
    const [perPage, setPerPage] = useState(25);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const [feedback, setFeedback] = useState(location.state?.feedback ?? "");
    const [details, setDetails] = useState(null);
    const [action, setAction] = useState(null);
    const [actionError, setActionError] = useState("");
    const [reason, setReason] = useState("");
    const [acting, setActing] = useState(false);

    const loadOrders = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/sales-orders", {
                params: { search: search.trim() || undefined, status: status || undefined, page, per_page: perPage },
            });
            setOrders(data.data ?? []);
            setMeta(data.meta ?? { current_page: 1, last_page: 1, total: 0 });
            setAbilities(data.abilities ?? {});
        } catch {
            setError("Impossible de charger les commandes clients.");
        } finally {
            setLoading(false);
        }
    }, [search, status, page, perPage]);

    useEffect(() => {
        const timeout = window.setTimeout(loadOrders, 180);
        return () => window.clearTimeout(timeout);
    }, [loadOrders]);

    async function openDetails(order) {
        setError("");
        try {
            const { data } = await axios.get("/api/admin/sales-orders/details", { params: { encrypted_id: order.encrypted_id } });
            setDetails(data.sales_order);
        } catch {
            setError("Impossible de charger les détails de la commande.");
        }
    }

    async function performAction() {
        setActing(true);
        setActionError("");
        try {
            const endpoint = action.type === "validate" ? "validate" : "cancel";
            const { data } = await axios.post(`/api/admin/sales-orders/${endpoint}`, {
                encrypted_id: action.order.encrypted_id,
                ...(action.type === "cancel" ? { cancellation_reason: reason || null } : {}),
            });
            setAction(null);
            setFeedback(data.message);
            setReason("");
            await loadOrders();
            if (details?.encrypted_id === action.order.encrypted_id) {
                setDetails(data.sales_order);
            }
        } catch (requestError) {
            setActionError(requestError.response?.data?.message ?? "L’action n’a pas pu être effectuée.");
        } finally {
            setActing(false);
        }
    }

    const formatMoney = (value, currency) => {
        try {
            return new Intl.NumberFormat("fr-FR", { style: "currency", currency, maximumFractionDigits: 2 }).format(Number(value ?? 0));
        } catch {
            return `${value} ${currency}`;
        }
    };

    return <div className="space-y-6">
        <header className="flex flex-wrap items-end justify-between gap-4"><div><p className="text-sm font-semibold text-emerald-800">Gestion commerciale</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Commandes clients</h1><p className="mt-1 text-sm text-slate-500">Créez les commandes clients et suivez leur validation.</p></div>{abilities.create && <button type="button" onClick={() => navigate(`${basePath}/new`)} className="h-11 rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white hover:bg-emerald-900">Nouvelle commande</button>}</header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}{feedback && <p role="status" className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{feedback}</p>}
        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><div className="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-[minmax(15rem,1fr)_14rem_9rem] sm:items-center"><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Référence, client…" aria-label="Rechercher une commande" className="h-10 rounded-xl border border-slate-300 px-3 text-sm" /><select value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} aria-label="Filtrer par statut" className="h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm">{statuses.map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select><select value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }} aria-label="Nombre de commandes par page" className="h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm">{[10, 20, 50, 100].map((size) => <option key={size} value={size}>{size} par page</option>)}</select></div>
            <div className="overflow-x-auto"><table className="min-w-[950px] w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Commande</th><th className="px-5 py-3">Client</th><th className="px-5 py-3">Dépôt</th><th className="px-5 py-3">Date</th><th className="px-5 py-3">Montant</th><th className="px-5 py-3">Statut</th><th className="px-5 py-3 text-right">Actions</th></tr></thead><tbody className="divide-y divide-slate-100">{loading && orders.length === 0 ? <tr><td colSpan="7" className="px-5 py-12 text-center text-slate-500">Chargement des commandes…</td></tr> : orders.length === 0 ? <tr><td colSpan="7" className="px-5 py-12 text-center text-slate-500">Aucune commande client trouvée.</td></tr> : orders.map((order) => <tr key={order.encrypted_id}><td className="px-5 py-4"><p className="font-semibold text-slate-900">{order.reference}</p><p className="mt-1 text-xs text-slate-500">{order.items_count} ligne(s){order.external_reference ? ` · ${order.external_reference}` : ""}</p></td><td className="px-5 py-4"><p className="font-medium text-slate-800">{order.customer?.name ?? "—"}</p><p className="mt-1 text-xs text-slate-500">{order.customer?.code}</p></td><td className="px-5 py-4 text-slate-700">{order.warehouse?.name ?? "—"}</td><td className="px-5 py-4 text-slate-600">{order.order_date}</td><td className="px-5 py-4 font-medium text-slate-800">{formatMoney(order.total_amount, order.currency)}</td><td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${order.status === "VALIDATED" ? "bg-emerald-50 text-emerald-800" : order.status === "CANCELLED" ? "bg-rose-50 text-rose-700" : "bg-amber-50 text-amber-800"}`}>{order.status_label}</span></td><td className="px-5 py-4"><div className="flex justify-end gap-2"><button type="button" onClick={() => openDetails(order)} className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">Détails</button>{order.status === "DRAFT" && abilities.update && <button type="button" onClick={() => navigate(`${basePath}/edit?encrypted_id=${encodeURIComponent(order.encrypted_id)}`)} className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-blue-700">Modifier</button>}{order.status === "DRAFT" && abilities.validate && <button type="button" onClick={() => { setActionError(""); setAction({ type: "validate", order }); }} className="rounded-lg bg-emerald-800 px-3 py-2 text-xs font-semibold text-white">Valider</button>}{order.status !== "CANCELLED" && abilities.cancel && <button type="button" onClick={() => { setActionError(""); setReason(""); setAction({ type: "cancel", order }); }} className="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700">Annuler</button>}</div></td></tr>)}</tbody></table></div>
            <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600"><span>{meta.total} commande(s) · page {meta.current_page} sur {meta.last_page}</span><div className="flex gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div></div>
        </section>
        {details && <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4"><section role="dialog" aria-modal="true" aria-labelledby="sales-order-details-title" className="my-auto max-h-[90vh] w-full max-w-5xl space-y-5 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl"><header className="flex items-start justify-between gap-4 border-b border-slate-100 pb-4"><div><p className="text-sm font-medium text-emerald-800">{details.status_label}</p><h2 id="sales-order-details-title" className="mt-1 text-xl font-semibold text-slate-950">{details.reference}</h2><p className="mt-1 text-sm text-slate-500">{details.customer?.name} · {details.warehouse?.name} · {details.order_date}</p></div><button type="button" onClick={() => setDetails(null)} className="rounded-lg border border-slate-300 px-3 py-2 text-sm">Fermer</button></header><div className="grid gap-4 sm:grid-cols-3"><DetailField label="Référence externe" value={details.external_reference} /><DetailField label="Livraison prévue" value={details.expected_delivery_date} /><DetailField label="Créée par" value={details.created_by} /><DetailField label="Validée par" value={details.validated_by} /><DetailField label="Date de validation" value={details.validated_at ? new Date(details.validated_at).toLocaleString("fr-FR") : null} /><DetailField label="Motif d’annulation" value={details.cancellation_reason} /></div><div className="overflow-x-auto rounded-xl border border-slate-200"><table className="min-w-[850px] w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr><th className="px-4 py-3">Article</th><th className="px-4 py-3">Qté</th><th className="px-4 py-3">Prix unitaire</th><th className="px-4 py-3">Remise</th><th className="px-4 py-3">Taxe</th><th className="px-4 py-3">Total</th></tr></thead><tbody className="divide-y divide-slate-100">{details.items.map((item) => <tr key={item.encrypted_id}><td className="px-4 py-3"><p className="font-medium text-slate-900">{item.product_name || item.description}</p><p className="mt-1 text-xs text-slate-500">{[item.item_reference, item.document_unit, item.line_type].filter(Boolean).join(" · ")}</p></td><td className="px-4 py-3">{item.document_quantity}</td><td className="px-4 py-3">{formatMoney(item.document_unit_price, details.currency)}</td><td className="px-4 py-3">{formatMoney(item.discount_amount, details.currency)}</td><td className="px-4 py-3">{formatMoney(item.tax_amount, details.currency)}</td><td className="px-4 py-3 font-semibold">{formatMoney(item.total_amount, details.currency)}</td></tr>)}</tbody></table></div><div className="grid gap-2 text-right text-sm sm:ml-auto sm:w-72"><p>Sous-total : {formatMoney(details.subtotal, details.currency)}</p><p>Remises : {formatMoney(details.discount_amount, details.currency)}</p><p>Taxes : {formatMoney(details.tax_amount, details.currency)}</p><p>Livraison : {formatMoney(details.shipping_amount, details.currency)}</p><p className="border-t border-slate-200 pt-2 text-base font-bold">Total : {formatMoney(details.total_amount, details.currency)}</p></div>{details.notes && <DetailField label="Notes" value={details.notes} />}</section></div>}
        {action && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4"><section role="alertdialog" aria-modal="true" className="w-full max-w-md space-y-4 rounded-2xl bg-white p-6"><h2 className="text-lg font-semibold text-slate-950">{action.type === "validate" ? "Valider cette commande ?" : "Annuler cette commande ?"}</h2><p className="text-sm text-slate-600">{action.order.reference} · {action.order.customer?.name}</p>{action.type === "cancel" && <label className="block space-y-1 text-sm font-medium">Motif d’annulation<textarea value={reason} onChange={(event) => setReason(event.target.value)} maxLength={5000} className="w-full rounded-lg border border-slate-300 p-3" /></label>}{actionError && <p role="alert" className="text-sm text-rose-700">{actionError}</p>}<div className="flex justify-end gap-3"><button type="button" disabled={acting} onClick={() => setAction(null)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Retour</button><button type="button" disabled={acting} onClick={performAction} className={`rounded-lg px-4 py-2 text-sm font-semibold text-white ${action.type === "validate" ? "bg-emerald-800" : "bg-rose-700"}`}>{acting ? "Traitement…" : action.type === "validate" ? "Valider" : "Annuler la commande"}</button></div></section></div>}
    </div>;
}

function DetailField({ label, value }) {
    return <div><p className="text-xs font-medium uppercase tracking-wide text-slate-500">{label}</p><p className="mt-1 text-sm text-slate-900">{value || "—"}</p></div>;
}
