import React, { useEffect, useState } from "react";
import axios from "axios";
import { Link, useNavigate, useSearchParams } from "react-router-dom";

const blankItem = () => ({ line_type: "PRODUCT", product_encrypted_id: "", product_unit_encrypted_id: "", product_name: "", item_reference: "", description: "", document_unit: "", conversion_factor: 1, document_quantity: "1", document_unit_cost: "", notes: "" });
const blankOrder = () => ({ supplier_encrypted_id: "", warehouse_encrypted_id: "", external_reference: "", order_date: new Date().toISOString().slice(0, 10), currency: "MGA", notes: "", items: [blankItem()] });

export function PurchaseOrderFormPage() {
    const [searchParams] = useSearchParams();
    const navigate = useNavigate();
    const encryptedId = searchParams.get("encrypted_id");
    const [form, setForm] = useState(blankOrder);
    const [options, setOptions] = useState({ suppliers: [], warehouses: [] });
    const [editing, setEditing] = useState(false);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [errors, setErrors] = useState({});
    const [error, setError] = useState("");

    useEffect(() => {
        let active = true;
        async function load() {
            setLoading(true);
            try {
                const optionsResponse = await axios.get("/api/admin/purchase-orders/options");
                if (!active) return;
                setOptions({ suppliers: optionsResponse.data.suppliers, warehouses: optionsResponse.data.warehouses });
                if (encryptedId) {
                    const { data } = await axios.get("/api/admin/purchase-orders/details", { params: { encrypted_id: encryptedId } });
                    if (!active) return;
                    const order = data.purchase_order;
                    setEditing(true);
                    setForm({ supplier_encrypted_id: order.supplier?.encrypted_id ?? "", warehouse_encrypted_id: order.warehouse?.encrypted_id ?? "", external_reference: order.external_reference ?? "", order_date: order.order_date, currency: order.currency, notes: order.notes ?? "", items: order.items.map((item) => ({ ...blankItem(), ...item, product_name: item.product_name ?? "", document_quantity: item.document_quantity ?? "1", document_unit_cost: item.document_unit_cost ?? "" })) });
                }
            } catch (loadError) {
                if (active) setError(loadError.response?.data?.message || "Impossible de charger les données du bon de commande.");
            } finally {
                if (active) setLoading(false);
            }
        }
        load();
        return () => { active = false; };
    }, [encryptedId]);

    function updateField(event) {
        setForm((current) => ({ ...current, [event.target.name]: event.target.value }));
    }

    function updateItem(index, changes) {
        setForm((current) => ({ ...current, items: current.items.map((item, itemIndex) => itemIndex === index ? { ...item, ...changes } : item) }));
    }

    async function save(event) {
        event.preventDefault();
        setSaving(true);
        setErrors({});
        setError("");
        try {
            const payload = editing ? { ...form, encrypted_id: encryptedId } : form;
            await (editing ? axios.put("/api/admin/purchase-orders", payload) : axios.post("/api/admin/purchase-orders", payload));
            navigate("/admin/purchases/orders", { state: { successMessage: editing ? "Bon de commande mis à jour." : "Bon de commande créé." } });
        } catch (saveError) {
            setErrors(saveError.response?.data?.errors ?? {});
            setError(saveError.response?.data?.message || "Le bon de commande n’a pas pu être enregistré.");
        } finally {
            setSaving(false);
        }
    }

    const canSave = options.suppliers.length > 0 && options.warehouses.length > 0 && !loading;

    return <div className="space-y-6">
        <nav className="text-sm text-slate-500"><Link to="/admin/purchases/orders" className="hover:text-emerald-800">Approvisionnements</Link><span className="mx-2">/</span><span className="text-slate-900">{editing ? "Modifier le bon" : "Nouveau bon de commande"}</span></nav>
        <header><p className="text-sm font-semibold text-emerald-800">Achats & fournisseurs</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">{editing ? "Modifier le bon de commande" : "Nouveau bon de commande"}</h1><p className="mt-1 text-sm text-slate-500">Choisissez les produits et leurs conditionnements, puis indiquez les quantités à commander.</p></header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
        {loading ? <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement du formulaire…</p> : <form onSubmit={save} className="space-y-6">
            <section className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-3">
                <SelectField name="supplier_encrypted_id" label="Fournisseur *" value={form.supplier_encrypted_id} options={options.suppliers.map((item) => [item.encrypted_id, `${item.code} · ${item.name}`])} onChange={(event) => { updateField(event); const supplier = options.suppliers.find((item) => item.encrypted_id === event.target.value); if (supplier) setForm((current) => ({ ...current, currency: supplier.currency || "MGA" })); }} error={errors.supplier_encrypted_id?.[0]} />
                <SelectField name="warehouse_encrypted_id" label="Entrepôt de réception *" value={form.warehouse_encrypted_id} options={options.warehouses.map((item) => [item.encrypted_id, `${item.code} · ${item.name}`])} onChange={updateField} error={errors.warehouse_encrypted_id?.[0]} />
                <InputField name="order_date" label="Date de commande *" type="date" value={form.order_date} onChange={updateField} error={errors.order_date?.[0]} required />
                <InputField name="external_reference" label="Référence externe" value={form.external_reference} onChange={updateField} error={errors.external_reference?.[0]} />
                <InputField name="currency" label="Devise *" value={form.currency} onChange={updateField} error={errors.currency?.[0]} required maxLength={3} />
                <InputField name="notes" label="Notes" value={form.notes} onChange={updateField} />
            </section>
            <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div className="flex flex-wrap items-center justify-between gap-3"><div><h2 className="font-semibold text-slate-900">Lignes de commande</h2><p className="mt-1 text-sm text-slate-500">Les unités et quantités de base sont reprises sur chaque ligne.</p></div><button type="button" onClick={() => setForm((current) => ({ ...current, items: [...current.items, blankItem()] }))} className="rounded-lg border border-emerald-200 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50">Ajouter une ligne</button></div>
                {form.items.map((item, index) => <OrderLine key={index} item={item} index={index} currency={form.currency} errors={errors} onChange={(changes) => updateItem(index, changes)} onRemove={() => setForm((current) => ({ ...current, items: current.items.filter((_, itemIndex) => itemIndex !== index) }))} canRemove={form.items.length > 1} />)}
            </section>
            <footer className="flex flex-wrap justify-end gap-3"><Link to="/admin/purchases/orders" className="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Annuler</Link><button type="submit" disabled={saving || !canSave} className="rounded-xl bg-emerald-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-50">{saving ? "Enregistrement…" : "Enregistrer le brouillon"}</button></footer>
        </form>}
    </div>;
}

function OrderLine({ item, index, currency, errors, onChange, onRemove, canRemove }) {
    const [query, setQuery] = useState(item.product_name ?? "");
    const [results, setResults] = useState([]);
    const [units, setUnits] = useState([]);
    const [searching, setSearching] = useState(false);
    const [searchError, setSearchError] = useState("");

    useEffect(() => {
        if (item.line_type !== "PRODUCT" || query.trim().length < 2 || query.trim() === item.product_name) {
            setResults([]);
            return undefined;
        }
        let active = true;
        const timeout = setTimeout(async () => {
            setSearching(true);
            try {
                const { data } = await axios.get("/api/admin/purchase-orders/products", { params: { search: query.trim() } });
                if (active) { setResults(data.data); setSearchError(""); }
            } catch {
                if (active) setSearchError("La recherche de produits a échoué.");
            } finally {
                if (active) setSearching(false);
            }
        }, 300);
        return () => { active = false; clearTimeout(timeout); };
    }, [query, item.line_type, item.product_name]);

    function chooseProduct(product) {
        const unit = product.units.find((option) => option.is_default) ?? product.units[0];
        if (!unit) {
            setSearchError("Aucun conditionnement actif n’est défini pour ce produit.");
            return;
        }
        onChange({ product_encrypted_id: product.encrypted_id, product_unit_encrypted_id: unit.encrypted_id, product_name: product.name, item_reference: product.reference || product.code || "", description: product.name, document_unit: unit.name || unit.symbol || unit.code || "", conversion_factor: unit.conversion_factor, document_unit_cost: unit.purchase_price ?? "" });
        setUnits(product.units);
        setQuery(product.name);
        setResults([]);
        setSearchError("");
    }

    const amount = item.document_quantity && item.document_unit_cost ? Number(item.document_quantity) * Number(item.document_unit_cost) : null;

    return <article className="space-y-4 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
        <div className="flex flex-wrap items-center justify-between gap-3"><p className="text-sm font-semibold text-slate-800">Ligne {index + 1}</p><div className="flex items-center gap-3"><select value={item.line_type} onChange={(event) => { setQuery(""); setResults([]); onChange({ ...blankItem(), line_type: event.target.value }); }} className="h-9 rounded-lg border border-slate-300 bg-white px-3 text-sm"><option value="PRODUCT">Produit</option><option value="SERVICE">Service</option></select>{canRemove && <button type="button" onClick={onRemove} className="text-sm font-medium text-rose-700 hover:underline">Retirer</button>}</div></div>
        {item.line_type === "PRODUCT" ? <div className="relative space-y-2"><label className="block space-y-1.5 text-sm font-medium text-slate-700">Rechercher un produit<input value={query} onChange={(event) => { setQuery(event.target.value); setUnits([]); if (item.product_encrypted_id) onChange({ product_encrypted_id: "", product_unit_encrypted_id: "", product_name: "", document_unit: "", document_unit_cost: "", conversion_factor: 1 }); }} placeholder="Nom, code ou référence…" className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" /></label>
            {searching && <p className="text-xs text-slate-500">Recherche…</p>}{results.length > 0 && <ul className="absolute z-20 max-h-64 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl">{results.map((product) => <li key={product.encrypted_id}><button type="button" onClick={() => chooseProduct(product)} className="w-full rounded-lg px-3 py-2 text-left hover:bg-emerald-50"><span className="block text-sm font-medium text-slate-900">{product.name}</span><span className="text-xs text-slate-500">{[product.code, product.reference].filter(Boolean).join(" · ")}</span></button></li>)}</ul>}
            {item.product_encrypted_id && <p className="text-xs text-emerald-800">Produit sélectionné : {item.product_name}</p>}{searchError && <p role="alert" className="text-xs text-rose-700">{searchError}</p>}{errors[`items.${index}.product_encrypted_id`]?.[0] && <p className="text-xs text-rose-700">{errors[`items.${index}.product_encrypted_id`][0]}</p>}
        </div> : <InputField label="Description du service *" value={item.description} onChange={(event) => onChange({ description: event.target.value })} error={errors[`items.${index}.description`]?.[0]} required />}
        {item.line_type === "PRODUCT" && <InputField label="Description" value={item.description} onChange={(event) => onChange({ description: event.target.value })} />}
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            {item.line_type === "PRODUCT" && units.length > 1 ? <label className="block space-y-1.5 text-sm font-medium text-slate-700">Conditionnement<select value={item.product_unit_encrypted_id} onChange={(event) => { const unit = units.find((option) => option.encrypted_id === event.target.value); if (unit) onChange({ product_unit_encrypted_id: unit.encrypted_id, document_unit: unit.name || unit.symbol || unit.code || "", conversion_factor: unit.conversion_factor, document_unit_cost: unit.purchase_price ?? "" }); }} className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm">{units.map((unit) => <option key={unit.encrypted_id} value={unit.encrypted_id}>{unit.name || unit.symbol || unit.code} · ×{unit.conversion_factor}{unit.purchase_price ? ` · ${formatMoney(unit.purchase_price, currency)}` : ""}</option>)}</select></label> : item.line_type === "PRODUCT" ? <InputField label="Conditionnement" value={item.document_unit} readOnly /> : <InputField label="Unité" value={item.document_unit} onChange={(event) => onChange({ document_unit: event.target.value })} />}
            <InputField label="Quantité *" type="number" min="0.000001" step="0.000001" value={item.document_quantity} onChange={(event) => onChange({ document_quantity: event.target.value })} error={errors[`items.${index}.document_quantity`]?.[0]} required />
            <InputField label={`Coût unitaire (${currency})`} type="number" min="0" step="0.01" value={item.document_unit_cost} onChange={(event) => onChange({ document_unit_cost: event.target.value })} error={errors[`items.${index}.document_unit_cost`]?.[0]} />
            <div className="rounded-lg bg-white px-3 py-2"><p className="text-xs text-slate-500">Montant</p><p className="mt-1 text-sm font-semibold text-slate-900">{formatMoney(amount, currency)}</p></div>
        </div>
        {item.line_type === "PRODUCT" && item.product_encrypted_id && <p className="text-xs text-slate-600">Quantité en unité de base : {formatQuantity(Number(item.document_quantity || 0) * Number(item.conversion_factor || 1))}</p>}
        <InputField label="Notes de ligne" value={item.notes} onChange={(event) => onChange({ notes: event.target.value })} />
    </article>;
}

function InputField({ label, value, onChange, error, type = "text", required = false, ...props }) {
    return <label className="block space-y-1.5 text-sm font-medium text-slate-700">{label}<input type={type} value={value ?? ""} onChange={onChange} required={required} {...props} className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10 read-only:bg-slate-100" />{error && <span className="block text-xs text-rose-700">{error}</span>}</label>;
}

function SelectField({ name, label, value, options, onChange, error }) {
    return <label className="block space-y-1.5 text-sm font-medium text-slate-700">{label}<select name={name} value={value} onChange={onChange} required className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm">{options.map(([optionValue, optionLabel]) => <option key={optionValue} value={optionValue}>{optionLabel}</option>)}</select>{error && <span className="block text-xs text-rose-700">{error}</span>}</label>;
}

function formatMoney(value, currency) {
    if (value === null || value === undefined || value === "") return "—";
    try { return new Intl.NumberFormat("fr-FR", { style: "currency", currency, maximumFractionDigits: 2 }).format(Number(value)); } catch { return `${value} ${currency}`; }
}

function formatQuantity(value) {
    return new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 6 }).format(value);
}
