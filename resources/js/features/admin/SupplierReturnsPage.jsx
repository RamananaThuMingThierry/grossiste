import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";
import { useLocation, useNavigate } from "react-router-dom";

const labels = { DRAFT: "Brouillon", VERIFIED: "Vérifié", CANCELLED: "Annulé" };
const colors = { DRAFT: "bg-amber-50 text-amber-800", VERIFIED: "bg-emerald-50 text-emerald-800", CANCELLED: "bg-rose-50 text-rose-700" };

export function SupplierReturnsPage() {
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
            const response = await axios.get("/api/admin/supplier-returns", { params: { search: search.trim() || undefined, status: status || undefined, page, per_page: 20 } });
            setRows(response.data.data);
            setAbilities(response.data.abilities);
            setMeta(response.data.meta);
        } catch (failure) {
            setError(failure.response?.data?.message || "Impossible de charger les retours fournisseurs.");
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
            const response = await axios.get("/api/admin/supplier-returns/details", { params: { encrypted_id: row.encrypted_id } });
            setDetails(response.data.supplier_return);
        } catch (failure) {
            setError(failure.response?.data?.message || "Impossible de charger le détail du retour.");
        }
    }

    async function downloadPdf(row) {
        const printWindow = window.open("about:blank", "_blank");

        try {
            const response = await axios.get("/api/admin/supplier-returns/pdf", {
                params: { encrypted_id: row.encrypted_id },
                responseType: "blob",
            });
            const documentUrl = URL.createObjectURL(new Blob([response.data], { type: "text/html;charset=utf-8" }));

            if (printWindow) {
                printWindow.location.href = documentUrl;
                window.setTimeout(() => URL.revokeObjectURL(documentUrl), 120000);
            } else {
                URL.revokeObjectURL(documentUrl);
                setError("Autorisez les fenêtres contextuelles pour ouvrir le document.");
            }
        } catch (failure) {
            printWindow?.close();
            setError(failure.response?.data?.message || "Impossible de préparer le PDF du retour.");
        }
    }

    async function confirmAction() {
        setActing(true);
        try {
            const endpoint = action.type === "verify" ? "verify" : "cancel";
            const response = await axios.post("/api/admin/supplier-returns/" + endpoint, { encrypted_id: action.row.encrypted_id });
            setSuccess(response.data.message);
            setAction(null);
            await load();
        } catch (failure) {
            setError(failure.response?.data?.message || "L’action n’a pas pu être effectuée.");
        } finally {
            setActing(false);
        }
    }

    return <div className="space-y-6">
        <header className="flex flex-wrap items-end justify-between gap-4"><div><p className="text-sm font-semibold text-emerald-800">Achats & fournisseurs</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Retours fournisseurs</h1><p className="mt-1 text-sm text-slate-500">Suivez les articles retournés et leur impact sur le stock.</p></div>{abilities.create && <button type="button" onClick={() => navigate("/admin/purchases/returns/new")} className="h-11 rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white">Nouveau retour</button>}</header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}{success && <p role="status" className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{success}</p>}
        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><div className="flex flex-wrap gap-3 border-b border-slate-200 p-4"><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Référence, réception ou fournisseur" className="h-10 min-w-64 flex-1 rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" /><select value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} className="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm"><option value="">Tous les statuts</option>{Object.entries(labels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select></div>
            <div className="overflow-x-auto"><table className="min-w-[950px] w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr>{["Référence", "Réception", "Fournisseur", "Entrepôt", "Date", "Lignes", "Statut", "Actions"].map((name) => <th key={name} className="px-5 py-3">{name}</th>)}</tr></thead><tbody className="divide-y divide-slate-100">
                {rows.map((row) => <tr key={row.encrypted_id} className="hover:bg-slate-50/70"><td className="px-5 py-4 font-semibold">{row.reference}</td><td className="px-5 py-4">{row.goods_receipt?.reference || "—"}</td><td className="px-5 py-4">{row.supplier?.name || "—"}</td><td className="px-5 py-4">{row.warehouse?.name || "—"}</td><td className="px-5 py-4">{formatDate(row.return_date)}</td><td className="px-5 py-4">{row.items_count}</td><td className="px-5 py-4"><StatusBadge status={row.status} label={row.status_label} /></td><td className="px-5 py-4"><div className="flex justify-end gap-2"><button type="button" onClick={() => downloadPdf(row)} className="rounded-lg border border-emerald-200 px-3 py-2 text-xs font-semibold text-emerald-800">PDF</button><button type="button" onClick={() => openDetails(row)} className="rounded-lg border border-slate-300 px-3 py-2 text-xs">Détails</button>{row.status === "DRAFT" && abilities.update && <button type="button" onClick={() => navigate("/admin/purchases/returns/edit?encrypted_id=" + encodeURIComponent(row.encrypted_id))} className="rounded-lg border border-slate-300 px-3 py-2 text-xs">Modifier</button>}{row.status === "DRAFT" && abilities.verify && <button type="button" onClick={() => setAction({ row, type: "verify" })} className="rounded-lg bg-emerald-800 px-3 py-2 text-xs text-white">Vérifier</button>}{row.status === "DRAFT" && abilities.cancel && <button type="button" onClick={() => setAction({ row, type: "cancel" })} className="rounded-lg border border-rose-200 px-3 py-2 text-xs text-rose-700">Annuler</button>}</div></td></tr>)}
                {rows.length === 0 && <tr><td colSpan="8" className="px-5 py-12 text-center text-slate-500">Aucun retour fournisseur trouvé.</td></tr>}
            </tbody></table></div>
            <footer className="flex items-center justify-between border-t border-slate-200 px-5 py-4 text-sm text-slate-500"><span>{meta.total} retour(s)</span><div className="flex items-center gap-2"><button type="button" disabled={page <= 1} onClick={() => setPage((value) => value - 1)} className="rounded-lg border border-slate-300 px-3 py-2 disabled:opacity-40">Précédent</button><span>Page {meta.current_page} / {meta.last_page}</span><button type="button" disabled={page >= meta.last_page} onClick={() => setPage((value) => value + 1)} className="rounded-lg border border-slate-300 px-3 py-2 disabled:opacity-40">Suivant</button></div></footer>
        </section>
        {details && <ReturnDetails item={details} onClose={() => setDetails(null)} onDownload={() => downloadPdf(details)} />}
        {action && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4"><section role="alertdialog" aria-modal="true" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 className="text-lg font-semibold">{action.type === "verify" ? "Vérifier ce retour ?" : "Annuler ce brouillon ?"}</h2><p className="mt-2 text-sm text-slate-600">{action.type === "verify" ? "Les quantités seront retirées du stock. Cette opération ne peut pas être annulée." : action.row.reference + " sera annulé sans modifier le stock."}</p><div className="mt-6 flex justify-end gap-3"><button type="button" disabled={acting} onClick={() => setAction(null)} className="rounded-lg border px-4 py-2 text-sm">Retour</button><button type="button" disabled={acting} onClick={confirmAction} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{acting ? "Traitement…" : "Confirmer"}</button></div></section></div>}
    </div>;
}

function ReturnDetails({ item, onClose, onDownload }) {
    return <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4"><section role="dialog" aria-modal="true" className="my-auto max-h-[90vh] w-full max-w-5xl space-y-5 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl"><header className="flex justify-between gap-4 border-b pb-4"><div><StatusBadge status={item.status} label={item.status_label} /><h2 className="mt-2 text-xl font-semibold">{item.reference}</h2><p className="text-sm text-slate-500">{item.goods_receipt?.reference} · {item.supplier?.name} · {item.warehouse?.name}</p></div><div className="flex gap-2"><button type="button" onClick={onDownload} className="rounded-lg border border-emerald-200 px-3 py-2 text-sm font-semibold text-emerald-800">Télécharger PDF</button><button type="button" onClick={onClose} className="rounded-lg border px-3 py-2 text-sm">Fermer</button></div></header>
        <div className="grid gap-4 sm:grid-cols-3"><Detail label="Date de retour" value={formatDate(item.return_date)} /><Detail label="Créé par" value={item.created_by} /><Detail label="Vérifié par" value={item.verified_by} /><Detail label="Vérifié le" value={item.verified_at ? new Date(item.verified_at).toLocaleString("fr-FR") : null} /><Detail label="Motif général" value={item.reason} /></div>
        <div className="overflow-x-auto rounded-xl border border-slate-200"><table className="min-w-[800px] w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase"><tr>{["Produit", "Référence", "Quantité retournée", "Coût unitaire", "Valeur estimée", "Motif"].map((name) => <th key={name} className="px-4 py-3">{name}</th>)}</tr></thead><tbody className="divide-y divide-slate-100">{item.items.map((line) => <tr key={line.encrypted_id}><td className="px-4 py-3 font-medium">{line.product_name}</td><td className="px-4 py-3">{line.item_reference || "—"}</td><td className="px-4 py-3">{formatQuantity(line.document_quantity)} {line.document_unit}</td><td className="px-4 py-3">{formatMoney(line.unit_cost, item.currency)} / {line.document_unit || "unité"}</td><td className="px-4 py-3 font-semibold">{formatMoney(line.total_amount, item.currency)}</td><td className="px-4 py-3">{line.reason || item.reason}</td></tr>)}</tbody></table></div>{item.notes && <Detail label="Notes" value={item.notes} />}</section></div>;
}

function StatusBadge({ status, label }) { return <span className={"inline-flex rounded-full px-2.5 py-1 text-xs font-semibold " + (colors[status] || colors.DRAFT)}>{label}</span>; }
function Detail({ label, value }) { return <div><p className="text-xs font-semibold uppercase tracking-wide text-slate-400">{label}</p><p className="mt-1.5 whitespace-pre-wrap text-sm text-slate-800">{value || "—"}</p></div>; }
function formatDate(value) { return value ? new Date(value + "T00:00:00").toLocaleDateString("fr-FR") : "—"; }
function formatQuantity(value) { return new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 6 }).format(Number(value || 0)); }
function formatMoney(value, currency) { return new Intl.NumberFormat("fr-FR", { style: "currency", currency: currency || "MGA", maximumFractionDigits: 2 }).format(Number(value || 0)); }
