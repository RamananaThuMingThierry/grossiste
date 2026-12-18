import React, { useEffect, useMemo, useState } from "react";
import axios from "axios";
import { Link, useNavigate, useSearchParams } from "react-router-dom";

const initialForm = () => ({ goods_receipt_encrypted_id: "", return_date: new Date().toISOString().slice(0, 10), reason: "", notes: "", items: [] });

export function SupplierReturnFormPage() {
    const [params] = useSearchParams();
    const navigate = useNavigate();
    const encryptedId = params.get("encrypted_id");
    const [form, setForm] = useState(initialForm);
    const [receipts, setReceipts] = useState([]);
    const [receipt, setReceipt] = useState(null);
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
                const optionsResponse = await axios.get("/api/admin/supplier-returns/options");
                const availableReceipts = optionsResponse.data.goods_receipts;
                if (!active) return;
                setReceipts(availableReceipts);
                if (encryptedId) {
                    const detailResponse = await axios.get("/api/admin/supplier-returns/details", { params: { encrypted_id: encryptedId } });
                    if (!active) return;
                    const supplierReturn = detailResponse.data.supplier_return;
                    const selected = availableReceipts.find((item) => item.encrypted_id === supplierReturn.goods_receipt?.encrypted_id) || null;
                    setReceipt(selected);
                    setEditing(true);
                    setForm({
                        goods_receipt_encrypted_id: supplierReturn.goods_receipt?.encrypted_id || "",
                        return_date: supplierReturn.return_date,
                        reason: supplierReturn.reason || "",
                        notes: supplierReturn.notes || "",
                        items: supplierReturn.items.map((line) => ({
                            goods_receipt_item_encrypted_id: line.goods_receipt_item_encrypted_id,
                            document_quantity: line.document_quantity,
                            reason: line.reason || "",
                            notes: line.notes || "",
                        })),
                    });
                }
            } catch (failure) {
                if (active) setError(failure.response?.data?.message || "Impossible de charger les réceptions fournisseurs.");
            } finally {
                if (active) setLoading(false);
            }
        }
        load();
        return () => { active = false; };
    }, [encryptedId]);

    const total = useMemo(() => form.items.reduce((sum, line) => {
        const source = receipt?.items.find((item) => item.goods_receipt_item_encrypted_id === line.goods_receipt_item_encrypted_id);
        return sum + Number(line.document_quantity || 0) * Number(source?.unit_cost || 0);
    }, 0), [form.items, receipt]);

    function selectReceipt(event) {
        const selected = receipts.find((item) => item.encrypted_id === event.target.value) || null;
        setReceipt(selected);
        setForm((current) => ({
            ...current,
            goods_receipt_encrypted_id: selected?.encrypted_id || "",
            items: (selected?.items || []).map((line) => ({ goods_receipt_item_encrypted_id: line.goods_receipt_item_encrypted_id, document_quantity: "", reason: "", notes: "" })),
        }));
    }

    function updateLine(index, field, value) {
        setForm((current) => ({ ...current, items: current.items.map((line, lineIndex) => lineIndex === index ? { ...line, [field]: value } : line) }));
    }

    async function save(event) {
        event.preventDefault();
        setSaving(true);
        setError("");
        setErrors({});
        const items = form.items.filter((line) => Number(line.document_quantity) > 0);
        try {
            const payload = { ...form, items };
            if (editing) payload.encrypted_id = encryptedId;
            const response = await (editing ? axios.put("/api/admin/supplier-returns", payload) : axios.post("/api/admin/supplier-returns", payload));
            navigate("/admin/purchases/returns", { state: { successMessage: response.data.message } });
        } catch (failure) {
            setErrors(failure.response?.data?.errors || {});
            setError(failure.response?.data?.message || "Le retour n’a pas pu être enregistré.");
        } finally {
            setSaving(false);
        }
    }

    if (loading) return <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement du formulaire…</p>;

    return <div className="space-y-6">
        <nav className="text-sm text-slate-500"><Link to="/admin/purchases/returns" className="hover:text-emerald-800">Retours fournisseurs</Link><span className="mx-2">/</span><span className="text-slate-900">{editing ? "Modifier le brouillon" : "Nouveau retour"}</span></nav>
        <header><p className="text-sm font-semibold text-emerald-800">Achats & fournisseurs</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">{editing ? "Modifier le retour fournisseur" : "Nouveau retour fournisseur"}</h1><p className="mt-1 text-sm text-slate-500">Choisissez une réception vérifiée puis indiquez les quantités à retourner.</p></header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
        <form onSubmit={save} className="space-y-6">
            <section className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2">
                <label className="space-y-1.5 text-sm font-medium text-slate-700">Réception vérifiée *<select required disabled={editing} value={form.goods_receipt_encrypted_id} onChange={selectReceipt} className="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm disabled:bg-slate-100"><option value="">Sélectionner une réception…</option>{receipts.map((item) => <option key={item.encrypted_id} value={item.encrypted_id}>{item.reference} · {item.supplier} · {item.warehouse}</option>)}</select>{errors.goods_receipt_encrypted_id?.[0] && <FieldError>{errors.goods_receipt_encrypted_id[0]}</FieldError>}{receipts.length === 0 && <span className="block text-xs text-amber-700">Aucune réception vérifiée avec des produits encore disponibles au retour.</span>}</label>
                <label className="space-y-1.5 text-sm font-medium text-slate-700">Date du retour *<input required type="date" name="return_date" value={form.return_date} onChange={(event) => setForm((current) => ({ ...current, return_date: event.target.value }))} className="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm" />{errors.return_date?.[0] && <FieldError>{errors.return_date[0]}</FieldError>}</label>
                <label className="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">Motif général *<textarea required name="reason" value={form.reason} onChange={(event) => setForm((current) => ({ ...current, reason: event.target.value }))} rows={3} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Décrivez la raison du retour" />{errors.reason?.[0] && <FieldError>{errors.reason[0]}</FieldError>}</label>
                <label className="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">Notes<textarea name="notes" value={form.notes} onChange={(event) => setForm((current) => ({ ...current, notes: event.target.value }))} rows={2} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" /></label>
            </section>
            {receipt && <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div><h2 className="text-lg font-semibold text-slate-950">Produits de la réception</h2><p className="mt-1 text-sm text-slate-500">Saisissez une quantité seulement pour les articles à retourner. Les quantités déjà retournées sont déduites du solde.</p></div>
                {errors.items?.[0] && <FieldError>{errors.items[0]}</FieldError>}
                <div className="space-y-3">{receipt.items.map((line, index) => <article key={line.goods_receipt_item_encrypted_id} className="grid gap-3 rounded-xl border border-slate-200 p-4 sm:grid-cols-[minmax(0,1fr)_140px_180px]"><div><h3 className="font-semibold text-slate-900">{line.product_name}</h3><p className="mt-1 text-xs text-slate-500">{line.item_reference || "Sans référence"} · Reçu : {formatQuantity(line.received_quantity)} {line.document_unit} · Disponible : {formatQuantity(line.remaining_quantity)} {line.document_unit}</p><p className="mt-1 text-xs text-slate-500">Coût unitaire : {formatMoney(line.unit_cost, receipt.currency)} / {line.document_unit}</p></div><label className="space-y-1 text-xs font-semibold text-slate-600">Quantité à retourner<input type="number" min="0" max={line.remaining_quantity} step="0.000001" value={form.items[index]?.document_quantity ?? ""} onChange={(event) => updateLine(index, "document_quantity", event.target.value)} className="h-10 w-full rounded-lg border border-slate-300 px-2 text-sm font-normal" />{errors[`items.${index}.document_quantity`]?.[0] && <FieldError>{errors[`items.${index}.document_quantity`][0]}</FieldError>}</label><label className="space-y-1 text-xs font-semibold text-slate-600">Motif de la ligne<input type="text" value={form.items[index]?.reason ?? ""} onChange={(event) => updateLine(index, "reason", event.target.value)} placeholder="Facultatif" className="h-10 w-full rounded-lg border border-slate-300 px-2 text-sm font-normal" /></label></article>)}</div>
                <div className="flex justify-end border-t border-slate-100 pt-4 text-sm"><span className="font-semibold text-slate-700">Valeur estimée : <strong className="text-slate-950">{formatMoney(total, receipt.currency)}</strong></span></div>
            </section>}
            <div className="flex flex-wrap justify-end gap-3"><Link to="/admin/purchases/returns" className="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700">Retour</Link><button type="submit" disabled={saving || !receipt} className="rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Enregistrement…" : editing ? "Enregistrer les modifications" : "Enregistrer en brouillon"}</button></div>
        </form>
    </div>;
}

function FieldError({ children }) { return <span className="block text-xs font-normal text-rose-700">{children}</span>; }
function formatQuantity(value) { return new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 6 }).format(Number(value || 0)); }
function formatMoney(value, currency) { return new Intl.NumberFormat("fr-FR", { style: "currency", currency: currency || "MGA", maximumFractionDigits: 2 }).format(Number(value || 0)); }
