import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";
import { useNavigate } from "react-router-dom";

const statusLabels = { DRAFT: "Brouillon", VALIDATED: "Validée", CANCELLED: "Annulée" };

export function SupplierInvoicesPage() {
    const navigate = useNavigate();
    const [invoices, setInvoices] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [search, setSearch] = useState("");
    const [status, setStatus] = useState("");
    const [page, setPage] = useState(1);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [details, setDetails] = useState(null);
    const [action, setAction] = useState(null);
    const [acting, setActing] = useState(false);
    const [success, setSuccess] = useState("");
    const [error, setError] = useState("");

    const loadInvoices = useCallback(async () => {
        setError("");
        try {
            const { data } = await axios.get("/api/admin/supplier-invoices", { params: { search: search || undefined, status: status || undefined, page } });
            setInvoices(data.data);
            setAbilities(data.abilities);
            setMeta(data.meta);
        } catch (failure) {
            setError(failure.response?.data?.message || "Impossible de charger les factures fournisseurs.");
        }
    }, [search, status, page]);

    useEffect(() => { loadInvoices(); }, [loadInvoices]);

    async function showDetails(invoice) {
        try {
            const { data } = await axios.get("/api/admin/supplier-invoices/details", { params: { encrypted_id: invoice.encrypted_id } });
            setDetails(data.supplier_invoice);
        } catch (failure) {
            setError(failure.response?.data?.message || "Impossible de charger le détail de la facture.");
        }
    }

    async function openInvoicePdf(invoice) {
        const printWindow = window.open("about:blank", "_blank");

        try {
            const { data } = await axios.get(`/api/admin/supplier-invoices/pdf?encrypted_id=${encodeURIComponent(invoice.encrypted_id)}`, { responseType: "blob" });
            const documentUrl = URL.createObjectURL(new Blob([data], { type: "text/html;charset=utf-8" }));

            if (printWindow) {
                printWindow.location.href = documentUrl;
                window.setTimeout(() => URL.revokeObjectURL(documentUrl), 120000);
            } else {
                URL.revokeObjectURL(documentUrl);
                setError("Autorisez les fenêtres contextuelles pour ouvrir le document PDF.");
            }
        } catch (failure) {
            printWindow?.close();
            setError(failure.response?.data?.message || "Impossible de préparer le PDF de cette facture.");
        }
    }

    async function performAction() {
        setActing(true);
        try {
            const { data } = await axios.post(`/api/admin/supplier-invoices/${action.type}`, { encrypted_id: action.invoice.encrypted_id });
            setSuccess(data.message);
            setAction(null);
            await loadInvoices();
        } catch (failure) {
            setError(failure.response?.data?.message || "L’action n’a pas pu être effectuée.");
        } finally {
            setActing(false);
        }
    }

    return <div className="space-y-6">
        <header className="flex flex-wrap items-end justify-between gap-4">
            <div><p className="text-sm font-semibold text-emerald-800">Achats & fournisseurs</p><h1 className="mt-1 text-2xl font-semibold text-slate-950">Factures fournisseurs</h1><p className="mt-1 text-sm text-slate-500">Suivez les factures, échéances et montants dus aux fournisseurs.</p></div>
            {abilities.create && <button type="button" onClick={() => navigate("/admin/purchases/invoices/new")} className="rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white">Nouvelle facture</button>}
        </header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 p-3 text-sm text-rose-800">{error}</p>}
        {success && <p role="status" className="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">{success}</p>}
        <section className="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
            <div className="flex flex-wrap gap-3 border-b border-slate-200 p-4"><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Référence, numéro ou fournisseur" className="h-10 min-w-64 flex-1 appearance-none rounded-lg border border-slate-200 bg-white px-3 text-sm outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/15" /><select value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} className="h-10 rounded-lg border border-slate-200 bg-white px-3 text-sm outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/15"><option value="">Tous les statuts</option>{Object.entries(statusLabels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select></div>
            <table className="w-full min-w-[900px] border-collapse border border-slate-200 text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr>{["Facture", "Fournisseur", "Commande", "Date", "Échéance", "Total", "Statut", "Actions"].map((label) => <th key={label} className="border-b border-slate-200 px-4 py-3">{label}</th>)}</tr></thead><tbody className="divide-y divide-slate-100">
                {invoices.map((invoice) => <tr key={invoice.encrypted_id} className="border-b border-slate-100"><td className="px-4 py-3 font-semibold">{invoice.invoice_number}<span className="block text-xs font-normal text-slate-500">{invoice.reference}</span></td><td className="px-4 py-3">{invoice.supplier?.name || "—"}</td><td className="px-4 py-3">{invoice.purchase_order?.reference || "—"}</td><td className="px-4 py-3">{formatDate(invoice.invoice_date)}</td><td className="px-4 py-3">{formatDate(invoice.due_date)}</td><td className="px-4 py-3">{formatMoney(invoice.total_amount, invoice.currency)}</td><td className="px-4 py-3"><span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${statusColors[invoice.status] || statusColors.DRAFT}`}>{invoice.status_label || statusLabels[invoice.status]}</span></td><td className="px-4 py-3"><div className="flex flex-wrap justify-end gap-2">
                    <button type="button" onClick={() => openInvoicePdf(invoice)} className="rounded-lg border border-emerald-200 px-3 py-2 text-xs font-semibold text-emerald-800">Télécharger PDF</button>
                    <button type="button" onClick={() => showDetails(invoice)} className="rounded-lg border px-3 py-2 text-xs">Détails</button>
                    {invoice.status === "DRAFT" && abilities.update && <button type="button" onClick={() => navigate(`/admin/purchases/invoices/edit?encrypted_id=${encodeURIComponent(invoice.encrypted_id)}`)} className="rounded-lg border px-3 py-2 text-xs">Modifier</button>}
                    {invoice.status === "DRAFT" && abilities.validate && <button type="button" onClick={() => setAction({ invoice, type: "validate" })} className="rounded-lg bg-emerald-800 px-3 py-2 text-xs text-white">Valider</button>}
                    {invoice.status === "DRAFT" && abilities.cancel && <button type="button" onClick={() => setAction({ invoice, type: "cancel" })} className="rounded-lg border border-rose-200 px-3 py-2 text-xs text-rose-700">Annuler</button>}
                </div></td></tr>)}
                {invoices.length === 0 && <tr><td colSpan="8" className="px-4 py-12 text-center text-slate-500">Aucune facture fournisseur trouvée.</td></tr>}
            </tbody></table>
            <footer className="flex items-center justify-between border-t px-4 py-3 text-sm text-slate-500"><span>{meta.total} facture(s)</span><div className="flex items-center gap-3"><button type="button" disabled={page <= 1} onClick={() => setPage((value) => value - 1)} className="rounded border px-3 py-2 disabled:opacity-40">Précédent</button><span>Page {meta.current_page} / {meta.last_page}</span><button type="button" disabled={page >= meta.last_page} onClick={() => setPage((value) => value + 1)} className="rounded border px-3 py-2 disabled:opacity-40">Suivant</button></div></footer>
        </section>
        {details && <InvoiceDetails invoice={details} onClose={() => setDetails(null)} onDownload={() => openInvoicePdf(details)} />}
        {action && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4"><section role="alertdialog" aria-modal="true" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 className="text-lg font-semibold">{action.type === "validate" ? "Valider cette facture ?" : "Annuler ce brouillon ?"}</h2><p className="mt-2 text-sm text-slate-600">{action.invoice.invoice_number} {action.type === "validate" ? "sera validée et pourra être rapprochée des règlements." : "sera marquée comme annulée."}</p><div className="mt-6 flex justify-end gap-3"><button type="button" disabled={acting} onClick={() => setAction(null)} className="rounded-lg border px-4 py-2 text-sm">Retour</button><button type="button" disabled={acting} onClick={performAction} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{acting ? "Traitement…" : "Confirmer"}</button></div></section></div>}
    </div>;
}

function InvoiceDetails({ invoice, onClose, onDownload }) {
    return <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4"><section role="dialog" aria-modal="true" className="my-auto max-h-[90vh] w-full max-w-5xl space-y-5 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl"><header className="flex items-start justify-between gap-4 border-b pb-4"><div><p className="text-sm text-emerald-800">{invoice.status_label}</p><h2 className="text-xl font-semibold">{invoice.invoice_number}</h2><p className="text-sm text-slate-500">{invoice.supplier?.name} · {invoice.purchase_order?.reference || "Sans bon de commande"}</p></div><div className="flex gap-2"><button type="button" onClick={onDownload} className="rounded-lg border border-emerald-200 px-3 py-2 text-sm font-semibold text-emerald-800">Télécharger PDF</button><button type="button" onClick={onClose} className="rounded-lg border px-3 py-2 text-sm">Fermer</button></div></header>
        <div className="grid gap-3 sm:grid-cols-3"><Detail label="Date de facture" value={formatDate(invoice.invoice_date)} /><Detail label="Échéance" value={formatDate(invoice.due_date)} /><Detail label="Bon de commande" value={invoice.purchase_order?.reference} /><Detail label="Validée par" value={invoice.validated_by} /></div>
        <div className="overflow-x-auto"><table className="w-full min-w-[800px] border-collapse border border-slate-200 text-left text-sm"><thead className="bg-slate-50 text-xs uppercase"><tr>{["Produit / désignation", "Référence", "Quantité", "Prix unitaire", "Remise", "Taxe", "Total"].map((label) => <th key={label} className="border-b border-slate-200 px-3 py-2">{label}</th>)}</tr></thead><tbody className="divide-y divide-slate-100">{invoice.items.map((item) => <tr key={item.encrypted_id}><td className="px-3 py-3">{item.product_name || item.description}</td><td className="px-3 py-3">{item.accounting_reference || "—"}</td><td className="px-3 py-3">{item.quantity}</td><td className="px-3 py-3">{formatMoney(item.unit_price, invoice.currency)}</td><td className="px-3 py-3">{formatMoney(item.discount_amount, invoice.currency)}</td><td className="px-3 py-3">{formatMoney(item.tax_amount, invoice.currency)}</td><td className="px-3 py-3 font-semibold">{formatMoney(item.total_amount, invoice.currency)}</td></tr>)}</tbody></table></div>
        <div className="ml-auto max-w-sm space-y-1 text-sm"><Detail label="Sous-total" value={formatMoney(invoice.subtotal, invoice.currency)} /><Detail label="Remises" value={formatMoney(invoice.discount_amount, invoice.currency)} /><Detail label="Taxes" value={formatMoney(invoice.tax_amount, invoice.currency)} /><Detail label="Total TTC" value={formatMoney(invoice.total_amount, invoice.currency)} /></div>{invoice.notes && <Detail label="Notes" value={invoice.notes} />}</section></div>;
}

function Detail({ label, value }) { return <div><p className="text-xs font-semibold uppercase text-slate-400">{label}</p><p className="mt-1 text-sm text-slate-800">{value || "—"}</p></div>; }
const statusColors = { DRAFT: "bg-amber-100 text-amber-800", VALIDATED: "bg-emerald-100 text-emerald-800", CANCELLED: "bg-rose-100 text-rose-800" };
function formatDate(value) { return value ? new Date(`${value}T00:00:00`).toLocaleDateString("fr-FR") : "—"; }
function formatMoney(value, currency) { return new Intl.NumberFormat("fr-FR", { style: "currency", currency: currency || "MGA", maximumFractionDigits: 2 }).format(Number(value || 0)); }
