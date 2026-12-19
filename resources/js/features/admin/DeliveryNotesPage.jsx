import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";
import { useLocation, useNavigate } from "react-router-dom";

const statuses = [
    ["", "Tous les statuts"],
    ["DRAFT", "Brouillon"],
    ["PENDING_VALIDATION", "En attente"],
    ["VALIDATED", "Validé"],
    ["CLOSED", "Clôturé"],
    ["CANCELLED", "Annulé"],
];

export function DeliveryNotesPage() {
    const navigate = useNavigate();
    const location = useLocation();
    const [deliveryNotes, setDeliveryNotes] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [status, setStatus] = useState("");
    const [dateFrom, setDateFrom] = useState("");
    const [dateTo, setDateTo] = useState("");
    const [draftDateFrom, setDraftDateFrom] = useState("");
    const [draftDateTo, setDraftDateTo] = useState("");
    const [filterOpen, setFilterOpen] = useState(false);
    const [page, setPage] = useState(1);
    const [perPage, setPerPage] = useState(25);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const [feedback, setFeedback] = useState(location.state?.feedback ?? "");
    const [details, setDetails] = useState(null);
    const [action, setAction] = useState(null);
    const [actionError, setActionError] = useState("");
    const [acting, setActing] = useState(false);

    const loadDeliveryNotes = useCallback(async () => {
        setLoading(true);
        setError("");
        try {
            const { data } = await axios.get("/api/admin/delivery-notes", {
                params: {
                    search: search.trim() || undefined,
                    status: status || undefined,
                    date_from: dateFrom || undefined,
                    date_to: dateTo || undefined,
                    page,
                    per_page: perPage,
                },
            });
            setDeliveryNotes(data.data ?? []);
            setMeta(data.meta ?? { current_page: 1, last_page: 1, total: 0 });
            setAbilities(data.abilities ?? {});
        } catch (requestError) {
            setError(requestError.response?.data?.message ?? "Impossible de charger les bons de livraison.");
        } finally {
            setLoading(false);
        }
    }, [search, status, dateFrom, dateTo, page, perPage]);

    useEffect(() => {
        const timeout = window.setTimeout(loadDeliveryNotes, 180);
        return () => window.clearTimeout(timeout);
    }, [loadDeliveryNotes]);

    async function openDetails(deliveryNote) {
        setError("");
        try {
            const { data } = await axios.get("/api/admin/delivery-notes/details", { params: { encrypted_id: deliveryNote.encrypted_id } });
            setDetails(data.delivery_note);
        } catch (requestError) {
            setError(requestError.response?.data?.message ?? "Impossible de charger les détails du bon de livraison.");
        }
    }

    async function performAction() {
        setActing(true);
        setActionError("");
        try {
            const endpoint = action.type === "validate" ? "validate" : "cancel";
            const { data } = await axios.post(`/api/admin/delivery-notes/${endpoint}`, { encrypted_id: action.deliveryNote.encrypted_id });
            setAction(null);
            setFeedback(data.message);
            await loadDeliveryNotes();
            if (details?.encrypted_id === action.deliveryNote.encrypted_id) {
                setDetails(data.delivery_note);
            }
        } catch (requestError) {
            setActionError(requestError.response?.data?.message ?? "Le traitement du bon de livraison a échoué.");
        } finally {
            setActing(false);
        }
    }

    return <div className="space-y-6">
        <header className="flex flex-wrap items-end justify-between gap-4"><div><p className="text-sm font-semibold text-emerald-800">Gestion commerciale</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Bons de livraison</h1><p className="mt-1 text-sm text-slate-500">Préparez, consultez et validez les livraisons clients.</p></div><div className="flex flex-wrap gap-2"><button type="button" onClick={() => { setDraftDateFrom(dateFrom); setDraftDateTo(dateTo); setFilterOpen(true); }} className="h-11 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Filtre{dateFrom || dateTo ? " · actif" : ""}</button>{abilities.create && <button type="button" onClick={() => navigate("/admin/sales/deliveries/new")} className="h-11 rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white hover:bg-emerald-900">Nouveau bon de livraison</button>}</div></header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
        {feedback && <p role="status" className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{feedback}</p>}
        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div className="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-[minmax(15rem,1fr)_12rem_9rem]"><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Référence, client, destinataire…" aria-label="Rechercher un bon de livraison" className="h-10 rounded-xl border border-slate-300 px-3 text-sm" /><select value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} aria-label="Filtrer par statut" className="h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm">{statuses.map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select><select value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }} aria-label="Nombre de bons par page" className="h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm">{[10, 25, 50, 100].map((size) => <option key={size} value={size}>{size} par page</option>)}</select></div>
            <div className="overflow-x-auto"><table className="min-w-[900px] w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Bon de livraison</th><th className="px-5 py-3">Client</th><th className="px-5 py-3">Dépôt</th><th className="px-5 py-3">Date</th><th className="px-5 py-3">Destinataire</th><th className="px-5 py-3">Statut</th><th className="px-5 py-3 text-right">Actions</th></tr></thead><tbody className="divide-y divide-slate-100">{loading && deliveryNotes.length === 0 ? <tr><td colSpan="7" className="px-5 py-12 text-center text-slate-500">Chargement des bons de livraison…</td></tr> : deliveryNotes.length === 0 ? <tr><td colSpan="7" className="px-5 py-12 text-center text-slate-500">Aucun bon de livraison trouvé.</td></tr> : deliveryNotes.map((deliveryNote) => <tr key={deliveryNote.encrypted_id}><td className="px-5 py-4"><p className="font-semibold text-slate-900">{deliveryNote.reference}</p><p className="mt-1 text-xs text-slate-500">{deliveryNote.items_count} ligne(s){deliveryNote.external_reference ? ` · ${deliveryNote.external_reference}` : ""}</p></td><td className="px-5 py-4"><p className="font-medium text-slate-800">{deliveryNote.customer?.name ?? "—"}</p><p className="mt-1 text-xs text-slate-500">{deliveryNote.customer?.code}</p></td><td className="px-5 py-4 text-slate-700">{deliveryNote.warehouse?.name ?? "—"}</td><td className="px-5 py-4 text-slate-600">{deliveryNote.delivery_date}</td><td className="px-5 py-4 text-slate-600">{deliveryNote.recipient_name || "—"}</td><td className="px-5 py-4"><StatusBadge status={deliveryNote.status} label={deliveryNote.status_label} /></td><td className="px-5 py-4"><div className="flex justify-end gap-2"><button type="button" onClick={() => openDetails(deliveryNote)} className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">Détails</button>{deliveryNote.status === "DRAFT" && abilities.update && <button type="button" onClick={() => navigate(`/admin/sales/deliveries/edit?encrypted_id=${encodeURIComponent(deliveryNote.encrypted_id)}`)} className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-blue-700">Modifier</button>}{deliveryNote.status === "DRAFT" && abilities.validate && <button type="button" onClick={() => { setActionError(""); setAction({ type: "validate", deliveryNote }); }} className="rounded-lg bg-emerald-800 px-3 py-2 text-xs font-semibold text-white">Valider</button>}{!['CANCELLED', 'CLOSED'].includes(deliveryNote.status) && abilities.cancel && <button type="button" onClick={() => { setActionError(""); setAction({ type: "cancel", deliveryNote }); }} className="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700">Annuler</button>}</div></td></tr>)}</tbody></table></div>
            <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600"><span>{meta.total} bon(s) · page {meta.current_page} sur {meta.last_page}</span><div className="flex gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div></div>
        </section>
        {filterOpen && <div className="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4"><section role="dialog" aria-modal="true" aria-labelledby="delivery-note-filter-title" className="w-full max-w-md space-y-5 rounded-2xl bg-white p-6 shadow-2xl"><header className="flex items-center justify-between"><h2 id="delivery-note-filter-title" className="text-lg font-semibold text-slate-950">Filtrer par date de livraison</h2><button type="button" onClick={() => setFilterOpen(false)} className="rounded-lg border border-slate-300 px-3 py-2 text-sm">Fermer</button></header><div className="grid gap-4 sm:grid-cols-2"><label className="block space-y-1.5 text-sm font-medium text-slate-700">Du<input type="date" value={draftDateFrom} onChange={(event) => setDraftDateFrom(event.target.value)} className="h-10 w-full rounded-lg border border-slate-300 px-3" /></label><label className="block space-y-1.5 text-sm font-medium text-slate-700">Au<input type="date" min={draftDateFrom || undefined} value={draftDateTo} onChange={(event) => setDraftDateTo(event.target.value)} className="h-10 w-full rounded-lg border border-slate-300 px-3" /></label></div><footer className="flex flex-wrap justify-between gap-2"><button type="button" onClick={() => { setDateFrom(""); setDateTo(""); setDraftDateFrom(""); setDraftDateTo(""); setPage(1); setFilterOpen(false); }} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Réinitialiser</button><div className="flex gap-2"><button type="button" onClick={() => setFilterOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Annuler</button><button type="button" onClick={() => { setDateFrom(draftDateFrom); setDateTo(draftDateTo); setPage(1); setFilterOpen(false); }} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white">Appliquer</button></div></footer></section></div>}
        {details && <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4"><section role="dialog" aria-modal="true" aria-labelledby="delivery-note-details-title" className="my-auto max-h-[90vh] w-full max-w-5xl space-y-5 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl"><header className="flex items-start justify-between gap-4 border-b border-slate-100 pb-4"><div><StatusBadge status={details.status} label={details.status_label} /><h2 id="delivery-note-details-title" className="mt-2 text-xl font-semibold text-slate-950">{details.reference}</h2><p className="mt-1 text-sm text-slate-500">{details.customer?.name} · {details.warehouse?.name} · {details.delivery_date}</p></div><button type="button" onClick={() => setDetails(null)} className="rounded-lg border border-slate-300 px-3 py-2 text-sm">Fermer</button></header><div className="grid gap-4 sm:grid-cols-3"><DetailField label="Destinataire" value={details.recipient_name} /><DetailField label="Adresse de livraison" value={details.delivery_address} /><DetailField label="Référence externe" value={details.external_reference} /><DetailField label="Créé par" value={details.created_by} /><DetailField label="Validé par" value={details.validated_by} /><DetailField label="Date de validation" value={details.validated_at ? new Date(details.validated_at).toLocaleString("fr-FR") : null} /></div><div className="overflow-x-auto rounded-xl border border-slate-200"><table className="min-w-[700px] w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr><th className="px-4 py-3">Produit / description</th><th className="px-4 py-3">Référence</th><th className="px-4 py-3">Unité</th><th className="px-4 py-3">Quantité livrée</th><th className="px-4 py-3">Quantité de base</th></tr></thead><tbody className="divide-y divide-slate-100">{details.items.map((item) => <tr key={item.encrypted_id}><td className="px-4 py-3"><p className="font-medium text-slate-900">{item.product_name || item.description}</p><p className="text-xs text-slate-500">{item.description}</p></td><td className="px-4 py-3">{item.item_reference || "—"}</td><td className="px-4 py-3">{item.document_unit || "—"}</td><td className="px-4 py-3">{item.document_quantity}</td><td className="px-4 py-3">{item.base_quantity ?? item.document_quantity}</td></tr>)}</tbody></table></div>{details.observations && <DetailField label="Observations" value={details.observations} />}</section></div>}
        {action && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4"><section role="alertdialog" aria-modal="true" className="w-full max-w-md space-y-4 rounded-2xl bg-white p-6"><h2 className="text-lg font-semibold text-slate-950">{action.type === "validate" ? "Valider ce bon de livraison ?" : "Annuler ce bon de livraison ?"}</h2><p className="text-sm text-slate-600">{action.deliveryNote.reference} · {action.deliveryNote.customer?.name}</p>{actionError && <p role="alert" className="text-sm text-rose-700">{actionError}</p>}<div className="flex justify-end gap-3"><button type="button" disabled={acting} onClick={() => setAction(null)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Retour</button><button type="button" disabled={acting} onClick={performAction} className={`rounded-lg px-4 py-2 text-sm font-semibold text-white ${action.type === "validate" ? "bg-emerald-800" : "bg-rose-700"}`}>{acting ? "Traitement…" : action.type === "validate" ? "Valider" : "Annuler le bon"}</button></div></section></div>}
    </div>;
}

function StatusBadge({ status, label }) {
    const color = status === "VALIDATED" || status === "CLOSED" ? "bg-emerald-50 text-emerald-800" : status === "CANCELLED" ? "bg-rose-50 text-rose-700" : status === "PENDING_VALIDATION" ? "bg-blue-50 text-blue-700" : "bg-amber-50 text-amber-800";
    return <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${color}`}>{label}</span>;
}

function DetailField({ label, value }) {
    return <div><p className="text-xs font-medium uppercase tracking-wide text-slate-500">{label}</p><p className="mt-1 whitespace-pre-wrap text-sm text-slate-900">{value || "—"}</p></div>;
}
