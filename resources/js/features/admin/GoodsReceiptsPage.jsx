import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";
import { Link, useLocation, useNavigate } from "react-router-dom";

const statusOptions = [
    ["", "Tous les statuts"],
    ["DRAFT", "Brouillon"],
    ["VERIFIED", "Réceptionnée"],
    ["CANCELLED", "Annulée"],
];

export function GoodsReceiptsPage() {
    const navigate = useNavigate();
    const location = useLocation();
    const [receipts, setReceipts] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [search, setSearch] = useState("");
    const [status, setStatus] = useState("");
    const [page, setPage] = useState(1);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const [success, setSuccess] = useState(location.state?.successMessage ?? "");
    const [details, setDetails] = useState(null);
    const [action, setAction] = useState(null);
    const [actionError, setActionError] = useState("");
    const [acting, setActing] = useState(false);

    const loadReceipts = useCallback(async () => {
        setLoading(true);
        setError("");
        try {
            const { data } = await axios.get("/api/admin/goods-receipts", { params: { search: search.trim() || undefined, status: status || undefined, page, per_page: 20 } });
            setReceipts(data.data);
            setMeta(data.meta);
            setAbilities(data.abilities);
        } catch (loadError) {
            setError(loadError.response?.data?.message || "Impossible de charger les réceptions fournisseurs.");
        } finally {
            setLoading(false);
        }
    }, [search, status, page]);

    useEffect(() => { loadReceipts(); }, [loadReceipts]);
    useEffect(() => {
        if (location.state?.successMessage) {
            setSuccess(location.state.successMessage);
            navigate(location.pathname, { replace: true, state: null });
        }
    }, [location, navigate]);

    async function showDetails(receipt) {
        setError("");
        try {
            const { data } = await axios.get("/api/admin/goods-receipts/details", { params: { encrypted_id: receipt.encrypted_id } });
            setDetails(data.goods_receipt);
        } catch (detailsError) {
            setError(detailsError.response?.data?.message || "Impossible de charger les détails de la réception.");
        }
    }

    async function confirmAction() {
        setActing(true);
        setActionError("");
        try {
            const endpoint = action.type === "verify" ? "verify" : "cancel";
            const { data } = await axios.post(`/api/admin/goods-receipts/${endpoint}`, { encrypted_id: action.receipt.encrypted_id });
            setAction(null);
            setSuccess(data.message);
            await loadReceipts();
        } catch (actionFailure) {
            setActionError(actionFailure.response?.data?.message || "L’action n’a pas pu être effectuée.");
        } finally {
            setActing(false);
        }
    }

    return <div className="space-y-6">
        <header className="flex flex-wrap items-end justify-between gap-4"><div><p className="text-sm font-semibold text-emerald-800">Achats & fournisseurs</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Réceptions fournisseurs</h1><p className="mt-1 text-sm text-slate-500">Contrôlez les livraisons et enregistrez les quantités reçues en stock.</p></div>{abilities.create && <button type="button" onClick={() => navigate("/admin/purchases/receipts/new")} className="h-11 rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white hover:bg-emerald-900">Nouvelle réception</button>}</header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}{success && <p role="status" className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{success}</p>}
        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div className="flex flex-wrap gap-3 border-b border-slate-200 p-4 sm:p-5"><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Référence, fournisseur, bon de commande…" className="h-10 min-w-64 flex-1 rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" /><select value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} className="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">{statusOptions.map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select></div>
            <div className="overflow-x-auto"><table className="min-w-[980px] w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Référence</th><th className="px-5 py-3">Bon de commande</th><th className="px-5 py-3">Fournisseur</th><th className="px-5 py-3">Entrepôt</th><th className="px-5 py-3">Date</th><th className="px-5 py-3">Lignes</th><th className="px-5 py-3">Statut</th><th className="px-5 py-3 text-right">Actions</th></tr></thead><tbody className="divide-y divide-slate-100">
                {receipts.map((receipt) => <tr key={receipt.encrypted_id} className="hover:bg-slate-50/70"><td className="px-5 py-4 font-semibold text-slate-900">{receipt.reference}{receipt.delivery_note_reference && <span className="mt-1 block text-xs font-normal text-slate-500">BL : {receipt.delivery_note_reference}</span>}</td><td className="px-5 py-4 text-slate-700">{receipt.purchase_order?.reference ?? "—"}</td><td className="px-5 py-4 text-slate-700">{receipt.supplier?.name ?? "—"}</td><td className="px-5 py-4 text-slate-700">{receipt.warehouse?.name ?? "—"}</td><td className="px-5 py-4 text-slate-600">{formatDate(receipt.receipt_date)}</td><td className="px-5 py-4 text-slate-600">{receipt.items_count}</td><td className="px-5 py-4"><StatusBadge status={receipt.status} label={receipt.status_label} /></td><td className="px-5 py-4"><div className="flex justify-end gap-2"><button type="button" onClick={() => showDetails(receipt)} className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">Détails</button>{receipt.status === "DRAFT" && abilities.update && <button type="button" onClick={() => navigate(`/admin/purchases/receipts/edit?encrypted_id=${encodeURIComponent(receipt.encrypted_id)}`)} className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">Modifier</button>}{receipt.status === "DRAFT" && abilities.verify && <button type="button" onClick={() => { setActionError(""); setAction({ type: "verify", receipt }); }} className="rounded-lg bg-emerald-800 px-3 py-2 text-xs font-semibold text-white">Vérifier</button>}{receipt.status === "DRAFT" && abilities.cancel && <button type="button" onClick={() => { setActionError(""); setAction({ type: "cancel", receipt }); }} className="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700">Annuler</button>}</div></td></tr>)}
                {receipts.length === 0 && <tr><td colSpan="8" className="px-5 py-12 text-center text-sm text-slate-500">{loading ? "Chargement…" : "Aucune réception trouvée."}</td></tr>}
            </tbody></table></div>
            <footer className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-4 text-sm text-slate-500"><span>{meta.total} réception(s)</span><div className="flex items-center gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((value) => value - 1)} className="rounded-lg border border-slate-300 px-3 py-2 disabled:opacity-40">Précédent</button><span>Page {meta.current_page} / {meta.last_page}</span><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((value) => value + 1)} className="rounded-lg border border-slate-300 px-3 py-2 disabled:opacity-40">Suivant</button></div></footer>
        </section>
        {details && <ReceiptDetails receipt={details} onClose={() => setDetails(null)} />}
        {action && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4"><section role="alertdialog" aria-modal="true" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 className="text-lg font-semibold text-slate-950">{action.type === "verify" ? "Vérifier cette réception ?" : "Annuler ce brouillon ?"}</h2><p className="mt-2 text-sm text-slate-600">{action.type === "verify" ? "Les quantités reçues seront ajoutées au stock de l’entrepôt. Cette opération ne peut pas être annulée." : `${action.receipt.reference} sera annulée. Aucun stock ne sera modifié.`}</p>{actionError && <p role="alert" className="mt-4 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{actionError}</p>}<div className="mt-6 flex justify-end gap-3"><button type="button" disabled={acting} onClick={() => setAction(null)} className="h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700">Retour</button><button type="button" disabled={acting} onClick={confirmAction} className={`h-10 rounded-xl px-4 text-sm font-semibold text-white disabled:opacity-60 ${action.type === "cancel" ? "bg-rose-700" : "bg-emerald-800"}`}>{acting ? "Traitement…" : action.type === "verify" ? "Vérifier et ajouter au stock" : "Annuler le brouillon"}</button></div></section></div>}
    </div>;
}

function ReceiptDetails({ receipt, onClose }) {
    return <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4"><section role="dialog" aria-modal="true" className="my-auto max-h-[90vh] w-full max-w-5xl space-y-5 overflow-y-auto rounded-2xl bg-white p-5 shadow-2xl sm:p-7"><header className="flex items-start justify-between gap-4 border-b border-slate-100 pb-4"><div><p className="text-sm font-medium text-emerald-800">{receipt.status_label}</p><h2 className="mt-1 text-xl font-semibold text-slate-950">{receipt.reference}</h2><p className="mt-1 text-sm text-slate-500">{receipt.purchase_order?.reference} · {receipt.supplier?.name} · {receipt.warehouse?.name}</p></div><button type="button" onClick={onClose} className="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100">Fermer</button></header><div className="grid gap-4 sm:grid-cols-3"><DetailField label="Date de réception" value={formatDate(receipt.receipt_date)} /><DetailField label="Bon de livraison" value={receipt.delivery_note_reference} /><DetailField label="Enregistré par" value={receipt.recorded_by} /><DetailField label="Vérifié par" value={receipt.verified_by} /><DetailField label="Date de vérification" value={receipt.verified_at ? new Date(receipt.verified_at).toLocaleString("fr-FR") : null} /></div><div className="overflow-x-auto rounded-xl border border-slate-200"><table className="min-w-[850px] w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr><th className="px-4 py-3">Produit</th><th className="px-4 py-3">Commandé</th><th className="px-4 py-3">Bon de livraison</th><th className="px-4 py-3">Compté</th><th className="px-4 py-3">Endommagé</th><th className="px-4 py-3">Unité de base reçue</th></tr></thead><tbody className="divide-y divide-slate-100">{receipt.items.map((item) => <tr key={item.encrypted_id}><td className="px-4 py-3"><p className="font-medium text-slate-900">{item.product_name ?? item.description}</p><p className="mt-1 text-xs text-slate-500">{[item.item_reference, item.document_unit].filter(Boolean).join(" · ")}</p>{item.observations && <p className="mt-1 text-xs text-slate-500">{item.observations}</p>}</td><td className="px-4 py-3">{formatQuantity(item.ordered_quantity)}</td><td className="px-4 py-3">{formatQuantity(item.document_quantity)}</td><td className="px-4 py-3">{formatQuantity(item.observed_quantity)}</td><td className="px-4 py-3">{formatQuantity(item.damaged_quantity)}</td><td className="px-4 py-3">{formatQuantity(item.base_quantity)}{Number(item.damaged_base_quantity) > 0 && <span className="block text-xs text-rose-700">{formatQuantity(item.damaged_base_quantity)} endommagé(s)</span>}</td></tr>)}</tbody></table></div>{receipt.observations && <DetailField label="Observations générales" value={receipt.observations} />}</section></div>;
}

function DetailField({ label, value }) {
    return <div><p className="text-xs font-semibold uppercase tracking-wide text-slate-400">{label}</p><p className="mt-1.5 text-sm font-medium text-slate-800">{value || "—"}</p></div>;
}

function StatusBadge({ status, label }) {
    const color = status === "VERIFIED" ? "bg-emerald-50 text-emerald-800" : status === "CANCELLED" ? "bg-rose-50 text-rose-700" : "bg-amber-50 text-amber-800";
    return <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${color}`}>{label}</span>;
}

function formatDate(value) {
    return value ? new Date(`${value}T00:00:00`).toLocaleDateString("fr-FR") : "—";
}

function formatQuantity(value) {
    return new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 6 }).format(Number(value ?? 0));
}
