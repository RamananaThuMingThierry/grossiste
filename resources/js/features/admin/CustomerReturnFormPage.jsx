import React, { useEffect, useState } from "react";
import axios from "axios";
import { Link, useLocation, useNavigate, useSearchParams } from "react-router-dom";

const blankForm = () => ({ delivery_note_encrypted_id: "", return_date: new Date().toISOString().slice(0, 10), reason: "", notes: "", items: [] });

export function CustomerReturnFormPage() {
    const [params] = useSearchParams();
    const navigate = useNavigate();
    const location = useLocation();
    const listPath = location.pathname.startsWith("/cashier/") ? "/cashier/returns" : "/admin/sales/returns";
    const encryptedId = params.get("encrypted_id");
    const [form, setForm] = useState(blankForm);
    const [deliveryNotes, setDeliveryNotes] = useState([]);
    const [deliveryNote, setDeliveryNote] = useState(null);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [editing, setEditing] = useState(false);
    const [error, setError] = useState("");
    const [errors, setErrors] = useState({});

    useEffect(() => {
        let active = true;
        async function load() {
            try {
                const { data: options } = await axios.get("/api/admin/customer-returns/options");
                if (!active) return;
                setDeliveryNotes(options.delivery_notes);
                if (!encryptedId) return;
                const { data } = await axios.get("/api/admin/customer-returns/details", { params: { encrypted_id: encryptedId } });
                if (!active) return;
                const customerReturn = data.customer_return;
                const selected = options.delivery_notes.find((note) => note.encrypted_id === customerReturn.delivery_note?.encrypted_id) || null;
                setDeliveryNote(selected);
                setEditing(true);
                setForm({
                    delivery_note_encrypted_id: customerReturn.delivery_note?.encrypted_id || "",
                    return_date: customerReturn.return_date,
                    reason: customerReturn.reason || "",
                    notes: customerReturn.notes || "",
                    items: customerReturn.items.map((item) => ({
                        delivery_note_item_encrypted_id: item.delivery_note_item_encrypted_id,
                        document_quantity: item.document_quantity,
                        condition: item.condition || "",
                        reason: item.reason || "",
                        observations: item.observations || "",
                    })),
                });
            } catch (failure) {
                if (active) setError(failure.response?.data?.message || "Impossible de charger les bons de livraison.");
            } finally {
                if (active) setLoading(false);
            }
        }
        load();
        return () => { active = false; };
    }, [encryptedId]);

    function selectDeliveryNote(event) {
        const selected = deliveryNotes.find((note) => note.encrypted_id === event.target.value) || null;
        setDeliveryNote(selected);
        setForm((current) => ({
            ...current,
            delivery_note_encrypted_id: selected?.encrypted_id || "",
            items: (selected?.items || []).map((item) => ({ delivery_note_item_encrypted_id: item.delivery_note_item_encrypted_id, document_quantity: "", condition: "", reason: "", observations: "" })),
        }));
    }

    function updateLine(index, field, value) {
        setForm((current) => ({ ...current, items: current.items.map((item, itemIndex) => itemIndex === index ? { ...item, [field]: value } : item) }));
    }

    async function save(event) {
        event.preventDefault();
        setSaving(true);
        setError("");
        setErrors({});
        const items = form.items.filter((item) => Number(item.document_quantity) > 0);
        try {
            const payload = { ...form, items };
            if (editing) payload.encrypted_id = encryptedId;
            const response = await (editing ? axios.put("/api/admin/customer-returns", payload) : axios.post("/api/admin/customer-returns", payload));
            navigate(listPath, { state: { successMessage: response.data.message } });
        } catch (failure) {
            setErrors(failure.response?.data?.errors || {});
            setError(failure.response?.data?.message || "Le retour client n'a pas pu être enregistré.");
        } finally {
            setSaving(false);
        }
    }

    if (loading) return <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement du formulaire…</p>;

    return <div className="space-y-6">
        <nav className="text-sm text-slate-500"><Link to={listPath} className="hover:text-emerald-800">Retours clients</Link><span className="mx-2">/</span><span className="text-slate-900">{editing ? "Modifier le brouillon" : "Nouveau retour"}</span></nav>
        <header><p className="text-sm font-semibold text-emerald-800">Ventes & clients</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">{editing ? "Modifier le retour client" : "Nouveau retour client"}</h1><p className="mt-1 text-sm text-slate-500">Sélectionnez un bon de livraison validé puis les quantités retournées.</p></header>
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
        <form onSubmit={save} className="space-y-6">
            <section className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2">
                <label className="space-y-1.5 text-sm font-medium text-slate-700">Bon de livraison validé *<select required disabled={editing} value={form.delivery_note_encrypted_id} onChange={selectDeliveryNote} className="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm disabled:bg-slate-100"><option value="">Sélectionner un bon…</option>{deliveryNotes.map((note) => <option key={note.encrypted_id} value={note.encrypted_id}>{note.reference} · {note.customer} · {note.warehouse}</option>)}</select>{errors.delivery_note_encrypted_id?.[0] && <FieldError>{errors.delivery_note_encrypted_id[0]}</FieldError>}{deliveryNotes.length === 0 && <span className="block text-xs text-amber-700">Aucun bon validé avec des produits retournables.</span>}</label>
                <label className="space-y-1.5 text-sm font-medium text-slate-700">Date du retour *<input required type="date" value={form.return_date} onChange={(event) => setForm((current) => ({ ...current, return_date: event.target.value }))} className="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm" />{errors.return_date?.[0] && <FieldError>{errors.return_date[0]}</FieldError>}</label>
                <label className="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">Motif général *<textarea required value={form.reason} onChange={(event) => setForm((current) => ({ ...current, reason: event.target.value }))} rows={3} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Décrivez la raison du retour" />{errors.reason?.[0] && <FieldError>{errors.reason[0]}</FieldError>}</label>
                <label className="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">Notes<textarea value={form.notes} onChange={(event) => setForm((current) => ({ ...current, notes: event.target.value }))} rows={2} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" /></label>
            </section>
            {deliveryNote && <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div><h2 className="text-lg font-semibold text-slate-950">Articles du bon de livraison</h2><p className="mt-1 text-sm text-slate-500">Les quantités déjà retournées sont déduites du solde disponible.</p></div>{errors.items?.[0] && <FieldError>{errors.items[0]}</FieldError>}
                <div className="space-y-3">{deliveryNote.items.map((item, index) => <article key={item.delivery_note_item_encrypted_id} className="grid gap-3 rounded-xl border border-slate-200 p-4 sm:grid-cols-[minmax(0,1fr)_150px_180px]"><div><h3 className="font-semibold text-slate-900">{item.product_name}</h3><p className="mt-1 text-xs text-slate-500">{item.item_reference || "Sans référence"} · Livré : {formatQuantity(item.delivered_quantity)} {item.document_unit} · Retournable : {formatQuantity(item.remaining_quantity)} {item.document_unit}</p></div><label className="space-y-1 text-xs font-semibold text-slate-600">Quantité retournée<input type="number" min="0" max={item.remaining_quantity} step="0.000001" value={form.items[index]?.document_quantity ?? ""} onChange={(event) => updateLine(index, "document_quantity", event.target.value)} className="h-10 w-full rounded-lg border border-slate-300 px-2 text-sm font-normal" />{errors[`items.${index}.document_quantity`]?.[0] && <FieldError>{errors[`items.${index}.document_quantity`][0]}</FieldError>}</label><label className="space-y-1 text-xs font-semibold text-slate-600">État du produit<select value={form.items[index]?.condition ?? ""} onChange={(event) => updateLine(index, "condition", event.target.value)} className="h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-sm font-normal"><option value="">Non précisé</option><option value="GOOD">Bon état</option><option value="DAMAGED">Endommagé</option><option value="DEFECTIVE">Défectueux</option></select></label></article>)}</div>
            </section>}
            <div className="flex flex-wrap justify-end gap-3"><Link to={listPath} className="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700">Annuler</Link><button type="submit" disabled={saving || !deliveryNote} className="rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Enregistrement…" : editing ? "Enregistrer les modifications" : "Enregistrer en brouillon"}</button></div>
        </form>
    </div>;
}

function FieldError({ children }) { return <span className="block text-xs font-normal text-rose-700">{children}</span>; }
function formatQuantity(value) { return new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 6 }).format(Number(value || 0)); }
