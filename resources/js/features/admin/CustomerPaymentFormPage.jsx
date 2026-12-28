import React, { useMemo, useState, useEffect } from "react";
import axios from "axios";
import { Link, useLocation, useNavigate, useSearchParams } from "react-router-dom";

const today = new Date().toISOString().slice(0, 10);
const blankForm = () => ({ customer_encrypted_id: "", payment_method_encrypted_id: "", amount: "", currency: "MGA", external_reference: "", payment_date: today, notes: "", allocations: [] });

export function CustomerPaymentFormPage() {
    const [searchParams] = useSearchParams();
    const navigate = useNavigate();
    const location = useLocation();
    const listPath = location.pathname.startsWith("/cashier/") ? "/cashier/checkout" : "/admin/sales/payments";
    const encryptedId = searchParams.get("encrypted_id");
    const [form, setForm] = useState(blankForm);
    const [customers, setCustomers] = useState([]);
    const [paymentMethods, setPaymentMethods] = useState([]);
    const [invoices, setInvoices] = useState([]);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const [errors, setErrors] = useState({});

    useEffect(() => {
        let active = true;
        async function load() {
            try {
                const { data: options } = await axios.get("/api/admin/customer-payments/options");
                if (!active) return;
                setCustomers(options.customers);
                setPaymentMethods(options.payment_methods);

                if (encryptedId) {
                    const { data } = await axios.get("/api/admin/customer-payments/details", { params: { encrypted_id: encryptedId } });
                    if (!active) return;
                    const payment = data.customer_payment;
                    const selectedCustomer = options.customers.find((customer) => customer.code === payment.customer?.code);
                    const selectedMethod = options.payment_methods.find((method) => method.code === payment.payment_method?.code);
                    let availableInvoices = [];

                    if (selectedCustomer) {
                        const invoiceOptions = await axios.get("/api/admin/customer-payments/options", {
                            params: { customer_encrypted_id: selectedCustomer.encrypted_id, currency: payment.currency },
                        });
                        if (!active) return;
                        availableInvoices = invoiceOptions.data.invoices;
                        setInvoices(availableInvoices);
                    }

                    setForm({
                        customer_encrypted_id: selectedCustomer?.encrypted_id ?? "",
                        payment_method_encrypted_id: selectedMethod?.encrypted_id ?? "",
                        amount: payment.amount,
                        currency: payment.currency,
                        external_reference: payment.external_reference ?? "",
                        payment_date: payment.payment_date,
                        notes: payment.notes ?? "",
                        allocations: payment.allocations.map((allocation) => {
                            const invoice = availableInvoices.find((option) => option.reference === allocation.invoice?.reference);
                            return invoice ? { customer_invoice_encrypted_id: invoice.encrypted_id, amount: allocation.amount, invoice } : null;
                        }).filter(Boolean),
                    });
                }
            } catch (loadError) {
                if (active) setError(loadError.response?.data?.message || "Impossible de charger le formulaire de règlement.");
            } finally {
                if (active) setLoading(false);
            }
        }
        load();
        return () => { active = false; };
    }, [encryptedId]);

    const customer = customers.find((item) => item.encrypted_id === form.customer_encrypted_id);
    const paymentMethod = paymentMethods.find((item) => item.encrypted_id === form.payment_method_encrypted_id);
    const allocatedAmount = useMemo(() => form.allocations.reduce((total, allocation) => total + Number(allocation.amount || 0), 0), [form.allocations]);
    const unallocatedAmount = Math.max(0, Number(form.amount || 0) - allocatedAmount);

    async function loadInvoices(customerEncryptedId, currency) {
        if (!customerEncryptedId || !currency) {
            setInvoices([]);
            return;
        }

        try {
            const { data } = await axios.get("/api/admin/customer-payments/options", {
                params: { customer_encrypted_id: customerEncryptedId, currency },
            });
            setInvoices(data.invoices);
        } catch (loadError) {
            setError(loadError.response?.data?.message || "Impossible de charger les factures à régler.");
        }
    }

    function updateHeader(event) {
        const { name, value } = event.target;
        if (name === "customer_encrypted_id") {
            const selectedCustomer = customers.find((item) => item.encrypted_id === value);
            setForm((current) => ({ ...current, customer_encrypted_id: value, currency: selectedCustomer?.currency || current.currency, allocations: [] }));
            void loadInvoices(value, selectedCustomer?.currency || form.currency);
            return;
        }

        setForm((current) => ({ ...current, [name]: value }));
        if (name === "currency") {
            setForm((current) => ({ ...current, currency: value, allocations: [] }));
            void loadInvoices(form.customer_encrypted_id, value);
        }
    }

    function addInvoice(invoice) {
        if (form.allocations.some((allocation) => allocation.invoice.reference === invoice.reference)) return;
        const amount = Number(invoice.remaining_amount);
        setForm((current) => ({
            ...current,
            amount: Math.max(Number(current.amount || 0), allocatedAmount + amount).toFixed(2),
            allocations: [...current.allocations, { customer_invoice_encrypted_id: invoice.encrypted_id, amount: amount.toFixed(2), invoice }],
        }));
    }

    function updateAllocation(index, value) {
        setForm((current) => ({
            ...current,
            allocations: current.allocations.map((allocation, allocationIndex) => allocationIndex === index ? { ...allocation, amount: value } : allocation),
        }));
    }

    async function submit(event) {
        event.preventDefault();
        setSaving(true);
        setError("");
        setErrors({});
        try {
            const payload = {
                ...form,
                encrypted_id: encryptedId || undefined,
                allocations: form.allocations.map(({ customer_invoice_encrypted_id, amount }) => ({ customer_invoice_encrypted_id, amount })),
            };
            const { data } = encryptedId
                ? await axios.put("/api/admin/customer-payments", payload)
                : await axios.post("/api/admin/customer-payments", payload);
            navigate(listPath, { state: { successMessage: data.message } });
        } catch (saveError) {
            setError(saveError.response?.data?.message || "Le règlement n’a pas pu être enregistré.");
            setErrors(saveError.response?.data?.errors || {});
        } finally {
            setSaving(false);
        }
    }

    if (loading) return <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement du formulaire…</p>;

    return <div className="space-y-6">
        <header><p className="text-sm font-semibold text-emerald-800">Ventes & clients</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">{encryptedId ? "Modifier le règlement client" : "Nouveau règlement client"}</h1><p className="mt-1 text-sm text-slate-500">Répartissez le montant payé sur une ou plusieurs factures validées.</p></header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
        <form onSubmit={submit} className="space-y-5">
            <section className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-3">
                <Field name="customer_encrypted_id" label="Client *" value={form.customer_encrypted_id} onChange={updateHeader} error={errors.customer_encrypted_id?.[0]} required><option value="">Sélectionner un client</option>{customers.map((item) => <option key={item.encrypted_id} value={item.encrypted_id}>{item.code} · {item.name}</option>)}</Field>
                <Field name="payment_method_encrypted_id" label="Mode de règlement *" value={form.payment_method_encrypted_id} onChange={updateHeader} error={errors.payment_method_encrypted_id?.[0]} required><option value="">Sélectionner un mode</option>{paymentMethods.map((item) => <option key={item.encrypted_id} value={item.encrypted_id}>{item.name}</option>)}</Field>
                <Field name="payment_date" label="Date de paiement *" type="date" value={form.payment_date} onChange={updateHeader} error={errors.payment_date?.[0]} required />
                <Field name="amount" label={`Montant total * (${form.currency})`} type="number" min="0.01" step="0.01" value={form.amount} onChange={updateHeader} error={errors.amount?.[0]} required />
                <Field name="currency" label="Devise *" value={form.currency} onChange={updateHeader} error={errors.currency?.[0]} required maxLength={3} />
                <Field name="external_reference" label={`Référence externe${paymentMethod?.requires_reference ? " *" : ""}`} value={form.external_reference} onChange={updateHeader} error={errors.external_reference?.[0]} required={paymentMethod?.requires_reference} />
                {customer && <p className="self-center text-sm text-slate-500">Devise habituelle : <strong className="text-slate-800">{customer.currency}</strong></p>}
                <label className="block space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2 lg:col-span-3">Notes<textarea name="notes" value={form.notes} onChange={updateHeader} rows={2} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />{errors.notes?.[0] && <span className="block text-xs text-rose-700">{errors.notes[0]}</span>}</label>
            </section>
            <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div><h2 className="font-semibold text-slate-900">Imputation aux factures</h2><p className="mt-1 text-sm text-slate-500">Seules les factures validées du client et de la devise choisis sont proposées.</p></div>
                {errors.allocations?.[0] && <p role="alert" className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{errors.allocations[0]}</p>}
                {form.allocations.map((allocation, index) => <article key={allocation.invoice.reference} className="grid items-end gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-4 sm:grid-cols-[1fr_220px_auto]"><div><p className="font-semibold text-slate-900">{allocation.invoice.invoice_number}</p><p className="mt-1 text-xs text-slate-500">{allocation.invoice.reference} · Échéance : {formatDate(allocation.invoice.due_date)}</p><p className="mt-1 text-xs text-slate-600">Solde disponible : {money(allocation.invoice.remaining_amount, form.currency)}</p></div><Field type="number" min="0.01" step="0.01" label="Montant imputé *" value={allocation.amount} onChange={(event) => updateAllocation(index, event.target.value)} error={errors[`allocations.${index}.amount`]?.[0]} required /><button type="button" onClick={() => setForm((current) => ({ ...current, allocations: current.allocations.filter((_, allocationIndex) => allocationIndex !== index) }))} className="h-10 rounded-lg border border-rose-200 px-3 text-sm font-semibold text-rose-700">Retirer</button></article>)}
                {invoices.filter((invoice) => !form.allocations.some((allocation) => allocation.invoice.reference === invoice.reference)).length > 0 ? <div className="overflow-x-auto rounded-xl border border-slate-200"><table className="min-w-[680px] w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr><th className="px-4 py-3">Facture à régler</th><th className="px-4 py-3">Échéance</th><th className="px-4 py-3">Solde dû</th><th className="px-4 py-3 text-right">Action</th></tr></thead><tbody className="divide-y divide-slate-100">{invoices.filter((invoice) => !form.allocations.some((allocation) => allocation.invoice.reference === invoice.reference)).map((invoice) => <tr key={invoice.reference}><td className="px-4 py-3"><p className="font-semibold text-slate-900">{invoice.invoice_number}</p><p className="text-xs text-slate-500">{invoice.reference}</p></td><td className="px-4 py-3 text-slate-600">{formatDate(invoice.due_date)}</td><td className="px-4 py-3 font-medium">{money(invoice.remaining_amount, form.currency)}</td><td className="px-4 py-3 text-right"><button type="button" onClick={() => addInvoice(invoice)} className="rounded-lg border border-emerald-800 px-3 py-2 text-xs font-semibold text-emerald-800">Ajouter</button></td></tr>)}</tbody></table></div> : <p className="rounded-xl bg-slate-50 p-5 text-sm text-slate-500">{!customer ? "Sélectionnez un client pour afficher ses factures." : invoices.length === 0 ? "Aucune facture validée avec un solde dû dans cette devise." : "Toutes les factures disponibles sont ajoutées à la répartition."}</p>}
                <div className="ml-auto max-w-sm space-y-2 rounded-xl bg-slate-50 p-4 text-sm"><Summary label="Montant du règlement" amount={form.amount} currency={form.currency} /><Summary label="Total réparti" amount={allocatedAmount} currency={form.currency} /><Summary label="Montant non réparti" amount={unallocatedAmount} currency={form.currency} strong /></div>
            </section>
            <footer className="flex flex-wrap justify-end gap-3"><Link to={listPath} className="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Retour</Link><button type="submit" disabled={saving || !form.allocations.length} className="rounded-xl bg-emerald-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-50">{saving ? "Enregistrement…" : "Enregistrer le brouillon"}</button></footer>
        </form>
    </div>;
}

function Field({ name, label, value, onChange, error, type = "text", children, ...props }) { return <label className="block space-y-1.5 text-sm font-medium text-slate-700">{label}{children ? <select name={name} value={value ?? ""} onChange={onChange} {...props} className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10">{children}</select> : <input name={name} type={type} value={value ?? ""} onChange={onChange} {...props} className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />}{error && <span className="block text-xs text-rose-700">{error}</span>}</label>; }
function Summary({ label, amount, currency, strong = false }) { return <div className={`flex justify-between ${strong ? "border-t border-slate-200 pt-2 font-bold text-slate-950" : "text-slate-600"}`}><span>{label}</span><span>{money(amount, currency)}</span></div>; }
function money(value, currency) { try { return new Intl.NumberFormat("fr-FR", { style: "currency", currency: currency || "MGA", maximumFractionDigits: 2 }).format(Number(value || 0)); } catch { return `${Number(value || 0).toFixed(2)} ${currency}`; } }
function formatDate(value) { return value ? new Date(`${value}T00:00:00`).toLocaleDateString("fr-FR") : "—"; }
