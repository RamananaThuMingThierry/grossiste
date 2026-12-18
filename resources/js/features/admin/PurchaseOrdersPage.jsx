import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";
import { useNavigate } from "react-router-dom";

const statusOptions = [
    { value: "", label: "Tous les statuts" },
    { value: "DRAFT", label: "Brouillon" },
    { value: "VALIDATED", label: "Validé" },
    { value: "CANCELLED", label: "Annulé" },
];


export function PurchaseOrdersPage() {
    const navigate = useNavigate();
    const [orders, setOrders] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [search, setSearch] = useState("");
    const [status, setStatus] = useState("");
    const [page, setPage] = useState(1);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [isLoading, setIsLoading] = useState(true);
    const [errorMessage, setErrorMessage] = useState("");
    const [successMessage, setSuccessMessage] = useState("");
    const [actionError, setActionError] = useState("");
    const [detailsOrder, setDetailsOrder] = useState(null);
    const [actionTarget, setActionTarget] = useState(null);
    const [isActing, setIsActing] = useState(false);

    const loadOrders = useCallback(async () => {
        setIsLoading(true);
        setErrorMessage("");
        try {
            const { data } = await axios.get("/api/admin/purchase-orders", { params: { search: search.trim() || undefined, status: status || undefined, page, per_page: 20 } });
            setOrders(data.data);
            setMeta(data.meta);
            setAbilities(data.abilities);
        } catch {
            setErrorMessage("Impossible de charger les bons de commande.");
        } finally {
            setIsLoading(false);
        }
    }, [search, status, page]);

    useEffect(() => { loadOrders(); }, [loadOrders]);

    function openEditForm(order) { navigate(`/admin/purchases/orders/edit?encrypted_id=${encodeURIComponent(order.encrypted_id)}`); }

    async function openDetails(order) {
        setErrorMessage("");
        try {
            const { data } = await axios.get("/api/admin/purchase-orders/details", { params: { encrypted_id: order.encrypted_id } });
            setDetailsOrder(data.purchase_order);
        } catch {
            setErrorMessage("Impossible de charger les détails du bon de commande.");
        }
    }

    function openAction(order, action) {
        setActionError("");
        setActionTarget({ order, action });
    }

    async function performAction() {
        setIsActing(true);
        setErrorMessage("");
        setActionError("");
        try {
            const endpoint = actionTarget.action === "validate" ? "validate" : "cancel";
            const { data } = await axios.post(`/api/admin/purchase-orders/${endpoint}`, { encrypted_id: actionTarget.order.encrypted_id });
            setActionTarget(null);
            setSuccessMessage(data.message);
            await loadOrders();
        } catch (error) {
            setActionError(error.response?.data?.message || "L’action n’a pas pu être effectuée.");
        } finally {
            setIsActing(false);
        }
    }

    return (
        <div className="space-y-6">
            <header className="flex flex-wrap items-end justify-between gap-4">
                <div><p className="text-sm font-semibold text-emerald-800">Achats & fournisseurs</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Approvisionnements</h1><p className="mt-1 text-sm text-slate-500">Préparez, suivez et validez les bons de commande fournisseurs.</p></div>
                {abilities.create && <button type="button" onClick={() => navigate("/admin/purchases/orders/new")} disabled={isLoading} className="h-11 rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white hover:bg-emerald-900 disabled:cursor-not-allowed disabled:opacity-50">Nouveau bon de commande</button>}
            </header>

            {errorMessage && <p className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{errorMessage}</p>}
            {successMessage && <p className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{successMessage}</p>}

            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="flex flex-wrap gap-3 border-b border-slate-200 p-4 sm:p-5">
                    <input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Rechercher une référence ou un fournisseur" className="h-10 min-w-64 flex-1 rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />
                    <select value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} className="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-700">{statusOptions.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}</select>
                </div>
                <div className="overflow-x-auto"><table className="min-w-[900px] w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3 font-semibold">Référence</th><th className="px-5 py-3 font-semibold">Fournisseur</th><th className="px-5 py-3 font-semibold">Entrepôt</th><th className="px-5 py-3 font-semibold">Date</th><th className="px-5 py-3 font-semibold">Lignes</th><th className="px-5 py-3 font-semibold">Montant</th><th className="px-5 py-3 font-semibold">Statut</th><th className="px-5 py-3 text-right font-semibold">Actions</th></tr></thead><tbody className="divide-y divide-slate-100">
                    {orders.map((order) => <tr key={order.encrypted_id} className="hover:bg-slate-50/70"><td className="px-5 py-4 font-semibold text-slate-900">{order.reference}{order.external_reference && <span className="mt-1 block text-xs font-normal text-slate-500">Réf. externe : {order.external_reference}</span>}</td><td className="px-5 py-4 text-slate-700">{order.supplier?.name ?? "—"}</td><td className="px-5 py-4 text-slate-700">{order.warehouse?.name ?? "—"}</td><td className="px-5 py-4 text-slate-600">{formatDate(order.order_date)}</td><td className="px-5 py-4 text-slate-600">{order.items_count}</td><td className="px-5 py-4 font-medium text-slate-800">{formatMoney(order.document_total, order.currency)}</td><td className="px-5 py-4"><StatusBadge status={order.status} label={order.status_label} /></td><td className="px-5 py-4"><div className="flex justify-end gap-2"><button type="button" onClick={() => openDetails(order)} className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-white">Détails</button>{order.status === "DRAFT" && abilities.update && <button type="button" onClick={() => openEditForm(order)} className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-white">Modifier</button>}{order.status === "DRAFT" && abilities.validate && <button type="button" onClick={() => openAction(order, "validate")} className="rounded-lg bg-emerald-800 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-900">Valider</button>}{order.status !== "CANCELLED" && abilities.cancel && <button type="button" onClick={() => openAction(order, "cancel")} className="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">Annuler</button>}</div></td></tr>)}
                    {orders.length === 0 && <tr><td colSpan="8" className="px-5 py-12 text-center text-sm text-slate-500">{isLoading ? "Chargement…" : "Aucun bon de commande trouvé."}</td></tr>}
                </tbody></table></div>
                <footer className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-4 text-sm text-slate-500"><span>{meta.total} bon(s) de commande</span><div className="flex items-center gap-2"><button type="button" disabled={page <= 1 || isLoading} onClick={() => setPage((value) => value - 1)} className="rounded-lg border border-slate-300 px-3 py-2 disabled:opacity-40">Précédent</button><span>Page {meta.current_page} / {meta.last_page}</span><button type="button" disabled={page >= meta.last_page || isLoading} onClick={() => setPage((value) => value + 1)} className="rounded-lg border border-slate-300 px-3 py-2 disabled:opacity-40">Suivant</button></div></footer>
            </section>

            {detailsOrder && <OrderDetailsModal order={detailsOrder} onClose={() => setDetailsOrder(null)} />}
            {actionTarget && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4"><section role="alertdialog" aria-modal="true" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 className="text-lg font-semibold text-slate-950">{actionTarget.action === "validate" ? "Valider ce bon de commande ?" : "Annuler ce bon de commande ?"}</h2><p className="mt-2 text-sm text-slate-600">{actionTarget.order.reference}{actionTarget.action === "cancel" ? " sera annulé. Un bon associé à une réception ou à une facture ne peut pas être annulé." : " passera au statut validé et ne pourra plus être modifié."}</p>{actionError && <p role="alert" className="mt-4 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{actionError}</p>}<div className="mt-6 flex justify-end gap-3"><button type="button" disabled={isActing} onClick={() => setActionTarget(null)} className="h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700">Retour</button><button type="button" disabled={isActing} onClick={performAction} className={`h-10 rounded-xl px-4 text-sm font-semibold text-white disabled:opacity-60 ${actionTarget.action === "cancel" ? "bg-rose-700" : "bg-emerald-800"}`}>{isActing ? "Traitement…" : actionTarget.action === "validate" ? "Valider" : "Annuler le bon"}</button></div></section></div>}
        </div>
    );
}

function OrderDetailsModal({ order, onClose }) {
    return <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4"><section role="dialog" aria-modal="true" aria-labelledby="purchase-order-details-title" className="my-auto max-h-[90vh] w-full max-w-4xl space-y-5 overflow-y-auto rounded-2xl bg-white p-5 shadow-2xl sm:p-7"><div className="flex items-start justify-between gap-4 border-b border-slate-100 pb-4"><div><p className="text-sm font-medium text-emerald-800">{order.status_label}</p><h2 id="purchase-order-details-title" className="mt-1 text-xl font-semibold text-slate-950">{order.reference}</h2><p className="mt-1 text-sm text-slate-500">{order.supplier?.name} · {order.warehouse?.name} · {formatDate(order.order_date)}</p></div><button type="button" onClick={onClose} className="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100">Fermer</button></div><dl className="grid gap-4 sm:grid-cols-3"><OrderDetailField label="Référence fournisseur" value={order.external_reference} /><OrderDetailField label="Créé par" value={order.created_by} /><OrderDetailField label="Validé par" value={order.validated_by} /><OrderDetailField label="Date de validation" value={order.validated_at ? new Date(order.validated_at).toLocaleString("fr-FR") : null} /><OrderDetailField label="Montant estimé" value={formatMoney(order.document_total, order.currency)} /><OrderDetailField label="Réceptions liées" value={order.goods_receipts_count} /></dl><div className="overflow-x-auto rounded-xl border border-slate-200"><table className="min-w-[650px] w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr><th className="px-4 py-3">Article</th><th className="px-4 py-3">Quantité</th><th className="px-4 py-3">Coût unitaire</th><th className="px-4 py-3">Montant</th></tr></thead><tbody className="divide-y divide-slate-100">{order.items.map((item) => <tr key={item.encrypted_id}><td className="px-4 py-3"><p className="font-medium text-slate-900">{item.description}</p><p className="mt-1 text-xs text-slate-500">{[item.item_reference, item.document_unit].filter(Boolean).join(" · ") || "—"}</p>{item.notes && <p className="mt-1 text-xs text-slate-500">{item.notes}</p>}</td><td className="px-4 py-3 text-slate-700">{item.document_quantity}</td><td className="px-4 py-3 text-slate-700">{formatMoney(item.document_unit_cost, order.currency)}</td><td className="px-4 py-3 font-medium text-slate-900">{formatMoney(item.document_amount, order.currency)}</td></tr>)}</tbody></table></div>{order.notes && <OrderDetailField label="Notes" value={order.notes} />}</section></div>;
}

function OrderDetailField({ label, value }) {
    return <div><dt className="text-xs font-semibold uppercase tracking-wide text-slate-400">{label}</dt><dd className="mt-1.5 break-words text-sm font-medium text-slate-800">{value || "—"}</dd></div>;
}

function StatusBadge({ status, label }) {
    const style = status === "VALIDATED" ? "bg-emerald-50 text-emerald-800" : status === "CANCELLED" ? "bg-rose-50 text-rose-700" : "bg-amber-50 text-amber-800";
    return <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${style}`}>{label}</span>;
}

function formatDate(value) {
    return value ? new Date(`${value}T00:00:00`).toLocaleDateString("fr-FR") : "—";
}

function formatMoney(value, currency = "MGA") {
    if (value === null || value === undefined || value === "") return "—";
    try {
        return new Intl.NumberFormat("fr-FR", { style: "currency", currency, minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(value));
    } catch {
        return `${value} ${currency}`;
    }
}
