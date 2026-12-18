import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";
import { useLocation, useNavigate } from "react-router-dom";

const statusLabels = { DRAFT: "Brouillon", VALIDATED: "Validé", CANCELLED: "Annulé" };
const statusColors = { DRAFT: "bg-amber-50 text-amber-800", VALIDATED: "bg-emerald-50 text-emerald-800", CANCELLED: "bg-rose-50 text-rose-700" };

export function SupplierCreditNotesPage() {
    const navigate = useNavigate();
    const location = useLocation();
    const [rows, setRows] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [search, setSearch] = useState("");
    const [status, setStatus] = useState("");
    const [page, setPage] = useState(1);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [details, setDetails] = useState(null);
    const [action, setAction] = useState(null);
    const [acting, setActing] = useState(false);
    const [error, setError] = useState("");
    const [success, setSuccess] = useState("");

    const load = useCallback(async () => {
        setError("");
        try {
            const response = await axios.get("/api/admin/supplier-credit-notes", { params: { search: search.trim() || undefined, status: status || undefined, page, per_page: 20 } });
            setRows(response.data.data);
            setAbilities(response.data.abilities);
            setMeta(response.data.meta);
        } catch (failure) {
            setError(failure.response?.data?.message || "Impossible de charger les avoirs fournisseurs.");
        }
    }, [search, status, page]);

    useEffect(() => { load(); }, [load]);
    useEffect(() => {
        if (location.state?.successMessage) {
            setSuccess(location.state.successMessage);
            navigate(location.pathname, { replace: true, state: null });
        }
    }, [location, navigate]);

    async function openDetails(row) {
        try {
            const response = await axios.get("/api/admin/supplier-credit-notes/details", { params: { encrypted_id: row.encrypted_id } });
            setDetails(response.data.supplier_credit_note);
        } catch (failure) {
            setError(failure.response?.data?.message || "Impossible de charger le détail de l’avoir.");
        }
    }

    async function confirmAction() {
        setActing(true);
        try {
            const endpoint = action.type === "validate" ? "validate" : "cancel";
            const response = await axios.post("/api/admin/supplier-credit-notes/" + endpoint, { encrypted_id: action.row.encrypted_id });
            setAction(null);
            setSuccess(response.data.message);
            await load();
        } catch (failure) {
            setError(failure.response?.data?.message || "L’action n’a pas pu être effectuée.");
        } finally {
            setActing(false);
        }
    }

    return <div className="space-y-6">
        <header className="flex flex-wrap items-end justify-between gap-4"><div><p className="text-sm font-semibold text-emerald-800">Achats & fournisseurs</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Avoirs fournisseurs</h1><p className="mt-1 text-sm text-slate-500">Gérez les notes de crédit liées aux factures et retours fournisseurs.</p></div>{abilities.create && <button type="button" onClick={() => navigate("/admin/purchases/credit-notes/new")} className="h-11 rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white">Nouvel avoir</button>}</header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}{success && <p role="status" className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{success}</p>}
        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><div className="flex flex-wrap gap-3 border-b border-slate-200 p-4"><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Référence, numéro, facture ou fournisseur" className="h-10 min-w-64 flex-1 rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" /><select value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} className="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm"><option value="">Tous les statuts</option>{Object.entries(statusLabels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select></div>
            <div className="overflow-x-auto"><table className="min-w-[1000px] w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr>{["Avoir", "Fournisseur", "Facture liée", "Retour lié", "Date", "Montant", "Statut", "Actions"].map((label) => <th key={label} className="px-5 py-3">{label}</th>)}</tr></thead><tbody className="divide-y divide-slate-100">
                {rows.map((row) => <tr key={row.encrypted_id} className="hover:bg-slate-50/70"><td className="px-5 py-4 font-semibold">{row.credit_note_number}<span className="mt-1 block text-xs font-normal text-slate-500">{row.reference} · {row.items_count} ligne(s)</span></td><td className="px-5 py-4">{row.supplier?.name || "—"}</td><td className="px-5 py-4">{row.supplier_invoice?.invoice_number || "—"}</td><td className="px-5 py-4">{row.supplier_return?.reference || "—"}</td><td className="px-5 py-4">{formatDate(row.credit_note_date)}</td><td className="px-5 py-4 font-semibold">{formatMoney(row.total_amount, row.currency)}</td><td className="px-5 py-4"><StatusBadge status={row.status} label={row.status_label} /></td><td className="px-5 py-4"><div className="flex justify-end gap-2"><button type="button" onClick={() => openDetails(row)} className="rounded-lg border border-slate-300 px-3 py-2 text-xs">Détails</button>{row.status === "DRAFT" && abilities.update && <button type="button" onClick={() => navigate("/admin/purchases/credit-notes/edit?encrypted_id=" + encodeURIComponent(row.encrypted_id))} className="rounded-lg border border-slate-300 px-3 py-2 text-xs">Modifier</button>}{row.status === "DRAFT" && abilities.validate && <button type="button" onClick={() => setAction({ row, type: "validate" })} className="rounded-lg bg-emerald-800 px-3 py-2 text-xs text-white">Valider</button>}{row.status === "DRAFT" && abilities.cancel && <button type="button" onClick={() => setAction({ row, type: "cancel" })} className="rounded-lg border border-rose-200 px-3 py-2 text-xs text-rose-700">Annuler</button>}</div></td></tr>)}
                {rows.length === 0 && <tr><td colSpan="8" className="px-5 py-12 text-center text-slate-500">Aucun avoir fournisseur trouvé.</td></tr>}
            </tbody></table></div>
            <footer className="flex items-center justify-between border-t border-slate-200 px-5 py-4 text-sm text-slate-500"><span>{meta.total} avoir(s)</span><div className="flex items-center gap-2"><button type="button" disabled={page <= 1} onClick={() => setPage((value) => value - 1)} className="rounded-lg border border-slate-300 px-3 py-2 disabled:opacity-40">Précédent</button><span>Page {meta.current_page} / {meta.last_page}</span><button type="button" disabled={page >= meta.last_page} onClick={() => setPage((value) => value + 1)} className="rounded-lg border border-slate-300 px-3 py-2 disabled:opacity-40">Suivant</button></div></footer>
        </section>
        {details && <CreditNoteDetails item={details} onClose={() => setDetails(null)} />}
        {action && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4"><section role="alertdialog" aria-modal="true" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 className="text-lg font-semibold">{action.type === "validate" ? "Valider cet avoir ?" : "Annuler ce brouillon ?"}</h2><p className="mt-2 text-sm text-slate-600">{action.type === "validate" ? "L’avoir réduira le montant restant dû sur la facture liée." : action.row.credit_note_number + " sera annulé."}</p><div className="mt-6 flex justify-end gap-3"><button type="button" disabled={acting} onClick={() => setAction(null)} className="rounded-lg border px-4 py-2 text-sm">Retour</button><button type="button" disabled={acting} onClick={confirmAction} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{acting ? "Traitement…" : "Confirmer"}</button></div></section></div>}
    </div>;
}

function CreditNoteDetails({ item, onClose }) {
    return <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4"><section role="dialog" aria-modal="true" className="my-auto max-h-[90vh] w-full max-w-5xl space-y-5 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl"><header className="flex justify-between gap-4 border-b pb-4"><div><StatusBadge status={item.status} label={item.status_label} /><h2 className="mt-2 text-xl font-semibold">{item.credit_note_number}</h2><p className="text-sm text-slate-500">{item.reference} · {item.supplier?.name}</p></div><button type="button" onClick={onClose} className="rounded-lg border px-3 py-2 text-sm">Fermer</button></header>
        <div className="grid gap-4 sm:grid-cols-3"><Detail label="Date de l’avoir" value={formatDate(item.credit_note_date)} /><Detail label="Facture liée" value={item.supplier_invoice?.invoice_number} /><Detail label="Retour lié" value={item.supplier_return?.reference} /><Detail label="Validé par" value={item.validated_by} /><Detail label="Validé le" value={item.validated_at ? new Date(item.validated_at).toLocaleString("fr-FR") : null} /><Detail label="Motif général" value={item.reason} /></div>
        <div className="overflow-x-auto rounded-xl border border-slate-200"><table className="min-w-[700px] w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase"><tr>{["Désignation", "Ligne facture", "Montant HT", "Taxe", "Total", "Motif"].map((label) => <th key={label} className="px-4 py-3">{label}</th>)}</tr></thead><tbody className="divide-y divide-slate-100">{item.items.map((line) => <tr key={line.encrypted_id}><td className="px-4 py-3 font-medium">{line.description}</td><td className="px-4 py-3">{line.supplier_invoice_item_encrypted_id ? "Liée" : "—"}</td><td className="px-4 py-3">{formatMoney(line.subtotal, item.currency)}</td><td className="px-4 py-3">{formatMoney(line.tax_amount, item.currency)}</td><td className="px-4 py-3 font-semibold">{formatMoney(line.total_amount, item.currency)}</td><td className="px-4 py-3">{line.reason || item.reason}</td></tr>)}</tbody></table></div>
        <div className="ml-auto max-w-xs border-t pt-3 text-right text-lg font-bold">Total : {formatMoney(item.total_amount, item.currency)}</div></section></div>;
}

function StatusBadge({ status, label }) { return <span className={"inline-flex rounded-full px-2.5 py-1 text-xs font-semibold " + (statusColors[status] || statusColors.DRAFT)}>{label}</span>; }
function Detail({ label, value }) { return <div><p className="text-xs font-semibold uppercase tracking-wide text-slate-400">{label}</p><p className="mt-1.5 text-sm text-slate-800">{value || "—"}</p></div>; }
function formatDate(value) { return value ? new Date(value + "T00:00:00").toLocaleDateString("fr-FR") : "—"; }
function formatMoney(value, currency) { return new Intl.NumberFormat("fr-FR", { style: "currency", currency: currency || "MGA", maximumFractionDigits: 2 }).format(Number(value || 0)); }
