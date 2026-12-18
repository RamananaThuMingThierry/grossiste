import React, { useEffect, useMemo, useState } from "react";
import axios from "axios";
import { Link, useNavigate, useSearchParams } from "react-router-dom";

const today = new Date().toISOString().slice(0, 10);
const blankItem = () => ({ purchase_order_item_encrypted_id: "", product_name: "", document_unit: "", description: "", accounting_reference: "", quantity: "1", unit_price: "0", discount_amount: "0", tax_rate: "0", notes: "" });
const blankForm = () => ({ supplier_encrypted_id: "", purchase_order_encrypted_id: "", invoice_number: "", invoice_date: today, due_date: "", currency: "MGA", notes: "", items: [blankItem()] });

export function SupplierInvoiceFormPage() {
    const [searchParams] = useSearchParams();
    const navigate = useNavigate();
    const encryptedId = searchParams.get("encrypted_id");
    const [form, setForm] = useState(blankForm);
    const [suppliers, setSuppliers] = useState([]);
    const [orders, setOrders] = useState([]);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [loadingOrderItems, setLoadingOrderItems] = useState(false);
    const [error, setError] = useState("");
    const [errors, setErrors] = useState({});

    useEffect(() => {
        let active = true;
        async function load() {
            try {
                const optionsResponse = await axios.get("/api/admin/supplier-invoices/options");
                if (!active) return;
                const supplierOptions = optionsResponse.data.suppliers;
                const purchaseOrderOptions = optionsResponse.data.purchase_orders;
                setSuppliers(supplierOptions);
                setOrders(purchaseOrderOptions);
                if (encryptedId) {
                    const { data } = await axios.get("/api/admin/supplier-invoices/details", { params: { encrypted_id: encryptedId } });
                    if (!active) return;
                    const invoice = data.supplier_invoice;
                    const selectedSupplier = supplierOptions.find((supplier) => supplier.code === invoice.supplier?.code);
                    const selectedOrder = purchaseOrderOptions.find((order) => order.reference === invoice.purchase_order?.reference);
                    let invoiceItems = invoice.items.map((item) => ({
                        purchase_order_item_encrypted_id: item.purchase_order_item_encrypted_id ?? "",
                        product_name: item.product_name ?? "",
                        document_unit: "",
                        description: item.description,
                        accounting_reference: item.accounting_reference ?? "",
                        quantity: item.quantity,
                        unit_price: item.unit_price,
                        discount_amount: item.discount_amount,
                        tax_rate: item.tax_rate,
                        notes: item.notes ?? "",
                    }));

                    if (selectedOrder && invoiceItems.every((item) => !item.purchase_order_item_encrypted_id)) {
                        const { data: orderItemsResponse } = await axios.get("/api/admin/supplier-invoices/purchase-order-items", {
                            params: { purchase_order_encrypted_id: selectedOrder.encrypted_id },
                        });
                        invoiceItems = orderItemsResponse.data.map((item) => invoiceItemFromPurchaseOrder(item));
                    }

                    setForm({
                        supplier_encrypted_id: selectedSupplier?.encrypted_id ?? "",
                        purchase_order_encrypted_id: selectedOrder?.encrypted_id ?? "",
                        invoice_number: invoice.invoice_number,
                        invoice_date: invoice.invoice_date,
                        due_date: invoice.due_date ?? "",
                        currency: invoice.currency,
                        notes: invoice.notes ?? "",
                        items: invoiceItems,
                    });
                }
            } catch (loadError) {
                if (active) setError(loadError.response?.data?.message || "Impossible de charger le formulaire de facture.");
            } finally {
                if (active) setLoading(false);
            }
        }
        load();
        return () => { active = false; };
    }, [encryptedId]);

    const selectedSupplier = suppliers.find((supplier) => supplier.encrypted_id === form.supplier_encrypted_id);
    const filteredOrders = orders.filter((order) => order.supplier_code === selectedSupplier?.code);
    const totals = useMemo(() => form.items.reduce((total, item) => {
        const subtotal = Number(item.quantity || 0) * Number(item.unit_price || 0);
        const discount = Number(item.discount_amount || 0);
        const tax = Math.round((subtotal - discount) * Number(item.tax_rate || 0)) / 100;
        total.subtotal += subtotal;
        total.discount += discount;
        total.tax += tax;
        return total;
    }, { subtotal: 0, discount: 0, tax: 0 }), [form.items]);
    totals.total = totals.subtotal - totals.discount + totals.tax;

    function updateHeader(event) {
        const { name, value } = event.target;
        if (name === "purchase_order_encrypted_id") {
            void selectPurchaseOrder(value);
            return;
        }

        setForm((current) => ({ ...current, [name]: value, ...(name === "supplier_encrypted_id" ? {
            purchase_order_encrypted_id: "",
            currency: suppliers.find((supplier) => supplier.encrypted_id === value)?.currency || current.currency,
            items: current.items.map((item) => ({ ...item, purchase_order_item_encrypted_id: "", product_name: "", document_unit: "" })),
        } : {}) }));
    }

    async function selectPurchaseOrder(purchaseOrderEncryptedId) {
        const selectedOrder = orders.find((order) => order.encrypted_id === purchaseOrderEncryptedId);
        if (!selectedOrder) {
            setForm((current) => ({
                ...current,
                purchase_order_encrypted_id: "",
                items: current.items.map((item) => ({ ...item, purchase_order_item_encrypted_id: "", product_name: "", document_unit: "" })),
            }));
            return;
        }

        setLoadingOrderItems(true);
        setError("");
        try {
            const { data } = await axios.get("/api/admin/supplier-invoices/purchase-order-items", {
                params: { purchase_order_encrypted_id: purchaseOrderEncryptedId },
            });
            setForm((current) => ({
                ...current,
                supplier_encrypted_id: suppliers.find((supplier) => supplier.code === selectedOrder.supplier_code)?.encrypted_id ?? current.supplier_encrypted_id,
                purchase_order_encrypted_id: purchaseOrderEncryptedId,
                currency: selectedOrder.currency || current.currency,
                items: data.data.map((item) => invoiceItemFromPurchaseOrder(item)),
            }));
        } catch (loadError) {
            setError(loadError.response?.data?.message || "Impossible de charger les produits commandés.");
        } finally {
            setLoadingOrderItems(false);
        }
    }

    function updateItem(index, field, value) {
        setForm((current) => ({ ...current, items: current.items.map((item, itemIndex) => itemIndex === index ? { ...item, [field]: value } : item) }));
    }

    async function submit(event) {
        event.preventDefault();
        setSaving(true);
        setError("");
        setErrors({});
        try {
            const payload = { ...form, encrypted_id: encryptedId || undefined, purchase_order_encrypted_id: form.purchase_order_encrypted_id || null };
            const { data } = encryptedId
                ? await axios.put("/api/admin/supplier-invoices", payload)
                : await axios.post("/api/admin/supplier-invoices", payload);
            navigate("/admin/purchases/invoices", { state: { successMessage: data.message } });
        } catch (saveError) {
            setError(saveError.response?.data?.message || "La facture n’a pas pu être enregistrée.");
            setErrors(saveError.response?.data?.errors || {});
        } finally {
            setSaving(false);
        }
    }

    if (loading) return <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement du formulaire…</p>;
    if (error && !suppliers.length) return <p role="alert" className="rounded-xl bg-rose-50 p-4 text-sm text-rose-800">{error}</p>;

    return <div className="space-y-6">
        <header><p className="text-sm font-semibold text-emerald-800">Achats & fournisseurs</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">{encryptedId ? "Modifier la facture fournisseur" : "Nouvelle facture fournisseur"}</h1><p className="mt-1 text-sm text-slate-500">Les montants sont calculés à partir des lignes et enregistrés en brouillon.</p></header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
        <form onSubmit={submit} className="space-y-5">
            <section className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-3">
                <Field name="supplier_encrypted_id" label="Fournisseur *" value={form.supplier_encrypted_id} onChange={updateHeader} error={errors.supplier_encrypted_id?.[0]} required><option value="">Sélectionner un fournisseur</option>{suppliers.map((supplier) => <option key={supplier.encrypted_id} value={supplier.encrypted_id}>{supplier.code} · {supplier.name}</option>)}</Field>
                <Field name="purchase_order_encrypted_id" label="Bon de commande lié" value={form.purchase_order_encrypted_id} onChange={updateHeader} error={errors.purchase_order_encrypted_id?.[0]}><option value="">Aucun bon de commande</option>{filteredOrders.map((order) => <option key={order.encrypted_id} value={order.encrypted_id}>{order.reference}</option>)}</Field>
                <Field name="invoice_number" label="Numéro de facture fournisseur *" value={form.invoice_number} onChange={updateHeader} error={errors.invoice_number?.[0]} required />
                <Field name="invoice_date" type="date" label="Date de facture *" value={form.invoice_date} onChange={updateHeader} error={errors.invoice_date?.[0]} required />
                <Field name="due_date" type="date" label="Date d’échéance" value={form.due_date} onChange={updateHeader} error={errors.due_date?.[0]} />
                <Field name="currency" label="Devise *" value={form.currency} onChange={updateHeader} error={errors.currency?.[0]} required maxLength={3} />
                {selectedSupplier && <p className="self-center text-sm text-slate-500">Devise habituelle : <strong className="text-slate-800">{selectedSupplier.currency}</strong></p>}
                <label className="block space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2 lg:col-span-3">Notes<textarea name="notes" value={form.notes} onChange={updateHeader} rows={2} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />{errors.notes?.[0] && <span className="block text-xs text-rose-700">{errors.notes[0]}</span>}</label>
            </section>
            <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div className="flex flex-wrap items-start justify-between gap-3"><div><h2 className="font-semibold text-slate-900">Produits facturés</h2><p className="mt-1 text-sm text-slate-500">{loadingOrderItems ? "Chargement des produits commandés…" : form.purchase_order_encrypted_id ? "Les produits commandés sont préchargés. Ajustez les quantités et prix selon la facture reçue." : "Choisissez un bon de commande pour précharger ses produits, ou ajoutez une ligne libre."}</p></div><button type="button" onClick={() => setForm((current) => ({ ...current, items: [...current.items, blankItem()] }))} className="rounded-lg border border-emerald-800 px-3 py-2 text-sm font-semibold text-emerald-800">Ajouter une ligne</button></div>
                {form.items.map((item, index) => {
                    const lineSubtotal = Number(item.quantity || 0) * Number(item.unit_price || 0);
                    const lineDiscount = Number(item.discount_amount || 0);
                    const lineTax = Math.round((lineSubtotal - lineDiscount) * Number(item.tax_rate || 0)) / 100;
                    const lineTotal = lineSubtotal - lineDiscount + lineTax;
                    return <article key={index} className="space-y-3 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <div className="flex items-center justify-between"><h3 className="font-semibold text-slate-900">Ligne {index + 1}</h3>{form.items.length > 1 && <button type="button" onClick={() => setForm((current) => ({ ...current, items: current.items.filter((_, itemIndex) => itemIndex !== index) }))} className="text-sm font-medium text-rose-700 hover:underline">Supprimer</button>}</div>
                        {item.product_name && <p className="text-xs font-medium text-emerald-800">Produit commandé : {item.product_name}{item.document_unit ? ` · ${item.document_unit}` : ""}</p>}
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"><Field label="Désignation *" value={item.description} onChange={(event) => updateItem(index, "description", event.target.value)} error={errors[`items.${index}.description`]?.[0]} required /><Field label="Référence comptable" value={item.accounting_reference} onChange={(event) => updateItem(index, "accounting_reference", event.target.value)} error={errors[`items.${index}.accounting_reference`]?.[0]} /><Field type="number" min="0.000001" step="0.000001" label="Quantité facturée *" value={item.quantity} onChange={(event) => updateItem(index, "quantity", event.target.value)} error={errors[`items.${index}.quantity`]?.[0]} required /><Field type="number" min="0" step="0.01" label="Prix unitaire HT *" value={item.unit_price} onChange={(event) => updateItem(index, "unit_price", event.target.value)} error={errors[`items.${index}.unit_price`]?.[0]} required /><div className="self-end rounded-lg bg-white px-3 py-2 text-sm text-slate-600">Sous-total : <strong>{money(lineSubtotal, form.currency)}</strong></div><Field type="number" min="0" step="0.01" label="Remise" value={item.discount_amount} onChange={(event) => updateItem(index, "discount_amount", event.target.value)} error={errors[`items.${index}.discount_amount`]?.[0]} /><Field type="number" min="0" max="100" step="0.01" label="Taux de taxe (%)" value={item.tax_rate} onChange={(event) => updateItem(index, "tax_rate", event.target.value)} error={errors[`items.${index}.tax_rate`]?.[0]} /><div className="self-end rounded-lg bg-white px-3 py-2 text-sm text-slate-600">Taxe : <strong>{money(lineTax, form.currency)}</strong><span className="ml-3">Total : <strong className="text-slate-900">{money(lineTotal, form.currency)}</strong></span></div></div>
                    </article>;
                })}
                {errors.items?.[0] && <p role="alert" className="text-sm text-rose-700">{errors.items[0]}</p>}
                <div className="ml-auto max-w-sm space-y-2 rounded-xl bg-slate-50 p-4 text-sm"><SummaryLine label="Sous-total" value={totals.subtotal} currency={form.currency} /><SummaryLine label="Remises" value={totals.discount} currency={form.currency} /><SummaryLine label="Taxes" value={totals.tax} currency={form.currency} /><SummaryLine label="Total TTC" value={totals.total} currency={form.currency} strong /></div>
            </section>
            <footer className="flex flex-wrap justify-end gap-3"><Link to="/admin/purchases/invoices" className="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Retour</Link><button type="submit" disabled={saving} className="rounded-xl bg-emerald-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-50">{saving ? "Enregistrement…" : "Enregistrer le brouillon"}</button></footer>
        </form>
    </div>;
}

function Field({ name, label, value, onChange, error, type = "text", children, ...props }) { return <label className="block space-y-1.5 text-sm font-medium text-slate-700">{label}{children ? <select name={name} value={value ?? ""} onChange={onChange} {...props} className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10">{children}</select> : <input name={name} type={type} value={value ?? ""} onChange={onChange} {...props} className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />}{error && <span className="block text-xs text-rose-700">{error}</span>}</label>; }
function SummaryLine({ label, value, currency, strong = false }) { return <div className={`flex justify-between ${strong ? "border-t border-slate-200 pt-2 text-base font-bold text-slate-950" : "text-slate-600"}`}><span>{label}</span><span>{money(value, currency)}</span></div>; }
function invoiceItemFromPurchaseOrder(item) {
    return {
        purchase_order_item_encrypted_id: item.encrypted_id,
        product_name: item.product_name,
        document_unit: item.document_unit,
        description: item.description || item.product_name,
        accounting_reference: item.product_reference || "",
        quantity: item.ordered_quantity,
        unit_price: item.unit_price,
        discount_amount: "0",
        tax_rate: "0",
        notes: "",
    };
}
function money(value, currency) { try { return new Intl.NumberFormat("fr-FR", { style: "currency", currency: currency || "MGA", maximumFractionDigits: 2 }).format(Number(value || 0)); } catch { return `${Number(value || 0).toFixed(2)} ${currency}`; } }
