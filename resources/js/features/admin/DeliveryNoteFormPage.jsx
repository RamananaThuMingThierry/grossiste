import React, { useEffect, useState } from "react";
import axios from "axios";
import { Link, useNavigate, useSearchParams } from "react-router-dom";

const blankItem = () => ({ line_type: "PRODUCT", product_encrypted_id: "", product_unit_encrypted_id: "", item_reference: "", product_name: "", description: "", document_unit: "", document_quantity: "1", observations: "" });
const blankForm = () => ({ customer_encrypted_id: "", warehouse_encrypted_id: "", delivery_date: new Date().toISOString().slice(0, 10), delivery_address: "", recipient_name: "", external_reference: "", observations: "", items: [blankItem()] });

export function DeliveryNoteFormPage() {
    const [searchParams] = useSearchParams();
    const navigate = useNavigate();
    const encryptedId = searchParams.get("encrypted_id");
    const [form, setForm] = useState(blankForm);
    const [options, setOptions] = useState({ customers: [], warehouses: [] });
    const [errors, setErrors] = useState({});
    const [error, setError] = useState("");
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [allowed, setAllowed] = useState(false);

    useEffect(() => {
        let active = true;
        async function loadForm() {
            setLoading(true);
            try {
                const { data: optionData } = await axios.get("/api/admin/delivery-notes/options");
                if (!active) return;
                setOptions(optionData);
                setAllowed(encryptedId ? optionData.abilities.update : optionData.abilities.create);
                if (encryptedId) {
                    const { data } = await axios.get("/api/admin/delivery-notes/details", { params: { encrypted_id: encryptedId } });
                    if (!active) return;
                    const note = data.delivery_note;
                    if (note.status !== "DRAFT") {
                        setAllowed(false);
                        setError("Seuls les bons de livraison en brouillon peuvent être modifiés.");
                    }
                    setForm({
                        customer_encrypted_id: note.customer?.encrypted_id ?? "",
                        warehouse_encrypted_id: note.warehouse?.encrypted_id ?? "",
                        delivery_date: note.delivery_date,
                        delivery_address: note.delivery_address ?? "",
                        recipient_name: note.recipient_name ?? "",
                        external_reference: note.external_reference ?? "",
                        observations: note.observations ?? "",
                        items: note.items.map((item) => ({ ...item, document_quantity: String(item.document_quantity) })),
                    });
                } else {
                    setForm((current) => ({ ...current, customer_encrypted_id: optionData.customers[0]?.encrypted_id ?? "", warehouse_encrypted_id: optionData.warehouses[0]?.encrypted_id ?? "" }));
                }
            } catch (requestError) {
                if (active) setError(requestError.response?.data?.message ?? "Impossible de charger le formulaire du bon de livraison.");
            } finally {
                if (active) setLoading(false);
            }
        }
        loadForm();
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
            const payload = { ...form, ...(encryptedId ? { encrypted_id: encryptedId } : {}) };
            const { data } = encryptedId
                ? await axios.put("/api/admin/delivery-notes", payload)
                : await axios.post("/api/admin/delivery-notes", payload);
            navigate("/admin/sales/deliveries", { replace: true, state: { feedback: data.message } });
        } catch (requestError) {
            setErrors(requestError.response?.data?.errors ?? {});
            setError(requestError.response?.data?.message ?? "Le bon de livraison n’a pas pu être enregistré.");
        } finally {
            setSaving(false);
        }
    }

    if (loading) return <p role="status" className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement du formulaire…</p>;
    if (!allowed) return <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6"><p role="alert" className="text-sm text-rose-700">{error || "Vous n’avez pas accès à ce formulaire."}</p><Link to="/admin/sales/deliveries" className="text-sm font-semibold text-emerald-800">Retour aux bons de livraison</Link></section>;

    return <div className="space-y-6">
        <header><Link to="/admin/sales/deliveries" className="text-sm font-medium text-slate-500 hover:text-emerald-800">← Bons de livraison</Link><h1 className="mt-3 text-2xl font-semibold tracking-tight text-slate-950">{encryptedId ? "Modifier le bon de livraison" : "Nouveau bon de livraison"}</h1><p className="mt-1 text-sm text-slate-500">Les bons sont enregistrés en brouillon avant validation.</p></header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
        <form onSubmit={save} className="space-y-5">
            <section className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-3">
                <SelectField name="customer_encrypted_id" label="Client *" value={form.customer_encrypted_id} options={options.customers.map((customer) => [customer.encrypted_id, `${customer.code} · ${customer.name}`])} onChange={updateField} error={errors.customer_encrypted_id?.[0]} />
                <SelectField name="warehouse_encrypted_id" label="Dépôt *" value={form.warehouse_encrypted_id} options={options.warehouses.map((warehouse) => [warehouse.encrypted_id, `${warehouse.code} · ${warehouse.name}`])} onChange={updateField} error={errors.warehouse_encrypted_id?.[0]} />
                <InputField name="delivery_date" label="Date de livraison *" type="date" value={form.delivery_date} onChange={updateField} required error={errors.delivery_date?.[0]} />
                <InputField name="recipient_name" label="Destinataire" value={form.recipient_name} onChange={updateField} error={errors.recipient_name?.[0]} />
                <InputField name="external_reference" label="Référence externe" value={form.external_reference} onChange={updateField} error={errors.external_reference?.[0]} />
                <InputField name="delivery_address" label="Adresse de livraison" value={form.delivery_address} onChange={updateField} error={errors.delivery_address?.[0]} />
                <InputField name="observations" label="Observations" value={form.observations} onChange={updateField} error={errors.observations?.[0]} />
            </section>
            <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div className="flex flex-wrap items-center justify-between gap-3"><div><h2 className="font-semibold text-slate-900">Articles livrés</h2><p className="mt-1 text-sm text-slate-500">Recherchez les produits, choisissez leur unité et indiquez les quantités livrées.</p></div><button type="button" onClick={() => setForm((current) => ({ ...current, items: [...current.items, blankItem()] }))} className="rounded-lg border border-emerald-200 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50">Ajouter une ligne</button></div>
                {form.items.map((item, index) => <DeliveryNoteLine key={index} item={item} index={index} errors={errors} onChange={(changes) => updateItem(index, changes)} onRemove={() => setForm((current) => ({ ...current, items: current.items.filter((_, itemIndex) => itemIndex !== index) }))} canRemove={form.items.length > 1} />)}
                {errors.items?.[0] && <p role="alert" className="text-sm text-rose-700">{errors.items[0]}</p>}
            </section>
            <footer className="flex flex-wrap justify-end gap-3"><Link to="/admin/sales/deliveries" className="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Annuler</Link><button type="submit" disabled={saving} className="rounded-xl bg-emerald-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-50">{saving ? "Enregistrement…" : "Enregistrer le brouillon"}</button></footer>
        </form>
    </div>;
}

function DeliveryNoteLine({ item, index, errors, onChange, onRemove, canRemove }) {
    const [query, setQuery] = useState("");
    const [results, setResults] = useState([]);
    const [selectedProduct, setSelectedProduct] = useState(item.catalogue_product ?? null);
    const [selectedUnitId, setSelectedUnitId] = useState(item.product_unit_encrypted_id ?? "");
    const [searching, setSearching] = useState(false);
    const [searchError, setSearchError] = useState("");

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
                const { data } = await axios.get("/api/admin/delivery-notes/products", { params: { search: query.trim() } });
                if (active) { setResults(data.data ?? []); setSearchError(""); }
            } catch {
                if (active) setSearchError("La recherche de produits a échoué.");
            } finally {
                if (active) setSearching(false);
            }
        }, 300);
        return () => { active = false; window.clearTimeout(timeout); };
    }, [item.line_type, query]);

    function selectProduct(product) {
        setQuery("");
        setResults([]);
        const unit = product.units.find((option) => option.is_default) ?? product.units[0];
        if (!unit) {
            setSearchError("Aucune unité active n’est définie pour ce produit.");
            return;
        }
        setSelectedProduct(product);
        setSelectedUnitId(unit.encrypted_id);
        setSearchError("");
        onChange({
            product_encrypted_id: product.encrypted_id,
            product_unit_encrypted_id: unit.encrypted_id,
            item_reference: product.reference || product.code || "",
            product_name: product.name,
            description: product.name,
            document_unit: unit.name || unit.symbol || unit.code || "",
            catalogue_product: product,
        });
    }

    function selectUnit(unitId) {
        const unit = selectedProduct?.units.find((option) => option.encrypted_id === unitId);
        if (!unit) return;
        setSelectedUnitId(unit.encrypted_id);
        onChange({ product_unit_encrypted_id: unit.encrypted_id, document_unit: unit.name || unit.symbol || unit.code || "", catalogue_product: selectedProduct });
    }

    function changeLineType(lineType) {
        setSelectedProduct(null);
        setSelectedUnitId("");
        setQuery("");
        setResults([]);
        onChange({ line_type: lineType, product_encrypted_id: "", product_unit_encrypted_id: "", catalogue_product: null });
    }

    return <article className="space-y-4 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
        <div className="flex items-center justify-between gap-3"><h3 className="text-sm font-semibold text-slate-800">Ligne {index + 1}</h3><div className="flex gap-3"><select value={item.line_type} onChange={(event) => changeLineType(event.target.value)} className="h-9 rounded-lg border border-slate-300 bg-white px-3 text-sm"><option value="PRODUCT">Produit</option><option value="SERVICE">Service</option></select>{canRemove && <button type="button" onClick={onRemove} className="text-sm font-medium text-rose-700">Retirer</button>}</div></div>
        {item.line_type === "PRODUCT" && <section className="space-y-3 rounded-xl border border-emerald-200 bg-white p-4 shadow-sm"><div><h4 className="text-sm font-semibold text-slate-900">Produit de la ligne</h4><p className="mt-1 text-xs text-slate-500">Recherchez par nom, code ou référence.</p></div><div className="relative"><label className="sr-only" htmlFor={`delivery-product-${index}`}>Rechercher un produit</label><input id={`delivery-product-${index}`} type="search" value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Nom, code ou référence…" className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />{searching && <p className="mt-1 text-xs text-slate-500">Recherche…</p>}{results.length > 0 && <ul className="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl">{results.map((product) => <li key={product.encrypted_id}><button type="button" onClick={() => selectProduct(product)} className="w-full rounded-lg px-3 py-2 text-left hover:bg-emerald-50"><span className="block text-sm font-medium text-slate-900">{product.name}</span><span className="text-xs text-slate-500">{[product.code, product.reference].filter(Boolean).join(" · ")}</span></button></li>)}</ul>}{searchError && <p role="alert" className="mt-1 text-xs text-rose-700">{searchError}</p>}</div>{selectedProduct && <div className="grid gap-3 rounded-lg bg-emerald-50/70 p-3 sm:grid-cols-2 sm:items-end"><div><p className="text-sm font-semibold text-emerald-950">{selectedProduct.name}</p><p className="mt-1 text-xs text-emerald-800">{[selectedProduct.code, selectedProduct.reference].filter(Boolean).join(" · ")}</p></div>{selectedProduct.units.length > 1 ? <label className="block space-y-1.5 text-xs font-semibold text-slate-700">Unité de livraison<select value={selectedUnitId} onChange={(event) => selectUnit(event.target.value)} className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm">{selectedProduct.units.map((unit) => <option key={unit.encrypted_id} value={unit.encrypted_id}>{[unit.name || unit.symbol || unit.code, unit.conversion_factor ? `×${unit.conversion_factor}` : null].filter(Boolean).join(" · ")}</option>)}</select></label> : <p className="text-xs text-slate-600">Unité : {selectedProduct.units[0]?.name || selectedProduct.units[0]?.symbol || selectedProduct.units[0]?.code || item.document_unit}</p>}</div>}</section>}
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"><InputField label="Référence article" value={item.item_reference} onChange={(event) => onChange({ item_reference: event.target.value })} error={errors[`items.${index}.item_reference`]?.[0]} /><InputField label="Nom du produit / service" value={item.product_name} onChange={(event) => onChange({ product_name: event.target.value })} error={errors[`items.${index}.product_name`]?.[0]} /><InputField label="Unité" value={item.document_unit} onChange={(event) => onChange({ document_unit: event.target.value })} error={errors[`items.${index}.document_unit`]?.[0]} /><InputField label="Quantité livrée *" type="number" min="0.000001" step="0.000001" value={item.document_quantity} onChange={(event) => onChange({ document_quantity: event.target.value })} required error={errors[`items.${index}.document_quantity`]?.[0]} /></div>
        <label className="block space-y-1.5 text-sm font-medium text-slate-700">Description *<textarea required value={item.description} onChange={(event) => onChange({ description: event.target.value })} className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2" />{errors[`items.${index}.description`]?.[0] && <span className="block text-xs text-rose-700">{errors[`items.${index}.description`][0]}</span>}</label>
        <InputField label="Observations de ligne" value={item.observations} onChange={(event) => onChange({ observations: event.target.value })} error={errors[`items.${index}.observations`]?.[0]} />
    </article>;
}

function InputField({ name, label, value, onChange, error, type = "text", required = false, ...props }) {
    return <label className="block space-y-1.5 text-sm font-medium text-slate-700">{label}<input name={name} type={type} value={value ?? ""} onChange={onChange} required={required} {...props} className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />{error && <span className="block text-xs text-rose-700">{error}</span>}</label>;
}

function SelectField({ name, label, value, options, onChange, error }) {
    return <label className="block space-y-1.5 text-sm font-medium text-slate-700">{label}<select name={name} value={value} onChange={onChange} required className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm">{options.map(([optionValue, optionLabel]) => <option key={optionValue} value={optionValue}>{optionLabel}</option>)}</select>{error && <span className="block text-xs text-rose-700">{error}</span>}</label>;
}
