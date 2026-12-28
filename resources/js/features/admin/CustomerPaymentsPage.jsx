import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";
import { useLocation, useNavigate } from "react-router-dom";

const statuses = [["", "Tous les statuts"], ["DRAFT", "Brouillon"], ["VALIDATED", "Validé"], ["CANCELLED", "Annulé"]];

export function CustomerPaymentsPage() {
    const navigate = useNavigate();
    const location = useLocation();
    const basePath = location.pathname.startsWith("/cashier/") ? "/cashier/checkout" : "/admin/sales/payments";
    const [payments, setPayments] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [search, setSearch] = useState("");
    const [status, setStatus] = useState("");
    const [page, setPage] = useState(1);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const [success, setSuccess] = useState("");
    const [details, setDetails] = useState(null);
    const [action, setAction] = useState(null);
    const [acting, setActing] = useState(false);
    const [actionError, setActionError] = useState("");

    const loadPayments = useCallback(async () => {
        setLoading(true);
        setError("");
        try {
            const { data } = await axios.get("/api/admin/customer-payments", {
                params: { search: search.trim() || undefined, status: status || undefined, page, per_page: 20 },
            });
            setPayments(data.data);
            setMeta(data.meta);
            setAbilities(data.abilities);
        } catch (loadError) {
            setError(loadError.response?.data?.message || "Impossible de charger les règlements clients.");
        } finally {
            setLoading(false);
        }
    }, [search, status, page]);

    useEffect(() => { loadPayments(); }, [loadPayments]);
    useEffect(() => {
        if (location.state?.successMessage) {
            setSuccess(location.state.successMessage);
            navigate(location.pathname, { replace: true, state: null });
        }
    }, [location, navigate]);

    async function showDetails(payment) {
        try {
            const { data } = await axios.get("/api/admin/customer-payments/details", { params: { encrypted_id: payment.encrypted_id } });
            setDetails(data.customer_payment);
        } catch (loadError) {
            setError(loadError.response?.data?.message || "Impossible de charger le détail de ce règlement.");
        }
    }

    async function confirmAction() {
        setActing(true);
        setActionError("");
        try {
            const endpoint = action.type === "validate" ? "validate" : "cancel";
            const { data } = await axios.post(`/api/admin/customer-payments/${endpoint}`, { encrypted_id: action.payment.encrypted_id });
            setAction(null);
            setSuccess(data.message);
            await loadPayments();
        } catch (actionFailure) {
            setActionError(actionFailure.response?.data?.message || "L’action n’a pas pu être effectuée.");
        } finally {
            setActing(false);
        }
    }

    return <div className="space-y-6">
        <header className="flex flex-wrap items-end justify-between gap-4"><div><p className="text-sm font-semibold text-emerald-800">Ventes & clients</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Règlements clients</h1><p className="mt-1 text-sm text-slate-500">Enregistrez les paiements et répartissez-les sur les factures validées.</p></div>{abilities.create && <button type="button" onClick={() => navigate(`${basePath}/new`)} className="h-11 rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white hover:bg-emerald-900">Nouveau règlement</button>}</header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}{success && <p role="status" className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{success}</p>}
        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div className="flex flex-wrap gap-3 border-b border-slate-200 p-4 sm:p-5"><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Référence, client ou référence externe…" className="h-10 min-w-64 flex-1 rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" /><select value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} className="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-700">{statuses.map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select></div>
            <div className="overflow-x-auto"><table className="min-w-[900px] w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Référence</th><th className="px-5 py-3">Client</th><th className="px-5 py-3">Mode</th><th className="px-5 py-3">Date</th><th className="px-5 py-3">Montant</th><th className="px-5 py-3">Réparti</th><th className="px-5 py-3">Statut</th><th className="px-5 py-3 text-right">Actions</th></tr></thead><tbody className="divide-y divide-slate-100">{payments.map((payment) => <tr key={payment.encrypted_id} className="hover:bg-slate-50/70"><td className="px-5 py-4 font-semibold text-slate-900">{payment.reference}{payment.external_reference && <span className="mt-1 block text-xs font-normal text-slate-500">Réf. externe : {payment.external_reference}</span>}</td><td className="px-5 py-4 text-slate-700">{payment.customer?.name ?? "—"}</td><td className="px-5 py-4 text-slate-700">{payment.payment_method?.name ?? "—"}</td><td className="px-5 py-4 text-slate-600">{formatDate(payment.payment_date)}</td><td className="px-5 py-4 font-semibold text-slate-900">{formatMoney(payment.amount, payment.currency)}</td><td className="px-5 py-4 text-slate-600">{formatMoney(payment.allocated_amount, payment.currency)}<span className="mt-1 block text-xs">{payment.allocations_count} facture(s)</span></td><td className="px-5 py-4"><StatusBadge status={payment.status} label={payment.status_label} /></td><td className="px-5 py-4"><div className="flex justify-end gap-2"><button type="button" onClick={() => showDetails(payment)} className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">Détails</button>{payment.status === "DRAFT" && abilities.update && <button type="button" onClick={() => navigate(`${basePath}/edit?encrypted_id=${encodeURIComponent(payment.encrypted_id)}`)} className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">Modifier</button>}{payment.status === "DRAFT" && abilities.validate && <button type="button" onClick={() => { setActionError(""); setAction({ type: "validate", payment }); }} className="rounded-lg bg-emerald-800 px-3 py-2 text-xs font-semibold text-white">Valider</button>}{payment.status === "DRAFT" && abilities.cancel && <button type="button" onClick={() => { setActionError(""); setAction({ type: "cancel", payment }); }} className="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700">Annuler</button>}</div></td></tr>)}{payments.length === 0 && <tr><td colSpan="8" className="px-5 py-12 text-center text-sm text-slate-500">{loading ? "Chargement…" : "Aucun règlement client trouvé."}</td></tr>}</tbody></table></div>
            <footer className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-4 text-sm text-slate-500"><span>{meta.total} règlement(s)</span><div className="flex items-center gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((value) => value - 1)} className="rounded-lg border border-slate-300 px-3 py-2 disabled:opacity-40">Précédent</button><span>Page {meta.current_page} / {meta.last_page}</span><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((value) => value + 1)} className="rounded-lg border border-slate-300 px-3 py-2 disabled:opacity-40">Suivant</button></div></footer>
        </section>
        {details && <PaymentDetails payment={details} onClose={() => setDetails(null)} />}
        {action && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4"><section role="alertdialog" aria-modal="true" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 className="text-lg font-semibold text-slate-950">{action.type === "validate" ? "Valider ce règlement ?" : "Annuler ce brouillon ?"}</h2><p className="mt-2 text-sm text-slate-600">{action.type === "validate" ? "Les montants seront imputés aux factures et leur solde dû sera recalculé." : `${action.payment.reference} sera marqué comme annulé.`}</p>{actionError && <p role="alert" className="mt-4 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{actionError}</p>}<div className="mt-6 flex justify-end gap-3"><button type="button" disabled={acting} onClick={() => setAction(null)} className="h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700">Retour</button><button type="button" disabled={acting} onClick={confirmAction} className={`h-10 rounded-xl px-4 text-sm font-semibold text-white disabled:opacity-60 ${action.type === "cancel" ? "bg-rose-700" : "bg-emerald-800"}`}>{acting ? "Traitement…" : action.type === "validate" ? "Valider le règlement" : "Annuler le brouillon"}</button></div></section></div>}
    </div>;
}

function PaymentDetails({ payment, onClose }) { return <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4"><section role="dialog" aria-modal="true" className="my-auto max-h-[90vh] w-full max-w-4xl space-y-5 overflow-y-auto rounded-2xl bg-white p-5 shadow-2xl sm:p-7"><header className="flex items-start justify-between gap-4 border-b border-slate-100 pb-4"><div><p className="text-sm font-medium text-emerald-800">{payment.status_label}</p><h2 className="mt-1 text-xl font-semibold text-slate-950">{payment.reference}</h2><p className="mt-1 text-sm text-slate-500">{payment.customer?.name} · {payment.payment_method?.name}</p></div><button type="button" onClick={onClose} className="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100">Fermer</button></header><div className="grid gap-4 sm:grid-cols-3"><Detail label="Date de paiement" value={formatDate(payment.payment_date)} /><Detail label="Montant" value={formatMoney(payment.amount, payment.currency)} /><Detail label="Référence externe" value={payment.external_reference} /><Detail label="Enregistré par" value={payment.created_by} /><Detail label="Validé par" value={payment.validated_by} /><Detail label="Date de validation" value={payment.validated_at ? new Date(payment.validated_at).toLocaleString("fr-FR") : null} /></div><div className="overflow-x-auto rounded-xl border border-slate-200"><table className="min-w-[620px] w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr><th className="px-4 py-3">Facture</th><th className="px-4 py-3">Client</th><th className="px-4 py-3">Montant facture</th><th className="px-4 py-3 text-right">Imputé</th></tr></thead><tbody className="divide-y divide-slate-100">{payment.allocations.map((allocation) => <tr key={allocation.encrypted_id}><td className="px-4 py-3"><span className="font-semibold text-slate-900">{allocation.invoice?.invoice_number ?? "Facture"}</span><span className="mt-1 block text-xs text-slate-500">{allocation.invoice?.reference}</span></td><td className="px-4 py-3">{payment.customer?.name}</td><td className="px-4 py-3">{formatMoney(allocation.invoice?.total_amount, allocation.invoice?.currency)}</td><td className="px-4 py-3 text-right font-semibold">{formatMoney(allocation.amount, payment.currency)}</td></tr>)}</tbody></table></div><div className="ml-auto max-w-sm text-sm"><div className="flex justify-between border-t border-slate-200 pt-2 font-bold text-slate-950"><span>Montant non réparti</span><span>{formatMoney(Math.max(0, Number(payment.amount) - Number(payment.allocated_amount)), payment.currency)}</span></div></div>{payment.notes && <Detail label="Notes" value={payment.notes} />}</section></div>; }
function Detail({ label, value }) { return <div><p className="text-xs font-semibold uppercase tracking-wide text-slate-400">{label}</p><p className="mt-1.5 text-sm font-medium text-slate-800">{value || "—"}</p></div>; }
function StatusBadge({ status, label }) { const colors = { VALIDATED: "bg-emerald-50 text-emerald-800", CANCELLED: "bg-rose-50 text-rose-700", DRAFT: "bg-amber-50 text-amber-800" }; return <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${colors[status] ?? colors.DRAFT}`}>{label}</span>; }
function formatDate(value) { return value ? new Date(`${value}T00:00:00`).toLocaleDateString("fr-FR") : "—"; }
function formatMoney(value, currency) { return new Intl.NumberFormat("fr-FR", { style: "currency", currency: currency || "MGA", maximumFractionDigits: 2 }).format(Number(value ?? 0)); }
