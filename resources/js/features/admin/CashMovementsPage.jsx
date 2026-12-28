import React, { useCallback, useEffect, useMemo, useState } from "react";
import axios from "axios";

function getRequestError(error) {
    return Object.values(error.response?.data?.errors ?? {}).flat().join(" ")
        || error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

function formatAmount(amount, currency) {
    return `${Number(amount).toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}`;
}

function formatDate(value) {
    if (!value) {
        return "—";
    }

    return new Intl.DateTimeFormat("fr-FR", { dateStyle: "short", timeStyle: "short" }).format(new Date(value));
}

function toFormData(payload) {
    const formData = new FormData();
    Object.entries(payload).forEach(([key, value]) => {
        if (value !== null && value !== undefined && value !== "") {
            formData.append(key, value);
        }
    });

    return formData;
}

const emptyMovement = {
    cash_session_encrypted_id: "",
    cash_movement_type_encrypted_id: "",
    payment_method_encrypted_id: "",
    amount: "",
    document_reference: "",
    external_reference: "",
    description: "",
    reason: "",
    attachment: null,
};

export function CashMovementsPage() {
    const [movements, setMovements] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [direction, setDirection] = useState("");
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const [success, setSuccess] = useState("");
    const [options, setOptions] = useState({ sessions: [], movement_types: [], payment_methods: [] });
    const [modalOpen, setModalOpen] = useState(false);
    const [reverseMovement, setReverseMovement] = useState(null);
    const [form, setForm] = useState(emptyMovement);
    const [reverseForm, setReverseForm] = useState({ reversal_type_encrypted_id: "", reason: "", document_reference: "", external_reference: "", description: "", attachment: null });

    const selectedType = options.movement_types.find((type) => type.encrypted_id === form.cash_movement_type_encrypted_id);
    const selectedPaymentMethod = options.payment_methods.find((method) => method.encrypted_id === form.payment_method_encrypted_id);
    const reversalTypes = useMemo(() => options.movement_types.filter((type) => type.direction !== reverseMovement?.direction), [options.movement_types, reverseMovement]);
    const selectedReversalType = reversalTypes.find((type) => type.encrypted_id === reverseForm.reversal_type_encrypted_id);

    const loadMovements = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/cash/movements", {
                params: { search, direction: direction || undefined, page, per_page: 20 },
            });
            setMovements(data.data);
            setMeta(data.meta);
            setAbilities(data.abilities);
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setLoading(false);
        }
    }, [direction, page, search]);

    useEffect(() => {
        loadMovements();
    }, [loadMovements]);

    async function loadOptions() {
        const { data } = await axios.get("/api/admin/cash/movements/options");
        setOptions(data);

        return data;
    }

    async function openCreateModal() {
        setError("");
        setSuccess("");

        try {
            const data = await loadOptions();
            setForm({
                ...emptyMovement,
                cash_session_encrypted_id: data.sessions[0]?.encrypted_id ?? "",
                cash_movement_type_encrypted_id: data.movement_types[0]?.encrypted_id ?? "",
                payment_method_encrypted_id: data.payment_methods[0]?.encrypted_id ?? "",
            });
            setModalOpen(true);
        } catch (requestError) {
            setError(getRequestError(requestError));
        }
    }

    async function submitMovement(event) {
        event.preventDefault();
        setSaving(true);
        setError("");

        try {
            const { data } = await axios.post("/api/admin/cash/movements", toFormData(form));
            setModalOpen(false);
            setSuccess(data.message);
            setPage(1);
            await loadMovements();
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setSaving(false);
        }
    }

    async function openReverseModal(movement) {
        setError("");

        try {
            const data = await loadOptions();
            setReverseMovement(movement);
            const reverseType = data.movement_types.find((type) => type.direction !== movement.direction);
            setReverseForm({
                reversal_type_encrypted_id: reverseType?.encrypted_id ?? "",
                reason: "",
                document_reference: movement.document_reference ?? "",
                external_reference: "",
                description: "",
                attachment: null,
            });
        } catch (requestError) {
            setError(getRequestError(requestError));
        }
    }

    async function submitReversal(event) {
        event.preventDefault();
        if (!reverseMovement) {
            return;
        }

        setSaving(true);
        setError("");

        try {
            const { data } = await axios.post("/api/admin/cash/movements/reverse", toFormData({
                encrypted_id: reverseMovement.encrypted_id,
                ...reverseForm,
            }));
            setReverseMovement(null);
            setSuccess(data.message);
            await loadMovements();
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setSaving(false);
        }
    }

    return (
        <section className="space-y-6">
            <header className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Mouvements de caisse</h1>
                    <p className="mt-2 text-sm text-slate-600">Consultez les opérations des sessions ouvertes et enregistrez leurs contre-passations.</p>
                </div>
                {abilities.create && <button type="button" onClick={openCreateModal} className="h-11 rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white hover:bg-emerald-900">Nouveau mouvement</button>}
            </header>

            {error && !modalOpen && !reverseMovement && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
            {success && <p role="status" className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{success}</p>}

            <div className="flex flex-wrap gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <input aria-label="Rechercher un mouvement" placeholder="Référence, session, type ou utilisateur" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} className="h-10 min-w-64 flex-1 rounded-lg border border-slate-300 px-3 text-sm" />
                <select aria-label="Filtrer par sens" value={direction} onChange={(event) => { setDirection(event.target.value); setPage(1); }} className="h-10 rounded-lg border border-slate-300 px-3 text-sm">
                    <option value="">Entrées et sorties</option>
                    <option value="IN">Entrées</option>
                    <option value="OUT">Sorties</option>
                </select>
            </div>

            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[1100px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-4">Mouvement</th><th className="px-5 py-4">Session / caisse</th><th className="px-5 py-4">Type</th><th className="px-5 py-4">Paiement</th><th className="px-5 py-4">Montant</th><th className="px-5 py-4">Créé par</th><th className="px-5 py-4 text-right">Actions</th></tr></thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? (
                                <tr><td colSpan="7" className="px-5 py-12 text-center text-slate-500">Chargement des mouvements…</td></tr>
                            ) : movements.length === 0 ? (
                                <tr><td colSpan="7" className="px-5 py-12 text-center text-slate-500">Aucun mouvement trouvé.</td></tr>
                            ) : movements.map((movement) => (
                                <tr key={movement.encrypted_id}>
                                    <td className="px-5 py-4"><p className="font-semibold text-slate-900">{movement.reference}</p><p className="mt-1 text-xs text-slate-500">{formatDate(movement.occurred_at)}</p>{movement.reversal_of_reference && <p className="mt-1 text-xs text-blue-700">Contre-passation de {movement.reversal_of_reference}</p>}{movement.reversed_by_reference && <p className="mt-1 text-xs text-amber-700">Contre-passé par {movement.reversed_by_reference}</p>}</td>
                                    <td className="px-5 py-4"><p className="font-medium text-slate-800">{movement.cash_session?.reference}</p><p className="mt-1 text-xs text-slate-500">{movement.cash_session?.cash_register} · {movement.cash_session?.user}</p></td>
                                    <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${movement.direction === "IN" ? "bg-emerald-50 text-emerald-800" : "bg-amber-50 text-amber-800"}`}>{movement.direction_label}</span><p className="mt-1 text-xs text-slate-600">{movement.movement_type?.name}</p></td>
                                    <td className="px-5 py-4 text-slate-700">{movement.payment_method?.name ?? "—"}</td>
                                    <td className="px-5 py-4 font-semibold text-slate-900">{formatAmount(movement.amount, movement.currency)}</td>
                                    <td className="px-5 py-4 text-slate-700">{movement.created_by ?? "—"}</td>
                                    <td className="px-5 py-4 text-right"><div className="flex justify-end gap-2">{movement.attachment_url && <a href={movement.attachment_url} className="rounded-md px-2 py-1 text-sm font-semibold text-slate-700 hover:bg-slate-100">Justificatif</a>}{abilities.reverse && !movement.is_reversal && !movement.is_reversed && movement.cash_session?.status === "OPEN" && <button type="button" disabled={saving} onClick={() => openReverseModal(movement)} className="rounded-md px-2 py-1 text-sm font-semibold text-rose-700 hover:bg-rose-50 disabled:opacity-50">Contre-passer</button>}</div></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div className="flex items-center justify-between border-t border-slate-100 px-5 py-3 text-sm text-slate-600"><span>{meta.total} mouvement(s)</span><div className="flex items-center gap-3"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="disabled:opacity-40">Précédent</button><span>{meta.current_page} / {meta.last_page}</span><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="disabled:opacity-40">Suivant</button></div></div>
            </div>

            {modalOpen && <div className="fixed inset-0 z-[70] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setModalOpen(false); }}><section role="dialog" aria-modal="true" aria-labelledby="cash-movement-title" className="my-auto w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl sm:p-8"><h2 id="cash-movement-title" className="text-xl font-semibold text-slate-950">Nouveau mouvement de caisse</h2><form onSubmit={submitMovement} className="mt-6 space-y-4">
                <div className="grid gap-4 sm:grid-cols-2">
                    <label className="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">Session<select required value={form.cash_session_encrypted_id} onChange={(event) => setForm((current) => ({ ...current, cash_session_encrypted_id: event.target.value }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal"><option value="">Choisir une session ouverte</option>{options.sessions.map((session) => <option key={session.encrypted_id} value={session.encrypted_id}>{session.reference} · {session.cash_register} · {session.user}</option>)}</select></label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700">Type de mouvement<select required value={form.cash_movement_type_encrypted_id} onChange={(event) => setForm((current) => ({ ...current, cash_movement_type_encrypted_id: event.target.value }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal"><option value="">Choisir un type</option>{options.movement_types.map((type) => <option key={type.encrypted_id} value={type.encrypted_id}>{type.direction === "IN" ? "Entrée" : "Sortie"} · {type.name}</option>)}</select></label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700">Mode de paiement<select required value={form.payment_method_encrypted_id} onChange={(event) => setForm((current) => ({ ...current, payment_method_encrypted_id: event.target.value }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal"><option value="">Choisir un mode</option>{options.payment_methods.map((method) => <option key={method.encrypted_id} value={method.encrypted_id}>{method.name}</option>)}</select></label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700">Montant<input required min="0.01" step="0.01" type="number" value={form.amount} onChange={(event) => setForm((current) => ({ ...current, amount: event.target.value }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal" /></label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700">Référence du document<input maxLength="100" value={form.document_reference} onChange={(event) => setForm((current) => ({ ...current, document_reference: event.target.value }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal" /></label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700">Référence externe{selectedPaymentMethod?.requires_reference && " *"}<input required={selectedPaymentMethod?.requires_reference} maxLength="255" value={form.external_reference} onChange={(event) => setForm((current) => ({ ...current, external_reference: event.target.value }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal" /></label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">Description<textarea rows="2" maxLength="10000" value={form.description} onChange={(event) => setForm((current) => ({ ...current, description: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">Motif{selectedType?.requires_reason && " *"}<textarea required={selectedType?.requires_reason} rows="2" maxLength="5000" value={form.reason} onChange={(event) => setForm((current) => ({ ...current, reason: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">Justificatif{(selectedType?.requires_attachment || selectedPaymentMethod?.requires_attachment) && " *"}<input required={selectedType?.requires_attachment || selectedPaymentMethod?.requires_attachment} type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx" onChange={(event) => setForm((current) => ({ ...current, attachment: event.target.files?.[0] ?? null }))} className="block w-full text-sm font-normal text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-medium file:text-slate-700" /></label>
                </div>
                {error && <p role="alert" className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">{error}</p>}
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" onClick={() => setModalOpen(false)} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-700">Annuler</button><button disabled={saving || options.sessions.length === 0 || options.movement_types.length === 0 || options.payment_methods.length === 0} className="h-10 rounded-lg bg-emerald-800 px-4 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Enregistrement…" : "Enregistrer"}</button></div>
            </form></section></div>}

            {reverseMovement && <div className="fixed inset-0 z-[70] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setReverseMovement(null); }}><section role="dialog" aria-modal="true" aria-labelledby="reverse-cash-movement-title" className="my-auto w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl sm:p-8"><h2 id="reverse-cash-movement-title" className="text-xl font-semibold text-slate-950">Contre-passer {reverseMovement.reference}</h2><p className="mt-2 text-sm text-slate-600">Une nouvelle écriture de sens opposé sera créée pour {formatAmount(reverseMovement.amount, reverseMovement.currency)}.</p><form onSubmit={submitReversal} className="mt-5 space-y-4">
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">Type de contre-passation<select required value={reverseForm.reversal_type_encrypted_id} onChange={(event) => setReverseForm((current) => ({ ...current, reversal_type_encrypted_id: event.target.value }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal"><option value="">Choisir le type opposé</option>{reversalTypes.map((type) => <option key={type.encrypted_id} value={type.encrypted_id}>{type.name}</option>)}</select></label>
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">Motif requis<textarea required rows="3" maxLength="5000" value={reverseForm.reason} onChange={(event) => setReverseForm((current) => ({ ...current, reason: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label>
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">Référence externe<input required={reverseMovement.payment_method?.requires_reference} maxLength="255" value={reverseForm.external_reference} onChange={(event) => setReverseForm((current) => ({ ...current, external_reference: event.target.value }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal" /></label>
                {(selectedReversalType?.requires_attachment || reverseMovement.payment_method?.requires_attachment) && <label className="block space-y-1.5 text-sm font-medium text-slate-700">Justificatif requis<input required type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx" onChange={(event) => setReverseForm((current) => ({ ...current, attachment: event.target.files?.[0] ?? null }))} className="block w-full text-sm font-normal text-slate-600" /></label>}
                {error && <p role="alert" className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">{error}</p>}
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" onClick={() => setReverseMovement(null)} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-700">Retour</button><button disabled={saving || reversalTypes.length === 0} className="h-10 rounded-lg bg-rose-700 px-4 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Contre-passation…" : "Confirmer"}</button></div>
            </form></section></div>}
        </section>
    );
}
