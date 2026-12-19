import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";
import { useLocation, useNavigate } from "react-router-dom";

const statusLabels = { DRAFT: "Brouillon", VALIDATED: "Validée", CANCELLED: "Annulée" };
const statusColors = { DRAFT: "bg-amber-100 text-amber-800", VALIDATED: "bg-emerald-100 text-emerald-800", CANCELLED: "bg-rose-100 text-rose-800" };

export function CustomerInvoicesPage() {
    const navigate = useNavigate();
    const location = useLocation();
    const [invoices, setInvoices] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [filters, setFilters] = useState({ search: "", status: "", date_from: "", date_to: "", per_page: 10 });
    const [page, setPage] = useState(1);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [details, setDetails] = useState(null);
    const [action, setAction] = useState(null);
    const [acting, setActing] = useState(false);
    const [filterOpen, setFilterOpen] = useState(false);
    const [success, setSuccess] = useState(location.state?.successMessage || "");
    const [error, setError] = useState("");

    const loadInvoices = useCallback(async () => {
        setError("");
        try {
            const { data } = await axios.get("/api/admin/customer-invoices", { params: { ...filters, page } });
            setInvoices(data.data);
            setAbilities(data.abilities || {});
            setMeta(data.meta);
        } catch (failure) {
            setError(failure.response?.data?.message || "Impossible de charger les factures clients.");
        }
    }, [filters, page]);

    useEffect(() => { loadInvoices(); }, [loadInvoices]);

    async function showDetails(invoice) {
        try {
            const { data } = await axios.get("/api/admin/customer-invoices/details", { params: { encrypted_id: invoice.encrypted_id } });
            setDetails(data.customer_invoice);
        } catch (failure) {
            setError(failure.response?.data?.message || "Impossible de charger le détail de la facture.");
        }
    }

    async function performAction() {
        setActing(true);
        try {
            const { data } = await axios.post(`/api/admin/customer-invoices/${action.type}`, { encrypted_id: action.invoice.encrypted_id });
            setSuccess(data.message);
            setAction(null);
            await loadInvoices();
        } catch (failure) {
            setError(failure.response?.data?.message || "L’action n’a pas pu être effectuée.");
        } finally {
            setActing(false);
        }
    }

    function updateFilter(name, value) {
        setFilters((current) => ({ ...current, [name]: value }));
        setPage(1);
    }

    return <div className="space-y-6">
        <header className="flex flex-wrap items-end justify-between gap-4">
            <div><p className="text-sm font-semibold text-emerald-800">Ventes & clients</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Factures clients</h1><p className="mt-1 text-sm text-slate-500">Suivez les factures, échéances et montants dus par vos clients.</p></div>
            <div className="flex gap-2">{abilities.view !== false && <button type="button" onClick={() => setFilterOpen(true)} className="rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Filtrer par date</button>}{abilities.create && <button type="button" onClick={() => navigate("/admin/sales/invoices/new")} className="rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-900">Nouvelle facture</button>}</div>
        </header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 p-3 text-sm text-rose-800">{error}</p>}
        {success && <p role="status" className="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">{success}</p>}
        <section className="overflow-hidden rounded-2xl bg-white shadow-sm">
            <div className="flex flex-wrap gap-3 border-b border-slate-100 p-4">
                <input type="search" value={filters.search} onChange={(event) => updateFilter("search", event.target.value)} placeholder="Référence, numéro ou client" className="h-10 min-w-64 flex-1 appearance-none rounded-lg border border-slate-200 bg-white px-3 text-sm outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/15" />
                <select value={filters.status} onChange={(event) => updateFilter("status", event.target.value)} className="h-10 rounded-lg border border-slate-200 bg-white px-3 text-sm outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/15"><option value="">Tous les statuts</option>{Object.entries(statusLabels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select>
                <label htmlFor="invoice-page-size" className="flex h-10 items-center gap-2 text-sm text-slate-600">Afficher<select id="invoice-page-size" value={filters.per_page} onChange={(event) => updateFilter("per_page", Number(event.target.value))} className="h-10 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-800 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/15">{[10, 25, 50, 100].map((count) => <option key={count} value={count}>{count}</option>)}</select></label>
            </div>
            <div className="overflow-x-auto"><table className="w-full min-w-[1100px] border-collapse text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr>{["Facture", "Client", "Commande", "Date", "Échéance", "Total", "Statut", "Créée par", "Actions"].map((label) => <th key={label} className="border-b border-slate-100 px-4 py-3">{label}</th>)}</tr></thead><tbody className="divide-y divide-slate-100">
                {invoices.map((invoice) => <tr key={invoice.encrypted_id}><td className="px-4 py-3 font-semibold">{invoice.invoice_number}<span className="block text-xs font-normal text-slate-500">{invoice.reference}</span></td><td className="px-4 py-3">{invoice.customer_name || invoice.customer?.name || "—"}</td><td className="px-4 py-3">{invoice.sales_order?.reference || "—"}</td><td className="px-4 py-3">{formatDate(invoice.invoice_date)}</td><td className="px-4 py-3">{formatDate(invoice.due_date)}</td><td className="px-4 py-3">{formatMoney(invoice.total_amount, invoice.currency)}</td><td className="px-4 py-3"><span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${statusColors[invoice.status] || statusColors.DRAFT}`}>{invoice.status_label || statusLabels[invoice.status]}</span></td><td className="px-4 py-3">{invoice.created_by || "—"}</td><td className="px-4 py-3"><div className="flex flex-wrap justify-end gap-2"><button type="button" onClick={() => showDetails(invoice)} className="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Détails</button>{invoice.status === "DRAFT" && abilities.update && <button type="button" onClick={() => navigate(`/admin/sales/invoices/edit?encrypted_id=${encodeURIComponent(invoice.encrypted_id)}`)} className="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700">Modifier</button>}{invoice.status === "DRAFT" && abilities.validate && <button type="button" onClick={() => setAction({ invoice, type: "validate" })} className="rounded-lg bg-emerald-800 px-3 py-2 text-xs font-semibold text-white">Valider</button>}{invoice.status === "DRAFT" && abilities.cancel && <button type="button" onClick={() => setAction({ invoice, type: "cancel" })} className="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700">Annuler</button>}</div></td></tr>)}
                {invoices.length === 0 && <tr><td colSpan="9" className="px-4 py-12 text-center text-slate-500">Aucune facture client trouvée.</td></tr>}
            </tbody></table></div>
            <footer className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 text-sm text-slate-500"><span>{meta.total} facture(s)</span><div className="flex items-center gap-3"><button type="button" disabled={page <= 1} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-200 px-3 py-2 disabled:opacity-40">Précédent</button><span>Page {meta.current_page} / {meta.last_page}</span><button type="button" disabled={page >= meta.last_page} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-200 px-3 py-2 disabled:opacity-40">Suivant</button></div></footer>
        </section>
        {filterOpen && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4"><section role="dialog" aria-modal="true" className="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl"><header className="mb-5 flex items-start justify-between"><div><h2 className="text-lg font-semibold text-slate-950">Filtrer les factures</h2><p className="mt-1 text-sm text-slate-500">Choisissez une période de facturation.</p></div><button type="button" onClick={() => setFilterOpen(false)} className="rounded-lg border border-slate-200 px-3 py-2 text-sm">Fermer</button></header><div className="grid gap-4 sm:grid-cols-2"><label className="space-y-1.5 text-sm font-medium text-slate-700">Du<input type="date" value={filters.date_from} onChange={(event) => updateFilter("date_from", event.target.value)} className="h-10 w-full rounded-lg border border-slate-300 px-3 outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/10" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Au<input type="date" value={filters.date_to} onChange={(event) => updateFilter("date_to", event.target.value)} className="h-10 w-full rounded-lg border border-slate-300 px-3 outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/10" /></label></div><footer className="mt-6 flex justify-end gap-3"><button type="button" onClick={() => { setFilters((current) => ({ ...current, date_from: "", date_to: "" })); setPage(1); }} className="rounded-lg border border-slate-300 px-4 py-2 text-sm">Réinitialiser</button><button type="button" onClick={() => setFilterOpen(false)} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white">Appliquer</button></footer></section></div>}
        {details && <InvoiceDetails invoice={details} onClose={() => setDetails(null)} />}
        {action && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4"><section role="alertdialog" aria-modal="true" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 className="text-lg font-semibold">{action.type === "validate" ? "Valider cette facture ?" : "Annuler ce brouillon ?"}</h2><p className="mt-2 text-sm text-slate-600">{action.invoice.invoice_number} {action.type === "validate" ? "sera validée et pourra être rapprochée des règlements." : "sera marquée comme annulée."}</p><div className="mt-6 flex justify-end gap-3"><button type="button" disabled={acting} onClick={() => setAction(null)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm">Retour</button><button type="button" disabled={acting} onClick={performAction} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{acting ? "Traitement…" : "Confirmer"}</button></div></section></div>}
    </div>;
}

function InvoiceDetails({ invoice, onClose }) {
    return <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4"><section role="dialog" aria-modal="true" className="my-auto max-h-[90vh] w-full max-w-5xl space-y-5 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl"><header className="flex items-start justify-between gap-4 border-b border-slate-100 pb-4"><div><p className="text-sm text-emerald-800">{invoice.status_label}</p><h2 className="text-xl font-semibold">{invoice.invoice_number}</h2><p className="text-sm text-slate-500">{invoice.customer_name} · {invoice.reference}</p></div><button type="button" onClick={onClose} className="rounded-lg border border-slate-200 px-3 py-2 text-sm">Fermer</button></header>
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4"><Detail label="Date de facture" value={formatDate(invoice.invoice_date)} /><Detail label="Échéance" value={formatDate(invoice.due_date)} /><Detail label="NIF / STAT" value={[invoice.customer_nif, invoice.customer_stat].filter(Boolean).join(" / ")} /><Detail label="Créée par" value={invoice.created_by} /><Detail label="Validée par" value={invoice.validated_by} />{invoice.billing_address && <Detail label="Adresse de facturation" value={invoice.billing_address} />}</div>
        <div className="overflow-x-auto"><table className="w-full min-w-[800px] border-collapse text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr>{["Produit / désignation", "Unité", "Quantité", "Prix unitaire", "Remise", "Taxe", "Total"].map((label) => <th key={label} className="border-b border-slate-100 px-3 py-2">{label}</th>)}</tr></thead><tbody className="divide-y divide-slate-100">{(invoice.items || []).map((item, index) => <tr key={index}><td className="px-3 py-3">{item.product_name || item.description}</td><td className="px-3 py-3">{item.document_unit || "—"}</td><td className="px-3 py-3">{item.quantity}</td><td className="px-3 py-3">{formatMoney(item.unit_price, invoice.currency)}</td><td className="px-3 py-3">{formatMoney(item.discount_amount, invoice.currency)}</td><td className="px-3 py-3">{formatMoney(item.tax_amount, invoice.currency)}</td><td className="px-3 py-3 font-semibold">{formatMoney(item.total_amount, invoice.currency)}</td></tr>)}</tbody></table></div>
        <div className="ml-auto max-w-sm space-y-2 rounded-xl bg-slate-50 p-4 text-sm"><SummaryLine label="Sous-total" value={invoice.subtotal} currency={invoice.currency} /><SummaryLine label="Remises" value={invoice.discount_amount} currency={invoice.currency} /><SummaryLine label="Taxes" value={invoice.tax_amount} currency={invoice.currency} /><SummaryLine label="Livraison" value={invoice.shipping_amount} currency={invoice.currency} /><SummaryLine label="Total TTC" value={invoice.total_amount} currency={invoice.currency} strong /></div>{invoice.notes && <Detail label="Notes" value={invoice.notes} />}</section></div>;
}

function Detail({ label, value }) { return <div><p className="text-xs font-semibold uppercase text-slate-400">{label}</p><p className="mt-1 text-sm text-slate-800">{value || "—"}</p></div>; }
function SummaryLine({ label, value, currency, strong = false }) { return <div className={`flex justify-between ${strong ? "border-t border-slate-200 pt-2 text-base font-bold text-slate-950" : "text-slate-600"}`}><span>{label}</span><span>{formatMoney(value, currency)}</span></div>; }
function formatDate(value) { return value ? new Date(`${value}T00:00:00`).toLocaleDateString("fr-FR") : "—"; }
function formatMoney(value, currency) { return new Intl.NumberFormat("fr-FR", { style: "currency", currency: currency || "MGA", maximumFractionDigits: 2 }).format(Number(value || 0)); }
