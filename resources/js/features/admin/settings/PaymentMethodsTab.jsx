import React, { useEffect, useState } from "react";
import axios from "axios";

const emptyPaymentMethod = {
    code: "",
    name: "",
    type: "CASH",
    description: "",
    icon: "",
    color: "",
    requires_reference: false,
    requires_attachment: false,
    is_active: true,
    sort_order: 0,
};

export function PaymentMethodsTab() {
    const [paymentMethods, setPaymentMethods] = useState([]);
    const [types, setTypes] = useState([]);
    const [abilities, setAbilities] = useState({ create: false, update: false, delete: false });
    const [paymentMethod, setPaymentMethod] = useState(emptyPaymentMethod);
    const [editingId, setEditingId] = useState(null);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [paymentMethodToDelete, setPaymentMethodToDelete] = useState(null);
    const [isLoading, setIsLoading] = useState(true);
    const [isSaving, setIsSaving] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);
    const [feedback, setFeedback] = useState(null);
    const [validationErrors, setValidationErrors] = useState({});

    async function loadPaymentMethods() {
        try {
            const { data } = await axios.get("/api/admin/settings/payment-methods");
            setPaymentMethods(data.payment_methods);
            setTypes(data.types);
            setAbilities(data.abilities);
        } catch {
            setFeedback({ type: "error", message: "Impossible de charger les moyens de paiement." });
        } finally {
            setIsLoading(false);
        }
    }

    useEffect(() => {
        loadPaymentMethods();
    }, []);

    function openCreateForm() {
        setPaymentMethod(emptyPaymentMethod);
        setEditingId(null);
        setValidationErrors({});
        setIsFormOpen(true);
    }

    function openEditForm(item) {
        setPaymentMethod({ ...emptyPaymentMethod, ...item });
        setEditingId(item.encrypted_id);
        setValidationErrors({});
        setIsFormOpen(true);
    }

    function updateField(event) {
        const { name, value, checked, type } = event.target;
        setPaymentMethod((current) => ({ ...current, [name]: type === "checkbox" ? checked : value }));
    }

    async function handleSubmit(event) {
        event.preventDefault();
        setIsSaving(true);
        setFeedback(null);
        setValidationErrors({});

        try {
            const payload = { ...paymentMethod, ...(editingId ? { encrypted_id: editingId } : {}) };
            const { data } = editingId
                ? await axios.put("/api/admin/settings/payment-methods", payload)
                : await axios.post("/api/admin/settings/payment-methods", payload);
            setFeedback({ type: "success", message: data.message });
            setIsFormOpen(false);
            await loadPaymentMethods();
        } catch (error) {
            setValidationErrors(error.response?.data?.errors ?? {});
            setFeedback({ type: "error", message: "Le moyen de paiement n’a pas pu être enregistré. Vérifiez les champs indiqués." });
        } finally {
            setIsSaving(false);
        }
    }

    async function confirmDeletePaymentMethod() {
        if (!paymentMethodToDelete) {
            return;
        }

        setIsDeleting(true);
        setFeedback(null);
        try {
            const { data } = await axios.delete("/api/admin/settings/payment-methods", {
                data: { encrypted_id: paymentMethodToDelete.encrypted_id },
            });
            setFeedback({ type: "success", message: data.message });
            setPaymentMethodToDelete(null);
            await loadPaymentMethods();
        } catch {
            setFeedback({ type: "error", message: "Le moyen de paiement n’a pas pu être supprimé." });
        } finally {
            setIsDeleting(false);
        }
    }

    if (isLoading) {
        return <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement des moyens de paiement…</p>;
    }

    return (
        <div className="space-y-5">
            {feedback && (
                <p className={`rounded-xl px-4 py-3 text-sm ${feedback.type === "success" ? "bg-emerald-50 text-emerald-800" : "bg-rose-50 text-rose-800"}`} role={feedback.type === "error" ? "alert" : "status"}>
                    {feedback.message}
                </p>
            )}

            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                    <div>
                        <h3 className="font-semibold text-slate-950">Moyens de paiement</h3>
                        <p className="mt-1 text-sm text-slate-500">Configurez les moyens proposés lors de l’enregistrement des paiements.</p>
                    </div>
                    {abilities.create && (
                        <button type="button" onClick={openCreateForm} className="inline-flex h-10 items-center justify-center rounded-xl bg-emerald-800 px-4 text-sm font-semibold text-white transition hover:bg-emerald-900">
                            Ajouter un moyen de paiement
                        </button>
                    )}
                </div>

                <div className="grid gap-4 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-3">
                    {paymentMethods.map((item) => (
                        <article key={item.encrypted_id} className="flex min-h-56 flex-col justify-between gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-200 hover:shadow-md">
                            <div className="space-y-4">
                                <div className="flex items-start justify-between gap-3">
                                    <div className="flex min-w-0 items-center gap-3">
                                        <PaymentMethodIcon icon={item.icon} color={item.color} />
                                        <div className="min-w-0">
                                            <p className="text-xs font-semibold uppercase tracking-wide text-slate-400">{item.type_label}</p>
                                            <h4 className="mt-1 truncate text-lg font-semibold text-slate-950">{item.name}</h4>
                                        </div>
                                    </div>
                                    <span className={`shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold ${item.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-500"}`}>{item.is_active ? "Actif" : "Inactif"}</span>
                                </div>
                                <span className="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-semibold text-slate-600">{item.code}</span>
                                {item.description && <p className="line-clamp-2 text-sm text-slate-600">{item.description}</p>}
                                <div className="flex flex-wrap gap-2">
                                    {item.requires_reference && <span className="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">Référence requise</span>}
                                    {item.requires_attachment && <span className="rounded-full bg-violet-50 px-2.5 py-1 text-xs font-medium text-violet-700">Pièce jointe requise</span>}
                                    {!item.requires_reference && !item.requires_attachment && <span className="text-xs text-slate-400">Aucune pièce justificative obligatoire</span>}
                                </div>
                            </div>
                            <div className="flex justify-end gap-2 border-t border-slate-100 pt-4">
                                {abilities.update && <button type="button" onClick={() => openEditForm(item)} className="h-9 rounded-lg border border-slate-300 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Modifier</button>}
                                {abilities.delete && <button type="button" onClick={() => setPaymentMethodToDelete(item)} className="h-9 rounded-lg border border-rose-200 px-3 text-sm font-semibold text-rose-700 hover:bg-rose-50">Supprimer</button>}
                            </div>
                        </article>
                    ))}
                    {paymentMethods.length === 0 && <p className="rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-500 sm:col-span-2 xl:col-span-3">Aucun moyen de paiement n’a été créé.</p>}
                </div>
            </section>

            {isFormOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4" onClick={(event) => event.target === event.currentTarget && !isSaving && setIsFormOpen(false)}>
                    <form onSubmit={handleSubmit} role="dialog" aria-modal="true" aria-labelledby="payment-method-modal-title" className="my-auto max-h-[90vh] w-full max-w-3xl space-y-5 overflow-y-auto rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl sm:p-7">
                        <div className="flex items-center justify-between gap-4 border-b border-slate-100 pb-4">
                            <div>
                                <h4 id="payment-method-modal-title" className="text-lg font-semibold text-slate-950">{editingId ? "Modifier le moyen de paiement" : "Nouveau moyen de paiement"}</h4>
                                <p className="mt-1 text-sm text-slate-500">Renseignez les détails du moyen de paiement.</p>
                            </div>
                            <button type="button" onClick={() => setIsFormOpen(false)} disabled={isSaving} className="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 disabled:opacity-50">Fermer</button>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <PaymentMethodInput field="code" label="Code" value={paymentMethod.code} onChange={updateField} error={validationErrors.code?.[0]} required />
                            <PaymentMethodInput field="name" label="Nom" value={paymentMethod.name} onChange={updateField} error={validationErrors.name?.[0]} required />
                            <label className="space-y-2">
                                <span className="block text-sm font-medium text-slate-700">Type</span>
                                <select name="type" value={paymentMethod.type} onChange={updateField} className="h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10">
                                    {types.map((type) => <option key={type.value} value={type.value}>{type.label}</option>)}
                                </select>
                                {validationErrors.type?.[0] && <span className="text-xs text-rose-700">{validationErrors.type[0]}</span>}
                            </label>
                            <PaymentMethodInput field="icon" label="Icône (optionnel)" value={paymentMethod.icon} onChange={updateField} error={validationErrors.icon?.[0]} />
                            <PaymentMethodInput field="color" label="Couleur (optionnelle)" value={paymentMethod.color} onChange={updateField} error={validationErrors.color?.[0]} />
                            <PaymentMethodInput field="sort_order" label="Ordre d’affichage" type="number" value={paymentMethod.sort_order} onChange={updateField} error={validationErrors.sort_order?.[0]} required />
                            <label className="space-y-2 sm:col-span-2">
                                <span className="block text-sm font-medium text-slate-700">Description</span>
                                <textarea name="description" value={paymentMethod.description ?? ""} onChange={updateField} rows={2} className="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />
                                {validationErrors.description?.[0] && <span className="block text-xs text-rose-700">{validationErrors.description[0]}</span>}
                            </label>
                        </div>
                        <div className="flex flex-wrap gap-x-6 gap-y-3">
                            <PaymentMethodCheckbox name="requires_reference" label="Référence obligatoire" checked={paymentMethod.requires_reference} onChange={updateField} />
                            <PaymentMethodCheckbox name="requires_attachment" label="Pièce jointe obligatoire" checked={paymentMethod.requires_attachment} onChange={updateField} />
                            <PaymentMethodCheckbox name="is_active" label="Actif" checked={paymentMethod.is_active} onChange={updateField} />
                        </div>
                        <div className="flex justify-end gap-3 border-t border-slate-100 pt-4">
                            <button type="button" onClick={() => setIsFormOpen(false)} disabled={isSaving} className="h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50">Annuler</button>
                            <button type="submit" disabled={isSaving} className="h-10 rounded-xl bg-emerald-800 px-4 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60">{isSaving ? "Enregistrement…" : "Enregistrer"}</button>
                        </div>
                    </form>
                </div>
            )}

            {paymentMethodToDelete && (
                <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4" onClick={(event) => event.target === event.currentTarget && !isDeleting && setPaymentMethodToDelete(null)}>
                    <section role="alertdialog" aria-modal="true" aria-labelledby="delete-payment-method-title" aria-describedby="delete-payment-method-description" className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
                        <div className="flex h-11 w-11 items-center justify-center rounded-full bg-rose-50 text-lg font-bold text-rose-700" aria-hidden="true">!</div>
                        <h4 id="delete-payment-method-title" className="mt-4 text-lg font-semibold text-slate-950">Supprimer ce moyen de paiement ?</h4>
                        <p id="delete-payment-method-description" className="mt-2 text-sm leading-6 text-slate-600">Le moyen « {paymentMethodToDelete.name} » sera retiré de la liste.</p>
                        <div className="mt-6 flex justify-end gap-3">
                            <button type="button" onClick={() => setPaymentMethodToDelete(null)} disabled={isDeleting} className="h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50">Annuler</button>
                            <button type="button" onClick={confirmDeletePaymentMethod} disabled={isDeleting} className="h-10 rounded-xl bg-rose-700 px-4 text-sm font-semibold text-white hover:bg-rose-800 disabled:opacity-60">{isDeleting ? "Suppression…" : "Supprimer"}</button>
                        </div>
                    </section>
                </div>
            )}
        </div>
    );
}

function PaymentMethodIcon({ icon, color }) {
    const iconPaths = {
        banknote: <><rect x="3" y="6" width="18" height="12" rx="2" /><circle cx="12" cy="12" r="2.5" /><path d="M7 9h.01M17 15h.01" /></>,
        smartphone: <><rect x="7" y="2.5" width="10" height="19" rx="2" /><path d="M10 5h4M11 18.5h2" /></>,
        landmark: <><path d="m3 9 9-6 9 6" /><path d="M4 10h16M5 10v8m4-8v8m6-8v8m4-8v8M3 21h18M3 18h18" /></>,
        "file-text": <><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" /><path d="M14 2v6h6M8 13h8m-8 4h8" /></>,
        "credit-card": <><rect x="2.5" y="5" width="19" height="14" rx="2" /><path d="M2.5 10h19m-15 5h3" /></>,
    };

    return (
        <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-50" style={{ color: color || "#059669" }} aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" className="h-6 w-6">
                {iconPaths[icon] ?? <><circle cx="12" cy="12" r="9" /><path d="M12 7v10m3-7.5c-.6-.7-1.5-1-3-1-1.4 0-2.5.7-2.5 1.8S9.5 12 12 12s3.5.8 3.5 2-1.1 2-3.5 2c-1.3 0-2.4-.4-3-1.1" /></>}
            </svg>
        </span>
    );
}

function PaymentMethodInput({ field, label, value, onChange, error, required = false, type = "text" }) {
    return (
        <label className="space-y-2">
            <span className="block text-sm font-medium text-slate-700">{label}{required ? " *" : ""}</span>
            <input name={field} type={type} value={value ?? ""} onChange={onChange} required={required} className="h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />
            {error && <span className="block text-xs text-rose-700">{error}</span>}
        </label>
    );
}

function PaymentMethodCheckbox({ name, label, checked, onChange }) {
    return (
        <label className="flex items-center gap-2 text-sm font-medium text-slate-700">
            <input type="checkbox" name={name} checked={checked} onChange={onChange} className="h-4 w-4 rounded border-slate-300 accent-emerald-800" />
            {label}
        </label>
    );
}
