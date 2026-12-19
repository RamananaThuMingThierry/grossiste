import React, { useEffect, useMemo, useState } from "react";
import axios from "axios";
import { Link, useNavigate, useSearchParams } from "react-router-dom";

const today = new Date().toISOString().slice(0, 10);
const blankItem = () => ({ sales_order_item_encrypted_id: "", product_encrypted_id: "", product_unit_encrypted_id: "", product_units: [], product_name: "", item_reference: "", document_unit: "", description: "", quantity: "1", unit_price: "0", discount_amount: "0", tax_rate: "0", notes: "" });
const blankForm = () => ({ customer_encrypted_id: "", sales_order_encrypted_id: "", invoice_number: "", invoice_date: today, due_date: "", currency: "MGA", billing_address: "", shipping_amount: "0", notes: "", items: [blankItem()] });

export function CustomerInvoiceFormPage() {
    const [searchParams] = useSearchParams();
    const navigate = useNavigate();
    const encryptedId = searchParams.get("encrypted_id");
    const [form, setForm] = useState(blankForm);
    const [customers, setCustomers] = useState([]);
    const [orders, setOrders] = useState([]);
    const [search, setSearch] = useState("");
    const [searchingRow, setSearchingRow] = useState(null);
    const [products, setProducts] = useState([]);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [loadingOrderItems, setLoadingOrderItems] = useState(false);
    const [error, setError] = useState("");
    const [errors, setErrors] = useState({});

    useEffect(() => {
        let active = true;
        async function load() {
            try {
                const { data: options } = await axios.get("/api/admin/customer-invoices/options");
                if (!active) return;
                setCustomers(options.customers || []);
                setOrders(options.sales_orders || []);
                if (encryptedId) {
                    const { data } = await axios.get("/api/admin/customer-invoices/details", { params: { encrypted_id: encryptedId } });
                    if (!active) return;
                    const invoice = data.customer_invoice;
                    const customer = (options.customers || []).find((row) => row.code === invoice.customer?.code);
                    const salesOrder = (options.sales_orders || []).find((row) => row.reference === invoice.sales_order?.reference);
                    let items = (invoice.items || []).map((item) => ({ ...blankItem(), ...item, quantity: item.quantity, unit_price: item.unit_price }));
                    items = await Promise.all(items.map(async (item) => {
                        if (!item.product_encrypted_id || !item.item_reference) return item;
                        try {
                            const { data: found } = await axios.get("/api/admin/customer-invoices/products", { params: { search: item.item_reference } });
                            const product = (found.data || []).find((row) => row.reference === item.item_reference);
                            const selectedUnit = product?.units?.find((unit) => unit.name === item.document_unit && Number(unit.conversion_factor) === Number(item.conversion_factor));
                            return { ...item, product_encrypted_id: product?.encrypted_id || item.product_encrypted_id, product_unit_encrypted_id: selectedUnit?.encrypted_id || "", product_units: product?.units || [] };
                        } catch { return item; }
                    }));
                    setForm({ ...blankForm(), customer_encrypted_id: customer?.encrypted_id || "", sales_order_encrypted_id: salesOrder?.encrypted_id || "", invoice_number: invoice.invoice_number || "", invoice_date: invoice.invoice_date || today, due_date: invoice.due_date || "", currency: invoice.currency || "MGA", billing_address: invoice.billing_address || "", shipping_amount: invoice.shipping_amount || "0", notes: invoice.notes || "", items: items.length ? items : [blankItem()] });
                }
            } catch (failure) {
                if (active) setError(failure.response?.data?.message || "Impossible de charger le formulaire de facture.");
            } finally {
                if (active) setLoading(false);
            }
        }
        load();
        return () => { active = false; };
    }, [encryptedId]);

    useEffect(() => {
        if (search.trim().length < 2) { setProducts([]); return undefined; }
        const timeout = window.setTimeout(async () => {
            try {
                const { data } = await axios.get("/api/admin/customer-invoices/products", { params: { search: search.trim() } });
                setProducts(data.data || []);
            } catch { setProducts([]); }
        }, 250);
        return () => window.clearTimeout(timeout);
    }, [search]);

    const selectedCustomer = customers.find((customer) => customer.encrypted_id === form.customer_encrypted_id);
    const filteredOrders = orders.filter((order) => order.customer_code === selectedCustomer?.code);
    const totals = useMemo(() => form.items.reduce((total, item) => {
        const subtotal = Number(item.quantity || 0) * Number(item.unit_price || 0);
        const discount = Number(item.discount_amount || 0);
        total.subtotal += subtotal;
        total.discount += discount;
        total.tax += Math.round((subtotal - discount) * Number(item.tax_rate || 0)) / 100;
        return total;
    }, { subtotal: 0, discount: 0, tax: 0 }), [form.items]);
    totals.total = totals.subtotal - totals.discount + totals.tax + Number(form.shipping_amount || 0);

    function updateHeader(event) {
        const { name, value } = event.target;
        if (name === "sales_order_encrypted_id") { void selectSalesOrder(value); return; }
        setForm((current) => ({ ...current, [name]: value, ...(name === "customer_encrypted_id" ? {
            sales_order_encrypted_id: "",
            currency: customers.find((customer) => customer.encrypted_id === value)?.currency || current.currency,
            items: current.items.map((item) => ({ ...item, sales_order_item_encrypted_id: "" })),
        } : {}) }));
    }

    async function selectSalesOrder(orderEncryptedId) {
        const selectedOrder = orders.find((order) => order.encrypted_id === orderEncryptedId);
        if (!selectedOrder) {
            setForm((current) => ({ ...current, sales_order_encrypted_id: "", items: current.items.map((item) => ({ ...item, sales_order_item_encrypted_id: "" })) }));
            return;
        }
        setLoadingOrderItems(true);
        setError("");
        try {
            const { data } = await axios.get("/api/admin/customer-invoices/sales-order-items", { params: { sales_order_encrypted_id: orderEncryptedId } });
            setForm((current) => ({ ...current, sales_order_encrypted_id: orderEncryptedId, currency: selectedOrder.currency || current.currency, items: data.data.map((item) => ({ ...blankItem(), ...item, sales_order_item_encrypted_id: item.encrypted_id, product_units: item.product_units || [] })) }));
        } catch (failure) {
            setError(failure.response?.data?.message || "Impossible de charger les lignes de la commande client.");
        } finally { setLoadingOrderItems(false); }
    }

    function updateItem(index, name, value) {
        setForm((current) => ({ ...current, items: current.items.map((item, itemIndex) => itemIndex === index ? { ...item, [name]: value } : item) }));
    }

    function chooseProduct(index, product) {
        const unit = product.units?.[0];
        setForm((current) => ({ ...current, items: current.items.map((item, itemIndex) => itemIndex === index ? { ...item, sales_order_item_encrypted_id: "", product_encrypted_id: product.encrypted_id, product_unit_encrypted_id: unit?.encrypted_id || "", product_units: product.units || [], product_name: product.name, item_reference: product.reference, description: product.name, document_unit: unit?.name || "", unit_price: unit?.price || "0" } : item) }));
        setSearch(""); setProducts([]); setSearchingRow(null);
    }

    async function submit(event) {
        event.preventDefault(); setSaving(true); setError(""); setErrors({});
        const payload = { ...form, items: form.items.map(({ product_units, ...item }) => item) };
        try {
            const { data } = encryptedId
                ? await axios.put("/api/admin/customer-invoices", { ...payload, encrypted_id: encryptedId })
                : await axios.post("/api/admin/customer-invoices", payload);
            navigate("/admin/sales/invoices", { state: { successMessage: data.message } });
        } catch (failure) {
            setError(failure.response?.data?.message || "La facture n’a pas pu être enregistrée.");
            setErrors(failure.response?.data?.errors || {});
        } finally { setSaving(false); }
    }

    if (loading) return <p className="rounded-xl bg-white p-6 text-sm text-slate-500 shadow-sm">Chargement du formulaire…</p>;
    if (error && !customers.length) return <p role="alert" className="rounded-xl bg-rose-50 p-4 text-sm text-rose-800">{error}</p>;

    return <div className="space-y-6">
        <header className="space-y-3"><nav aria-label="Fil d’Ariane"><ol className="flex flex-wrap items-center gap-2 text-sm"><li><Link to="/admin/sales/dashboard" className="font-medium text-slate-500 hover:text-emerald-800">Ventes & clients</Link></li><li aria-hidden="true" className="text-slate-300">/</li><li><Link to="/admin/sales/invoices" className="font-medium text-slate-500 hover:text-emerald-800">Factures clients</Link></li><li aria-hidden="true" className="text-slate-300">/</li><li aria-current="page" className="font-semibold text-slate-900">{encryptedId ? "Modifier la facture" : "Nouvelle facture"}</li></ol></nav><h1 className="text-2xl font-semibold tracking-tight text-slate-950">{encryptedId ? "Modifier la facture client" : "Nouvelle facture client"}</h1><p className="text-sm text-slate-500">Les montants sont calculés à partir des lignes et enregistrés en brouillon.</p></header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
        <form onSubmit={submit} className="space-y-5">
            <section className="grid gap-4 rounded-2xl bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-3">
                <Field name="customer_encrypted_id" label="Client *" value={form.customer_encrypted_id} onChange={updateHeader} error={errors.customer_encrypted_id?.[0]} required><option value="">Sélectionner un client</option>{customers.map((customer) => <option key={customer.encrypted_id} value={customer.encrypted_id}>{customer.code} · {customer.name}</option>)}</Field>
                <Field name="sales_order_encrypted_id" label="Commande client liée" value={form.sales_order_encrypted_id} onChange={updateHeader} error={errors.sales_order_encrypted_id?.[0]}><option value="">Aucune commande client</option>{filteredOrders.map((order) => <option key={order.encrypted_id} value={order.encrypted_id}>{order.reference}</option>)}</Field>
                <Field name="invoice_number" label="Numéro de facture client *" value={form.invoice_number} onChange={updateHeader} error={errors.invoice_number?.[0]} required />
                <Field name="invoice_date" type="date" label="Date de facture *" value={form.invoice_date} onChange={updateHeader} error={errors.invoice_date?.[0]} required />
                <Field name="due_date" type="date" label="Date d’échéance" value={form.due_date} onChange={updateHeader} error={errors.due_date?.[0]} min={form.invoice_date} />
                <Field name="currency" label="Devise *" value={form.currency} onChange={updateHeader} error={errors.currency?.[0]} required maxLength={3} />
                {selectedCustomer && <p className="self-center text-sm text-slate-500">Devise habituelle : <strong className="text-slate-800">{selectedCustomer.currency}</strong></p>}
                <Field name="shipping_amount" type="number" label="Frais de livraison" value={form.shipping_amount} onChange={updateHeader} error={errors.shipping_amount?.[0]} min="0" step="0.01" />
                <label className="block space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2 lg:col-span-3">Adresse de facturation<textarea name="billing_address" value={form.billing_address} onChange={updateHeader} rows={2} placeholder={selectedCustomer?.name || "Adresse de facturation"} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />{errors.billing_address?.[0] && <span className="block text-xs text-rose-700">{errors.billing_address[0]}</span>}</label>
            </section>
            <section className="space-y-4 rounded-2xl bg-white p-5 shadow-sm">
                <div className="flex flex-wrap items-start justify-between gap-3"><div><h2 className="font-semibold text-slate-900">Produits facturés</h2><p className="mt-1 text-sm text-slate-500">{loadingOrderItems ? "Chargement des lignes de commande…" : form.sales_order_encrypted_id ? "Les lignes commandées sont chargées. Vérifiez les quantités et prix de la facture." : "Recherchez un produit ou ajoutez une ligne libre."}</p></div><button type="button" onClick={() => setForm((current) => ({ ...current, items: [...current.items, blankItem()] }))} className="rounded-lg border border-emerald-800 px-3 py-2 text-sm font-semibold text-emerald-800">Ajouter une ligne</button></div>
                {form.items.map((item, index) => {
                    const lineSubtotal = Number(item.quantity || 0) * Number(item.unit_price || 0);
                    const lineDiscount = Number(item.discount_amount || 0);
                    const lineTax = Math.round((lineSubtotal - lineDiscount) * Number(item.tax_rate || 0)) / 100;
                    const lineTotal = lineSubtotal - lineDiscount + lineTax;
                    return <article key={index} className="space-y-3 rounded-xl bg-slate-50/70 p-4">
                        <div className="flex items-center justify-between"><h3 className="font-semibold text-slate-900">Ligne {index + 1}</h3>{form.items.length > 1 && <button type="button" onClick={() => setForm((current) => ({ ...current, items: current.items.filter((_, itemIndex) => itemIndex !== index) }))} className="text-sm font-medium text-rose-700 hover:underline">Supprimer</button>}</div>
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div className="relative"><label className="block space-y-1.5 text-sm font-medium text-slate-700">Rechercher un produit<input type="search" value={searchingRow === index ? search : item.product_name} onFocus={() => { setSearchingRow(index); setSearch(item.product_name || ""); }} onChange={(event) => { setSearchingRow(index); setSearch(event.target.value); }} placeholder="Nom ou référence" className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" /></label>{searchingRow === index && products.length > 0 && <div className="absolute z-30 mt-1 max-h-56 w-full overflow-y-auto rounded-xl bg-white shadow-xl">{products.map((product) => <button type="button" key={product.encrypted_id} onClick={() => chooseProduct(index, product)} className="block w-full border-b border-slate-100 px-3 py-2 text-left text-sm hover:bg-emerald-50"><span className="font-semibold text-slate-900">{product.name}</span><span className="ml-2 text-slate-500">{product.reference}</span></button>)}</div>}</div>
                            <Field label="Unité" value={item.product_unit_encrypted_id} onChange={(event) => { const unit = item.product_units?.find((row) => row.encrypted_id === event.target.value); setForm((current) => ({ ...current, items: current.items.map((row, rowIndex) => rowIndex === index ? { ...row, product_unit_encrypted_id: event.target.value, document_unit: unit?.name || row.document_unit, unit_price: unit?.price ?? row.unit_price } : row) })); }} error={errors[`items.${index}.product_unit_encrypted_id`]?.[0]}><option value="">Unité libre</option>{(item.product_units || []).map((unit) => <option key={unit.encrypted_id} value={unit.encrypted_id}>{unit.name} (×{unit.conversion_factor})</option>)}</Field>
                            <Field label="Désignation *" value={item.description} onChange={(event) => updateItem(index, "description", event.target.value)} error={errors[`items.${index}.description`]?.[0]} required />
                            <Field type="number" min="0.000001" step="0.000001" label="Quantité facturée *" value={item.quantity} onChange={(event) => updateItem(index, "quantity", event.target.value)} error={errors[`items.${index}.quantity`]?.[0]} required />
                            <Field type="number" min="0" step="0.01" label="Prix unitaire HT *" value={item.unit_price} onChange={(event) => updateItem(index, "unit_price", event.target.value)} error={errors[`items.${index}.unit_price`]?.[0]} required />
                            <div className="self-end rounded-lg bg-white px-3 py-2 text-sm text-slate-600">Sous-total : <strong>{formatMoney(lineSubtotal, form.currency)}</strong></div>
                            <Field type="number" min="0" step="0.01" label="Remise" value={item.discount_amount} onChange={(event) => updateItem(index, "discount_amount", event.target.value)} error={errors[`items.${index}.discount_amount`]?.[0]} />
                            <Field type="number" min="0" max="100" step="0.01" label="Taux de taxe (%)" value={item.tax_rate} onChange={(event) => updateItem(index, "tax_rate", event.target.value)} error={errors[`items.${index}.tax_rate`]?.[0]} />
                            <div className="self-end rounded-lg bg-white px-3 py-2 text-sm text-slate-600">Taxe : <strong>{formatMoney(lineTax, form.currency)}</strong><span className="ml-3">Total : <strong className="text-slate-900">{formatMoney(lineTotal, form.currency)}</strong></span></div>
                        </div>
                    </article>;
                })}
                {errors.items?.[0] && <p role="alert" className="text-sm text-rose-700">{errors.items[0]}</p>}
                <div className="ml-auto max-w-sm space-y-2 rounded-xl bg-slate-50 p-4 text-sm"><SummaryLine label="Sous-total" value={totals.subtotal} currency={form.currency} /><SummaryLine label="Remises" value={totals.discount} currency={form.currency} /><SummaryLine label="Taxes" value={totals.tax} currency={form.currency} /><SummaryLine label="Frais de livraison" value={Number(form.shipping_amount || 0)} currency={form.currency} /><SummaryLine label="Total TTC" value={totals.total} currency={form.currency} strong /></div>
            </section>
            <section className="rounded-2xl bg-white p-5 shadow-sm"><label className="block space-y-1.5 text-sm font-medium text-slate-700">Notes<textarea name="notes" value={form.notes} onChange={updateHeader} rows={2} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />{errors.notes?.[0] && <span className="block text-xs text-rose-700">{errors.notes[0]}</span>}</label></section>
            <footer className="flex flex-wrap justify-end gap-3"><button type="submit" disabled={saving} className="rounded-xl bg-emerald-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-50">{saving ? "Enregistrement…" : "Enregistrer le brouillon"}</button></footer>
        </form>
    </div>;
}

function Field({ name, label, value, onChange, error, type = "text", children, ...props }) {
    return <label className="block space-y-1.5 text-sm font-medium text-slate-700">{label}{children ? <select name={name} value={value ?? ""} onChange={onChange} {...props} className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10">{children}</select> : <input name={name} type={type} value={value ?? ""} onChange={onChange} {...props} className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />}{error && <span className="block text-xs text-rose-700">{error}</span>}</label>;
}

function SummaryLine({ label, value, currency, strong = false }) {
    return <div className={`flex justify-between ${strong ? "border-t border-slate-200 pt-2 text-base font-bold text-slate-950" : "text-slate-600"}`}><span>{label}</span><span>{formatMoney(value, currency)}</span></div>;
}

function formatMoney(value, currency) {
    return new Intl.NumberFormat("fr-FR", { style: "currency", currency: currency || "MGA", maximumFractionDigits: 2 }).format(Number(value || 0));
}
