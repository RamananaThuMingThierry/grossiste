import React, { useEffect, useState } from "react";
import axios from "axios";
import { Link, useNavigate, useSearchParams } from "react-router-dom";

function blankReceipt() {
    return { purchase_order_encrypted_id: "", receipt_date: new Date().toISOString().slice(0, 10), delivery_note_reference: "", observations: "", items: [] };
}

export function GoodsReceiptFormPage() {
    const [searchParams] = useSearchParams();
    const navigate = useNavigate();
    const encryptedId = searchParams.get("encrypted_id");
    const [form, setForm] = useState(blankReceipt);
    const [purchaseOrders, setPurchaseOrders] = useState([]);
    const [selectedOrder, setSelectedOrder] = useState(null);
    const [orderSearch, setOrderSearch] = useState("");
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
                if (encryptedId) {
                    const { data } = await axios.get("/api/admin/goods-receipts/details", { params: { encrypted_id: encryptedId } });
                    if (!active) return;
                    const receipt = data.goods_receipt;
                    const orderResponse = await axios.get("/api/admin/goods-receipts/purchase-orders", { params: { search: receipt.purchase_order?.reference ?? "" } });
                    if (!active) return;
                    const order = orderResponse.data.data.find((item) => item.encrypted_id === receipt.purchase_order?.encrypted_id);
                    setEditing(true);
                    setSelectedOrder(order ?? null);
                    setPurchaseOrders(orderResponse.data.data);
                    setForm({
                        purchase_order_encrypted_id: receipt.purchase_order?.encrypted_id ?? "",
                        receipt_date: receipt.receipt_date,
                        delivery_note_reference: receipt.delivery_note_reference ?? "",
                        observations: receipt.observations ?? "",
                        items: receipt.items.map((item) => ({
                            purchase_order_item_encrypted_id: item.purchase_order_item_encrypted_id,
                            product_name: item.product_name ?? item.description,
                            item_reference: item.item_reference,
                            document_unit: item.document_unit,
                            conversion_factor: item.conversion_factor,
                            ordered_quantity: item.ordered_quantity,
                            remaining_quantity: order?.items.find((orderItem) => orderItem.encrypted_id === item.purchase_order_item_encrypted_id)?.remaining_quantity ?? item.ordered_quantity,
                            document_quantity: item.document_quantity,
                            observed_quantity: item.observed_quantity,
                            damaged_quantity: item.damaged_quantity,
                            unit_cost: item.unit_cost ?? "",
                            observations: item.observations ?? "",
                        })),
                    });
                }
            } catch (loadError) {
                if (active) setError(loadError.response?.data?.message || "Impossible de charger les données de la réception.");
            } finally {
                if (active) setLoading(false);
            }
        }
        load();
        return () => { active = false; };
    }, [encryptedId]);

    useEffect(() => {
        if (encryptedId) return undefined;
        let active = true;
        const timeout = setTimeout(async () => {
            try {
                const { data } = await axios.get("/api/admin/goods-receipts/purchase-orders", { params: { search: orderSearch.trim() || undefined } });
                if (active) setPurchaseOrders(data.data);
            } catch (loadError) {
                if (active) setError(loadError.response?.data?.message || "Impossible de charger les bons de commande validés.");
            }
        }, 250);
        return () => { active = false; clearTimeout(timeout); };
    }, [encryptedId, orderSearch]);

    function updateHeader(event) {
        setForm((current) => ({ ...current, [event.target.name]: event.target.value }));
    }

    function selectOrder(event) {
        const order = purchaseOrders.find((candidate) => candidate.encrypted_id === event.target.value) ?? null;
        setSelectedOrder(order);
        setOrderSearch(order?.reference ?? "");
        setForm((current) => ({
            ...current,
            purchase_order_encrypted_id: order?.encrypted_id ?? "",
            items: order?.items.map((item) => ({
                purchase_order_item_encrypted_id: item.encrypted_id,
                product_name: item.product_name,
                item_reference: item.item_reference,
                document_unit: item.document_unit,
                conversion_factor: item.conversion_factor,
                ordered_quantity: item.ordered_quantity,
                remaining_quantity: item.remaining_quantity,
                document_quantity: item.remaining_quantity,
                observed_quantity: item.remaining_quantity,
                damaged_quantity: "0",
                unit_cost: item.unit_cost ?? "",
                observations: "",
            })) ?? [],
        }));
    }

    function updateItem(index, changes) {
        setForm((current) => ({ ...current, items: current.items.map((item, itemIndex) => itemIndex === index ? { ...item, ...changes } : item) }));
    }

    async function save(event) {
        event.preventDefault();
        setSaving(true);
        setError("");
        setErrors({});
        try {
            const payload = editing ? { ...form, encrypted_id: encryptedId } : form;
            const response = await (editing ? axios.put("/api/admin/goods-receipts", payload) : axios.post("/api/admin/goods-receipts", payload));
            navigate("/admin/purchases/receipts", { state: { successMessage: response.data.message } });
        } catch (saveError) {
            setErrors(saveError.response?.data?.errors ?? {});
            setError(saveError.response?.data?.message || "La réception n’a pas pu être enregistrée.");
        } finally {
            setSaving(false);
        }
    }

    const canSave = !loading && Boolean(selectedOrder) && form.items.length > 0;

    return <div className="space-y-6">
        <nav className="text-sm text-slate-500"><Link to="/admin/purchases/receipts" className="hover:text-emerald-800">Réceptions fournisseurs</Link><span className="mx-2">/</span><span className="text-slate-900">{editing ? "Modifier le brouillon" : "Nouvelle réception"}</span></nav>
        <header><p className="text-sm font-semibold text-emerald-800">Achats & fournisseurs</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">{editing ? "Modifier la réception" : "Nouvelle réception fournisseur"}</h1><p className="mt-1 text-sm text-slate-500">Comparez le bon de livraison au comptage physique avant d’ajouter les quantités au stock.</p></header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
        {loading ? <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement de la réception…</p> : <form onSubmit={save} className="space-y-6">
            <section className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-3">
                <div className="space-y-2 lg:col-span-2"><Field label="Rechercher un bon de commande" value={orderSearch} onChange={(event) => { setOrderSearch(event.target.value); if (!encryptedId) { setSelectedOrder(null); setForm((current) => ({ ...current, purchase_order_encrypted_id: "", items: [] })); } }} placeholder="Référence du bon ou fournisseur…" disabled={editing} /><label className="block space-y-1.5 text-sm font-medium text-slate-700">Bon de commande validé *<select value={form.purchase_order_encrypted_id} onChange={selectOrder} required disabled={editing} className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm disabled:bg-slate-100"><option value="">Sélectionner un bon de commande…</option>{purchaseOrders.map((order) => <option key={order.encrypted_id} value={order.encrypted_id}>{order.reference} · {order.supplier} · {order.warehouse}</option>)}</select>{errors.purchase_order_encrypted_id?.[0] && <span className="block text-xs text-rose-700">{errors.purchase_order_encrypted_id[0]}</span>}{purchaseOrders.length === 0 && <span className="block text-xs text-amber-700">Aucun bon validé avec des quantités restant à réceptionner.</span>}</label></div>
                <Field name="receipt_date" label="Date de réception *" type="date" value={form.receipt_date} onChange={updateHeader} required error={errors.receipt_date?.[0]} />
                <Field name="delivery_note_reference" label="Référence du bon de livraison" value={form.delivery_note_reference} onChange={updateHeader} />
                {selectedOrder && <div className="flex flex-wrap items-center gap-2 text-sm text-slate-600 sm:col-span-2 lg:col-span-3"><span className="rounded-lg bg-slate-100 px-3 py-2">Fournisseur : <strong className="text-slate-900">{selectedOrder.supplier}</strong></span><span className="rounded-lg bg-slate-100 px-3 py-2">Entrepôt : <strong className="text-slate-900">{selectedOrder.warehouse}</strong></span></div>}
                <label className="block space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2 lg:col-span-3">Observations générales<textarea name="observations" value={form.observations} onChange={updateHeader} rows={2} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" /></label>
            </section>
            <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div><h2 className="font-semibold text-slate-900">Articles à réceptionner</h2><p className="mt-1 text-sm text-slate-500">La quantité comptée est convertie dans l’unité de base du produit. Les articles endommagés sont suivis séparément.</p></div>
                {form.items.map((item, index) => <article key={item.purchase_order_item_encrypted_id} className="space-y-4 rounded-xl border border-slate-200 bg-slate-50/60 p-4"><div className="flex items-start justify-between gap-3"><div><h3 className="font-semibold text-slate-900">{item.product_name}</h3><p className="mt-1 text-xs text-slate-500">{[item.item_reference, item.document_unit && `${item.document_unit} · facteur ×${item.conversion_factor}`].filter(Boolean).join(" · ")}</p><p className="mt-1 text-xs text-emerald-800">Reste à recevoir : {formatQuantity(item.remaining_quantity)} {item.document_unit}</p></div>{form.items.length > 1 && <button type="button" onClick={() => setForm((current) => ({ ...current, items: current.items.filter((_, itemIndex) => itemIndex !== index) }))} className="text-sm font-medium text-rose-700 hover:underline">Retirer de cette réception</button>}</div><div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"><Field label="Quantité sur le BL *" type="number" min="0.000001" step="0.000001" value={item.document_quantity} onChange={(event) => updateItem(index, { document_quantity: event.target.value })} required error={errors[`items.${index}.document_quantity`]?.[0]} /><Field label="Quantité comptée *" type="number" min="0.000001" max={item.remaining_quantity} step="0.000001" value={item.observed_quantity} onChange={(event) => updateItem(index, { observed_quantity: event.target.value })} required error={errors[`items.${index}.observed_quantity`]?.[0]} /><Field label="Quantité endommagée" type="number" min="0" max={item.observed_quantity} step="0.000001" value={item.damaged_quantity} onChange={(event) => updateItem(index, { damaged_quantity: event.target.value })} error={errors[`items.${index}.damaged_quantity`]?.[0]} /><Field label={`Coût unitaire (${selectedOrder?.currency ?? "MGA"})`} type="number" min="0" step="0.01" value={item.unit_cost} onChange={(event) => updateItem(index, { unit_cost: event.target.value })} error={errors[`items.${index}.unit_cost`]?.[0]} /></div><p className="text-xs text-slate-600">Compté en unité de base : {formatQuantity(Number(item.observed_quantity || 0) * Number(item.conversion_factor || 1))} · Endommagé : {formatQuantity(Number(item.damaged_quantity || 0) * Number(item.conversion_factor || 1))}</p><Field label="Observation de ligne" value={item.observations} onChange={(event) => updateItem(index, { observations: event.target.value })} error={errors[`items.${index}.observations`]?.[0]} /></article>)}
                {errors.items?.[0] && <p role="alert" className="text-sm text-rose-700">{errors.items[0]}</p>}
            </section>
            <footer className="flex flex-wrap justify-end gap-3"><Link to="/admin/purchases/receipts" className="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Annuler</Link><button type="submit" disabled={saving || !canSave} className="rounded-xl bg-emerald-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-50">{saving ? "Enregistrement…" : "Enregistrer le brouillon"}</button></footer>
        </form>}
    </div>;
}

function Field({ name, label, value, onChange, error, type = "text", required = false, ...props }) {
    return <label className="block space-y-1.5 text-sm font-medium text-slate-700">{label}<input name={name} type={type} value={value ?? ""} onChange={onChange} required={required} {...props} className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />{error && <span className="block text-xs text-rose-700">{error}</span>}</label>;
}

function formatQuantity(value) {
    return new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 6 }).format(Number(value ?? 0));
}
