import React, { useEffect, useMemo, useState } from "react";
import axios from "axios";
import { Link, useNavigate, useSearchParams } from "react-router-dom";

const emptyForm = () => ({ supplier_encrypted_id: "", supplier_invoice_encrypted_id: "", supplier_return_encrypted_id: "", credit_note_number: "", credit_note_date: new Date().toISOString().slice(0, 10), currency: "MGA", reason: "", items: [blankItem()] });
const blankItem = () => ({ supplier_invoice_item_encrypted_id: "", description: "", subtotal: "", tax_amount: "0", reason: "" });

export function SupplierCreditNoteFormPage() {
    const [params] = useSearchParams();
    const encryptedId = params.get("encrypted_id");
    const navigate = useNavigate();
    const [options, setOptions] = useState({ suppliers: [], invoices: [], returns: [] });
    const [form, setForm] = useState(emptyForm);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [editing, setEditing] = useState(false);
    const [error, setError] = useState("");
    const [errors, setErrors] = useState({});

    useEffect(() => {
        let active = true;
        async function load() {
            setLoading(true);
            try {
                const optionsResponse = await axios.get("/api/admin/supplier-credit-notes/options");
                if (!active) return;
                setOptions(optionsResponse.data);
                if (encryptedId) {
                    const detailResponse = await axios.get("/api/admin/supplier-credit-notes/details", { params: { encrypted_id: encryptedId } });
                    if (!active) return;
                    const item = detailResponse.data.supplier_credit_note;
                    const linkedInvoice = optionsResponse.data.invoices.find((invoice) => invoice.invoice_number === item.supplier_invoice?.invoice_number || invoice.reference === item.supplier_invoice?.reference) || null;
                    const linkedReturn = optionsResponse.data.returns.find((supplierReturn) => supplierReturn.reference === item.supplier_return?.reference) || null;
                    const linkedSupplier = optionsResponse.data.suppliers.find((supplier) => supplier.code === item.supplier?.code) || null;
                    const selectedSupplierToken = linkedInvoice?.supplier_encrypted_id || linkedReturn?.supplier_encrypted_id || linkedSupplier?.encrypted_id || "";
                    setEditing(true);
                    setForm({
                        supplier_encrypted_id: selectedSupplierToken,
                        supplier_invoice_encrypted_id: linkedInvoice?.encrypted_id || "",
                        supplier_return_encrypted_id: linkedReturn?.encrypted_id || "",
                        credit_note_number: item.credit_note_number,
                        credit_note_date: item.credit_note_date,
                        currency: item.currency,
                        reason: item.reason || "",
                        items: item.items.map((line) => {
                            const linkedItem = linkedInvoice?.items.find((invoiceItem) => (
                                line.supplier_invoice_item_accounting_reference
                                    ? invoiceItem.accounting_reference === line.supplier_invoice_item_accounting_reference
                                    : invoiceItem.description === line.supplier_invoice_item_description
                            ));

                            return {
                            supplier_invoice_item_encrypted_id: linkedItem?.encrypted_id || "",
                            description: line.description,
                            subtotal: line.subtotal,
                            tax_amount: line.tax_amount,
                            reason: line.reason || "",
                            };
                        }),
                    });
                }
            } catch (failure) {
                if (active) setError(failure.response?.data?.message || "Impossible de charger les données des avoirs.");
            } finally {
                if (active) setLoading(false);
            }
        }
        load();
        return () => { active = false; };
    }, [encryptedId]);

    const selectedInvoice = options.invoices.find((invoice) => invoice.encrypted_id === form.supplier_invoice_encrypted_id) || null;
    const selectedSupplier = options.suppliers.find((supplier) => supplier.encrypted_id === form.supplier_encrypted_id) || null;
    const supplierInvoices = options.invoices.filter((invoice) => invoice.supplier_encrypted_id === form.supplier_encrypted_id);
    const supplierReturns = options.returns.filter((supplierReturn) => supplierReturn.supplier_encrypted_id === form.supplier_encrypted_id);
    const total = useMemo(() => form.items.reduce((sum, item) => sum + Number(item.subtotal || 0) + Number(item.tax_amount || 0), 0), [form.items]);

    function updateItem(index, changes) {
        setForm((current) => ({ ...current, items: current.items.map((item, itemIndex) => itemIndex === index ? { ...item, ...changes } : item) }));
    }

    function selectInvoice(encryptedInvoiceId) {
        const invoice = options.invoices.find((candidate) => candidate.encrypted_id === encryptedInvoiceId) || null;
        setForm((current) => ({ ...current, supplier_invoice_encrypted_id: encryptedInvoiceId, currency: invoice?.currency || selectedSupplier?.currency || current.currency }));
    }

    function selectInvoiceItem(index, encryptedInvoiceItemId) {
        const invoiceItem = selectedInvoice?.items.find((item) => item.encrypted_id === encryptedInvoiceItemId);
        updateItem(index, {
            supplier_invoice_item_encrypted_id: encryptedInvoiceItemId,
            description: invoiceItem?.description || form.items[index].description,
        });
    }

    function updateSupplier(encryptedSupplierId) {
        const supplier = options.suppliers.find((item) => item.encrypted_id === encryptedSupplierId);
        setForm((current) => ({
            ...current,
            supplier_encrypted_id: encryptedSupplierId,
            supplier_invoice_encrypted_id: "",
            supplier_return_encrypted_id: "",
            currency: supplier?.currency || "MGA",
            items: current.items.map((item) => ({ ...item, supplier_invoice_item_encrypted_id: "" })),
        }));
    }

    function selectReturn(encryptedReturnId) {
        const supplierReturn = options.returns.find((item) => item.encrypted_id === encryptedReturnId);
        setForm((current) => ({ ...current, supplier_return_encrypted_id: encryptedReturnId, currency: selectedInvoice?.currency || supplierReturn?.currency || current.currency }));
    }

    async function save(event) {
        event.preventDefault();
        setSaving(true);
        setError("");
        setErrors({});
        try {
            const payload = { ...form };
            if (editing) payload.encrypted_id = encryptedId;
            const response = await (editing ? axios.put("/api/admin/supplier-credit-notes", payload) : axios.post("/api/admin/supplier-credit-notes", payload));
            navigate("/admin/purchases/credit-notes", { state: { successMessage: response.data.message } });
        } catch (failure) {
            setErrors(failure.response?.data?.errors || {});
            setError(failure.response?.data?.message || "L’avoir n’a pas pu être enregistré.");
        } finally {
            setSaving(false);
        }
    }

    if (loading) return <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement du formulaire…</p>;

    return <div className="space-y-6">
        <nav className="text-sm text-slate-500"><Link to="/admin/purchases/credit-notes" className="hover:text-emerald-800">Avoirs fournisseurs</Link><span className="mx-2">/</span><span>{editing ? "Modifier le brouillon" : "Nouvel avoir"}</span></nav>
        <header><p className="text-sm font-semibold text-emerald-800">Achats & fournisseurs</p><h1 className="mt-1 text-2xl font-semibold">{editing ? "Modifier l’avoir fournisseur" : "Nouvel avoir fournisseur"}</h1><p className="mt-1 text-sm text-slate-500">Un avoir validé diminue le solde restant à payer de la facture liée.</p></header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
        <form onSubmit={save} className="space-y-6">
            <section className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-3">
                <Field label="Fournisseur *" error={errors.supplier_encrypted_id?.[0]}><select required disabled={editing} value={form.supplier_encrypted_id} onChange={(event) => updateSupplier(event.target.value)} className="control"><option value="">Sélectionner un fournisseur</option>{options.suppliers.map((supplier) => <option key={supplier.encrypted_id} value={supplier.encrypted_id}>{supplier.name}</option>)}</select></Field>
                <Field label="Facture liée"><select disabled={!form.supplier_encrypted_id || editing} value={form.supplier_invoice_encrypted_id} onChange={(event) => selectInvoice(event.target.value)} className="control"><option value="">Aucune facture</option>{supplierInvoices.map((invoice) => <option key={invoice.encrypted_id} value={invoice.encrypted_id}>{invoice.invoice_number} · solde {formatMoney(invoice.remaining_amount, invoice.currency)}</option>)}</select>{supplierInvoices.length === 0 && form.supplier_encrypted_id && <span className="text-xs text-amber-700">Aucune facture validée disponible pour ce fournisseur.</span>}</Field>
                <Field label="Retour lié"><select disabled={!form.supplier_encrypted_id || editing} value={form.supplier_return_encrypted_id} onChange={(event) => selectReturn(event.target.value)} className="control"><option value="">Aucun retour</option>{supplierReturns.map((supplierReturn) => <option key={supplierReturn.encrypted_id} value={supplierReturn.encrypted_id}>{supplierReturn.reference} · {supplierReturn.goods_receipt_reference}</option>)}</select></Field>
                <Field label="Numéro d’avoir *" error={errors.credit_note_number?.[0]}><input required maxLength={100} value={form.credit_note_number} onChange={(event) => setForm((current) => ({ ...current, credit_note_number: event.target.value }))} className="control" /></Field>
                <Field label="Date de l’avoir *" error={errors.credit_note_date?.[0]}><input required type="date" value={form.credit_note_date} onChange={(event) => setForm((current) => ({ ...current, credit_note_date: event.target.value }))} className="control" /></Field>
                <Field label="Devise *" error={errors.currency?.[0]}><input required maxLength={3} disabled={Boolean(selectedInvoice)} value={form.currency} onChange={(event) => setForm((current) => ({ ...current, currency: event.target.value.toUpperCase() }))} className="control disabled:bg-slate-100" /></Field>
                <Field label="Motif général *" error={errors.reason?.[0]} wide><textarea required rows={3} value={form.reason} onChange={(event) => setForm((current) => ({ ...current, reason: event.target.value }))} className="control h-auto py-2" placeholder="Décrivez la raison de l’avoir" /></Field>
            </section>

            <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div className="flex flex-wrap items-center justify-between gap-3"><div><h2 className="text-lg font-semibold">Lignes de l’avoir</h2><p className="text-sm text-slate-500">Les montants TTC sont calculés par ligne à partir du montant HT et de la taxe.</p></div><button type="button" onClick={() => setForm((current) => ({ ...current, items: [...current.items, blankItem()] }))} className="rounded-lg border border-emerald-200 px-3 py-2 text-sm font-semibold text-emerald-800">Ajouter une ligne</button></div>
                {errors.items?.[0] && <FieldError>{errors.items[0]}</FieldError>}
                <div className="space-y-3">{form.items.map((item, index) => <article key={index} className="grid gap-3 rounded-xl border border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-5">
                    <Field label="Désignation *" error={errors[`items.${index}.description`]?.[0]}><input required maxLength={255} value={item.description} onChange={(event) => updateItem(index, { description: event.target.value })} className="control" /></Field>
                    <Field label="Ligne de facture"><select disabled={!selectedInvoice} value={item.supplier_invoice_item_encrypted_id} onChange={(event) => selectInvoiceItem(index, event.target.value)} className="control"><option value="">Aucune ligne</option>{selectedInvoice?.items.map((invoiceItem) => <option key={invoiceItem.encrypted_id} value={invoiceItem.encrypted_id}>{invoiceItem.description} · {formatMoney(invoiceItem.total_amount, form.currency)}</option>)}</select></Field>
                    <Field label="Montant HT *" error={errors[`items.${index}.subtotal`]?.[0]}><input required type="number" min="0.01" step="0.01" value={item.subtotal} onChange={(event) => updateItem(index, { subtotal: event.target.value })} className="control" /></Field>
                    <Field label="Taxe" error={errors[`items.${index}.tax_amount`]?.[0]}><input type="number" min="0" step="0.01" value={item.tax_amount} onChange={(event) => updateItem(index, { tax_amount: event.target.value })} className="control" /></Field>
                    <div className="flex items-end justify-between gap-2"><p className="pb-2 text-sm font-semibold text-slate-700">TTC : {formatMoney(Number(item.subtotal || 0) + Number(item.tax_amount || 0), form.currency)}</p>{form.items.length > 1 && <button type="button" onClick={() => setForm((current) => ({ ...current, items: current.items.filter((_, itemIndex) => itemIndex !== index) }))} className="mb-1 rounded-lg border border-rose-200 px-2 py-2 text-xs text-rose-700">Supprimer</button>}</div>
                    <Field label="Motif de ligne" error={errors[`items.${index}.reason`]?.[0]} wide><input value={item.reason} onChange={(event) => updateItem(index, { reason: event.target.value })} className="control" /></Field>
                </article>)}</div>
                <div className="flex justify-end border-t border-slate-100 pt-4 text-lg font-bold">Total TTC : {formatMoney(total, form.currency)}</div>
            </section>
            <div className="flex justify-end gap-3"><Link to="/admin/purchases/credit-notes" className="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold">Retour</Link><button type="submit" disabled={saving} className="rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Enregistrement…" : editing ? "Enregistrer les modifications" : "Enregistrer en brouillon"}</button></div>
        </form>
    </div>;
}

function Field({ label, error, wide = false, children }) { return <label className={"block space-y-1.5 text-sm font-medium text-slate-700 " + (wide ? "sm:col-span-2 lg:col-span-3" : "")}>{label}{children}{error && <FieldError>{error}</FieldError>}</label>; }
function FieldError({ children }) { return <span className="block text-xs font-normal text-rose-700">{children}</span>; }
function formatMoney(value, currency) { return new Intl.NumberFormat("fr-FR", { style: "currency", currency: currency || "MGA", maximumFractionDigits: 2 }).format(Number(value || 0)); }
