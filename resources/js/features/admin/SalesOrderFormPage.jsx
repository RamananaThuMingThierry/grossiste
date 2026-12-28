import React, { useEffect, useMemo, useState } from "react";
import axios from "axios";
import { Link, useLocation, useNavigate, useSearchParams } from "react-router-dom";

const blankLine = () => ({ line_type: "PRODUCT", product_encrypted_id: "", product_unit_encrypted_id: "", item_reference: "", product_name: "", description: "", document_unit: "", conversion_factor: "1", document_quantity: "1", base_quantity: "1", document_unit_price: "0", discount_amount: "0", tax_rate: "0", notes: "" });
const today = new Date().toISOString().slice(0, 10);
const emptyForm = { customer_encrypted_id: "", warehouse_encrypted_id: "", external_reference: "", order_date: today, expected_delivery_date: "", currency: "MGA", discount_amount: "0", shipping_amount: "0", notes: "", items: [blankLine()] };

export function SalesOrderFormPage() {
    const navigate = useNavigate();
    const location = useLocation();
    const listPath = location.pathname.startsWith("/cashier/") ? "/cashier/orders" : "/admin/sales/orders";
    const [searchParams] = useSearchParams();
    const encryptedId = searchParams.get("encrypted_id");
    const [form, setForm] = useState(emptyForm);
    const [options, setOptions] = useState({ customers: [], warehouses: [] });
    const [errors, setErrors] = useState({});
    const [errorMessage, setErrorMessage] = useState("");
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [allowed, setAllowed] = useState(false);

    useEffect(() => {
        let active = true;
        async function loadForm() {
            setLoading(true);
            try {
                const { data: optionsData } = await axios.get("/api/admin/sales-orders/options");
                if (!active) return;
                setOptions(optionsData);
                setAllowed(encryptedId ? optionsData.abilities.update : optionsData.abilities.create);
                if (encryptedId) {
                    const { data } = await axios.get("/api/admin/sales-orders/details", { params: { encrypted_id: encryptedId } });
                    if (!active) return;
                    const order = data.sales_order;
                    if (order.status !== "DRAFT") {
                        setErrorMessage("Seules les commandes en brouillon peuvent être modifiées.");
                        setAllowed(false);
                    }
                    const existingLineDiscount = order.items.reduce((sum, item) => sum + Number(item.discount_amount || 0), 0);
                    setForm({
                        ...emptyForm,
                        customer_encrypted_id: order.customer?.encrypted_id ?? "",
                        warehouse_encrypted_id: order.warehouse?.encrypted_id ?? "",
                        external_reference: order.external_reference ?? "",
                        order_date: order.order_date ?? today,
                        expected_delivery_date: order.expected_delivery_date ?? "",
                        currency: order.currency,
                        discount_amount: String(Math.max(0, Number(order.discount_amount || 0) - existingLineDiscount)),
                        shipping_amount: order.shipping_amount ?? "0",
                        notes: order.notes ?? "",
                        items: order.items.map((item) => ({ ...item, document_quantity: String(item.document_quantity), document_unit_price: String(item.document_unit_price), discount_amount: String(item.discount_amount), tax_rate: String(item.tax_rate) })),
                    });
                } else {
                    setForm((current) => ({ ...current, customer_encrypted_id: optionsData.customers[0]?.encrypted_id ?? "", warehouse_encrypted_id: optionsData.warehouses[0]?.encrypted_id ?? "" }));
                }
            } catch {
                if (active) setErrorMessage("Impossible de charger le formulaire de commande.");
            } finally {
                if (active) setLoading(false);
            }
        }
        loadForm();
        return () => { active = false; };
    }, [encryptedId]);

    const totals = useMemo(() => {
        const subtotal = form.items.reduce((sum, item) => sum + Number(item.document_quantity || 0) * Number(item.document_unit_price || 0), 0);
        const lineDiscount = form.items.reduce((sum, item) => sum + Number(item.discount_amount || 0), 0);
        const tax = form.items.reduce((sum, item) => {
            const base = Math.max(0, Number(item.document_quantity || 0) * Number(item.document_unit_price || 0) - Number(item.discount_amount || 0));
            return sum + base * Number(item.tax_rate || 0) / 100;
        }, 0);
        const discount = Number(form.discount_amount || 0) + lineDiscount;
        const shipping = Number(form.shipping_amount || 0);
        return { subtotal, discount, tax, shipping, total: subtotal - discount + tax + shipping };
    }, [form.items, form.discount_amount, form.shipping_amount]);

    const money = (amount) => new Intl.NumberFormat("fr-FR", { style: "currency", currency: form.currency || "MGA", maximumFractionDigits: 2 }).format(Number(amount || 0));

    function updateHeader(event) {
        const { name, value } = event.target;
        setForm((current) => ({ ...current, [name]: value }));
    }

    function updateLine(index, changes) {
        setForm((current) => ({ ...current, items: current.items.map((item, itemIndex) => itemIndex === index ? { ...item, ...changes } : item) }));
    }

    async function save(event) {
        event.preventDefault();
        setSaving(true);
        setErrors({});
        setErrorMessage("");
        try {
            const payload = { ...form, ...(encryptedId ? { encrypted_id: encryptedId } : {}) };
            const { data } = encryptedId
                ? await axios.put("/api/admin/sales-orders", payload)
                : await axios.post("/api/admin/sales-orders", payload);
            navigate(listPath, { replace: true, state: { feedback: data.message } });
        } catch (error) {
            setErrors(error.response?.data?.errors ?? {});
            setErrorMessage(error.response?.data?.message ?? "La commande n’a pas pu être enregistrée.");
        } finally {
            setSaving(false);
        }
    }

    if (loading) return <p role="status" className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement du formulaire…</p>;
    if (!allowed) return <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6"><p role="alert" className="text-sm text-rose-700">{errorMessage || "Vous n’avez pas accès à ce formulaire."}</p><Link to={listPath} className="text-sm font-semibold text-emerald-800">Retour aux commandes</Link></section>;

    return <div className="space-y-6">
        <header><Link to={listPath} className="text-sm font-medium text-slate-500 hover:text-emerald-800">← Commandes clients</Link><h1 className="mt-3 text-2xl font-semibold tracking-tight text-slate-950">{encryptedId ? "Modifier la commande client" : "Nouvelle commande client"}</h1><p className="mt-1 text-sm text-slate-500">Les commandes sont enregistrées en brouillon avant validation.</p></header>
        {errorMessage && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{errorMessage}</p>}
        <form onSubmit={save} className="space-y-5">
            <section className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-3">
                <SelectField name="customer_encrypted_id" label="Client *" value={form.customer_encrypted_id} options={options.customers.map((customer) => [customer.encrypted_id, `${customer.code} · ${customer.name}`])} onChange={(event) => { const customer = options.customers.find((item) => item.encrypted_id === event.target.value); setForm((current) => ({ ...current, customer_encrypted_id: event.target.value, currency: customer?.currency || current.currency })); }} error={errors.customer_encrypted_id?.[0]} />
                <SelectField name="warehouse_encrypted_id" label="Dépôt *" value={form.warehouse_encrypted_id} options={options.warehouses.map((warehouse) => [warehouse.encrypted_id, `${warehouse.code} · ${warehouse.name}`])} onChange={updateHeader} error={errors.warehouse_encrypted_id?.[0]} />
                <InputField name="order_date" label="Date de commande *" type="date" value={form.order_date} onChange={updateHeader} required error={errors.order_date?.[0]} />
                <InputField name="expected_delivery_date" label="Livraison prévue" type="date" value={form.expected_delivery_date} onChange={updateHeader} error={errors.expected_delivery_date?.[0]} />
                <InputField name="external_reference" label="Référence externe" value={form.external_reference} onChange={updateHeader} error={errors.external_reference?.[0]} />
                <InputField name="currency" label="Devise *" value={form.currency} onChange={updateHeader} required maxLength={3} error={errors.currency?.[0]} />
                <InputField name="discount_amount" label={`Remise générale (${form.currency})`} type="number" min="0" step="0.01" value={form.discount_amount} onChange={updateHeader} error={errors.discount_amount?.[0]} />
                <InputField name="shipping_amount" label={`Frais de livraison (${form.currency})`} type="number" min="0" step="0.01" value={form.shipping_amount} onChange={updateHeader} error={errors.shipping_amount?.[0]} />
                <InputField name="notes" label="Notes" value={form.notes} onChange={updateHeader} error={errors.notes?.[0]} />
            </section>
            <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div className="flex flex-wrap items-center justify-between gap-3"><div><h2 className="font-semibold text-slate-900">Lignes de commande</h2><p className="mt-1 text-sm text-slate-500">Ajoutez les produits ou prestations commandés.</p></div><button type="button" onClick={() => setForm((current) => ({ ...current, items: [...current.items, blankLine()] }))} className="rounded-lg border border-emerald-200 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50">Ajouter une ligne</button></div>
                {form.items.map((item, index) => <SalesOrderLine key={index} item={item} index={index} currency={form.currency} errors={errors} onChange={(changes) => updateLine(index, changes)} onRemove={() => setForm((current) => ({ ...current, items: current.items.filter((_, itemIndex) => itemIndex !== index) }))} canRemove={form.items.length > 1} />)}
                {errors.items?.[0] && <p role="alert" className="text-sm text-rose-700">{errors.items[0]}</p>}
            </section>
            <section className="grid gap-2 rounded-2xl border border-slate-200 bg-white p-5 text-right text-sm sm:ml-auto sm:w-80"><p>Sous-total : {money(totals.subtotal)}</p><p>Remises : {money(totals.discount)}</p><p>Taxes : {money(totals.tax)}</p><p>Livraison : {money(totals.shipping)}</p><p className="border-t border-slate-200 pt-2 text-base font-bold">Total : {money(totals.total)}</p></section>
            <footer className="flex flex-wrap justify-end gap-3"><Link to={listPath} className="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Annuler</Link><button type="submit" disabled={saving} className="rounded-xl bg-emerald-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-50">{saving ? "Enregistrement…" : "Enregistrer le brouillon"}</button></footer>
        </form>
    </div>;
}

function SalesOrderLine({ item, index, currency, errors, onChange, onRemove, canRemove }) {
    const [query, setQuery] = useState("");
    const [results, setResults] = useState([]);
    const [selectedProduct, setSelectedProduct] = useState(item.catalogue_product ?? null);
    const [selectedUnitId, setSelectedUnitId] = useState(item.product_unit_encrypted_id ?? "");
    const [searching, setSearching] = useState(false);
    const [alertMessage, setAlertMessage] = useState("");

    useEffect(() => {
        if (item.catalogue_product) {
            setSelectedProduct(item.catalogue_product);
            setSelectedUnitId(item.product_unit_encrypted_id ?? "");
        }
    }, [item.catalogue_product, item.product_unit_encrypted_id]);

    useEffect(() => {
        if (item.line_type !== "PRODUCT" || query.trim().length < 2) {
            setResults([]);
            return undefined;
        }

        let active = true;
        const timeout = window.setTimeout(async () => {
            setSearching(true);
            try {
                const { data } = await axios.get("/api/admin/sales-orders/products", { params: { search: query.trim() } });
                if (active) setResults(data.data ?? []);
            } catch {
                if (active) {
                    
                    setAlertMessage("La recherche de produits a échoué. Vérifiez votre connexion puis réessayez.");
                }
            } finally {
                if (active) setSearching(false);
            }
        }, 300);

        return () => {
            active = false;
            window.clearTimeout(timeout);
        };
    }, [item.line_type, query]);

    function closeProductSearch() {
        setQuery("");
        setResults([]);
    }

    function selectProduct(product) {
        closeProductSearch();
        const unit = product.units.find((option) => option.is_default) ?? product.units[0];
        if (!unit) {
            setAlertMessage("Aucune unité active n’est définie pour ce produit. Ajoutez une unité au catalogue avant de l’utiliser dans cette commande.");
            return;
        }

        setSelectedProduct(product);
        setSelectedUnitId(unit.encrypted_id);
        setAlertMessage("");
        onChange({
            product_encrypted_id: product.encrypted_id,
            product_unit_encrypted_id: unit.encrypted_id,
            conversion_factor: unit.conversion_factor,
            base_quantity: Number(item.document_quantity || 0) * Number(unit.conversion_factor || 1),
            catalogue_product: product,
            product_name: product.name,
            item_reference: product.reference || product.code || "",
            description: product.name,
            document_unit: unit.name || unit.symbol || unit.code || "",
            document_unit_price: unit.price ?? "0",
        });
    }

    function selectUnit(unitId) {
        const unit = selectedProduct?.units.find((option) => option.encrypted_id === unitId);
        if (!unit) return;
        setSelectedUnitId(unit.encrypted_id);
        onChange({
            product_unit_encrypted_id: unit.encrypted_id,
            conversion_factor: unit.conversion_factor,
            base_quantity: Number(item.document_quantity || 0) * Number(unit.conversion_factor || 1),
            catalogue_product: selectedProduct,
            document_unit: unit.name || unit.symbol || unit.code || "",
            document_unit_price: unit.price ?? "0",
        });
    }

    function changeLineType(lineType) {
        closeProductSearch();
        setSelectedProduct(null);
        setSelectedUnitId("");
        onChange({ line_type: lineType, product_encrypted_id: "", product_unit_encrypted_id: "", conversion_factor: 1, base_quantity: item.document_quantity, catalogue_product: null });
    }

    return <article className="space-y-4 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
        <div className="flex items-center justify-between gap-3"><h3 className="text-sm font-semibold text-slate-800">Ligne {index + 1}</h3><div className="flex gap-3"><select value={item.line_type} onChange={(event) => changeLineType(event.target.value)} className="h-9 rounded-lg border border-slate-300 bg-white px-3 text-sm"><option value="PRODUCT">Produit</option><option value="SERVICE">Service</option></select>{canRemove && <button type="button" onClick={onRemove} className="text-sm font-medium text-rose-700">Retirer</button>}</div></div>
        {item.line_type === "PRODUCT" && <section className="space-y-3 rounded-xl border border-emerald-200 bg-white p-4 shadow-sm"><div className="space-y-3"><div><h4 className="text-sm font-semibold text-slate-900">Produit de la ligne</h4><p className="mt-1 text-xs text-slate-500">Recherchez un produit puis choisissez son unité de vente.</p></div><div className="relative"><label className="sr-only" htmlFor={`sales-order-product-${index}`}>Rechercher un produit</label><input id={`sales-order-product-${index}`} type="search" value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Nom, code ou référence…" className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />{searching && <p className="mt-1 text-xs text-slate-500">Recherche…</p>}{query.trim().length >= 2 && !searching && results.length === 0 && <p className="mt-1 text-xs text-slate-500">Aucun produit trouvé.</p>}{results.length > 0 && <ul className="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl">{results.map((product) => <li key={product.encrypted_id}><button type="button" onClick={() => selectProduct(product)} className="w-full rounded-lg px-3 py-2 text-left hover:bg-emerald-50"><span className="block text-sm font-medium text-slate-900">{product.name}</span><span className="text-xs text-slate-500">{[product.code, product.reference].filter(Boolean).join(" · ")}</span></button></li>)}</ul>}</div></div>
            {selectedProduct && <div className="grid gap-3 rounded-lg bg-emerald-50/70 p-3 sm:grid-cols-2 sm:items-end"><div><p className="text-sm font-semibold text-emerald-950">{selectedProduct.name}</p><p className="mt-1 text-xs text-emerald-800">{[selectedProduct.code, selectedProduct.reference].filter(Boolean).join(" · ") || "Produit sélectionné"}</p></div>{selectedProduct.units.length > 1 ? <label className="block space-y-1.5 text-xs font-semibold text-slate-700">Unité de vente<select value={selectedUnitId} onChange={(event) => selectUnit(event.target.value)} className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm">{selectedProduct.units.map((unit) => <option key={unit.encrypted_id} value={unit.encrypted_id}>{[unit.name || unit.symbol || unit.code, unit.conversion_factor ? `×${unit.conversion_factor}` : null].filter(Boolean).join(" · ")}{unit.price !== null && unit.price !== undefined ? ` · ${new Intl.NumberFormat("fr-FR", { style: "currency", currency, maximumFractionDigits: 2 }).format(Number(unit.price))}` : ""}</option>)}</select></label> : <p className="text-xs text-slate-600">Unité : {selectedProduct.units[0]?.name || selectedProduct.units[0]?.symbol || selectedProduct.units[0]?.code || item.document_unit}</p>}</div>}
        </section>}
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"><InputField label="Référence article" value={item.item_reference} onChange={(event) => onChange({ item_reference: event.target.value })} error={errors[`items.${index}.item_reference`]?.[0]} /><InputField label="Nom produit / service" value={item.product_name} onChange={(event) => onChange({ product_name: event.target.value })} error={errors[`items.${index}.product_name`]?.[0]} /><InputField label="Unité" value={item.document_unit} onChange={(event) => onChange({ document_unit: event.target.value })} error={errors[`items.${index}.document_unit`]?.[0]} /><InputField label="Quantité *" type="number" min="0.000001" step="0.000001" value={item.document_quantity} onChange={(event) => onChange({ document_quantity: event.target.value })} required error={errors[`items.${index}.document_quantity`]?.[0]} /><InputField label={`Prix unitaire (${currency}) *`} type="number" min="0" step="0.01" value={item.document_unit_price} onChange={(event) => onChange({ document_unit_price: event.target.value })} required error={errors[`items.${index}.document_unit_price`]?.[0]} /><InputField label={`Remise (${currency})`} type="number" min="0" step="0.01" value={item.discount_amount} onChange={(event) => onChange({ discount_amount: event.target.value })} error={errors[`items.${index}.discount_amount`]?.[0]} /><InputField label="Taxe (%)" type="number" min="0" max="100" step="0.01" value={item.tax_rate} onChange={(event) => onChange({ tax_rate: event.target.value })} error={errors[`items.${index}.tax_rate`]?.[0]} /><InputField label="Notes de ligne" value={item.notes} onChange={(event) => onChange({ notes: event.target.value })} error={errors[`items.${index}.notes`]?.[0]} /></div>
        <label className="block space-y-1.5 text-sm font-medium text-slate-700">Description *<textarea required value={item.description} onChange={(event) => onChange({ description: event.target.value })} className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2" />{errors[`items.${index}.description`]?.[0] && <span className="block text-xs text-rose-700">{errors[`items.${index}.description`][0]}</span>}</label>
        
        {alertMessage && <div className="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/50 p-4"><section role="alertdialog" aria-modal="true" aria-labelledby={`sales-order-product-alert-${index}`} className="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-2xl"><h4 id={`sales-order-product-alert-${index}`} className="text-lg font-semibold text-slate-950">Sélection du produit</h4><p className="text-sm text-slate-600">{alertMessage}</p><div className="flex justify-end"><button type="button" autoFocus onClick={() => setAlertMessage("")} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white">Compris</button></div></section></div>}
    </article>;
}

function InputField({ name, label, value, onChange, error, type = "text", required = false, ...props }) {
    return <label className="block space-y-1.5 text-sm font-medium text-slate-700">{label}<input name={name} type={type} value={value ?? ""} onChange={onChange} required={required} {...props} className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />{error && <span className="block text-xs text-rose-700">{error}</span>}</label>;
}

function SelectField({ name, label, value, options, onChange, error }) {
    return <label className="block space-y-1.5 text-sm font-medium text-slate-700">{label}<select name={name} value={value} onChange={onChange} required className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm">{options.map(([optionValue, optionLabel]) => <option key={optionValue} value={optionValue}>{optionLabel}</option>)}</select>{error && <span className="block text-xs text-rose-700">{error}</span>}</label>;
}
