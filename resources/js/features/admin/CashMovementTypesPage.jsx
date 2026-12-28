import React, { useCallback, useEffect, useMemo, useState } from "react";
import axios from "axios";

const emptyType = {
    code: "",
    name: "",
    direction: "IN",
    description: "",
    requires_reason: true,
    requires_attachment: false,
    is_active: true,
    sort_order: 0,
};

function getRequestError(error) {
    return Object.values(error.response?.data?.errors ?? {}).flat().join(" ")
        || error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

export function CashMovementTypesPage() {
    const [movementTypes, setMovementTypes] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [search, setSearch] = useState("");
    const [status, setStatus] = useState("");
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [form, setForm] = useState(emptyType);

    const filteredTypes = useMemo(() => {
        const normalizedSearch = search.trim().toLocaleLowerCase();

        return movementTypes.filter((movementType) => {
            const matchesSearch = `${movementType.code} ${movementType.name} ${movementType.description ?? ""}`
                .toLocaleLowerCase().includes(normalizedSearch);
            const matchesStatus = status === "" || String(movementType.is_active) === status;

            return matchesSearch && matchesStatus;
        });
    }, [movementTypes, search, status]);

    const loadMovementTypes = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/cash/movement-types");
            setMovementTypes(data.cash_movement_types);
            setAbilities(data.abilities);
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => {
        loadMovementTypes();
    }, [loadMovementTypes]);

    function openCreateModal() {
        setEditing(null);
        setForm({ ...emptyType, sort_order: movementTypes.length });
        setModalOpen(true);
        setError("");
    }

    function openEditModal(movementType) {
        setEditing(movementType);
        setForm({
            code: movementType.code,
            name: movementType.name,
            direction: movementType.direction,
            description: movementType.description ?? "",
            requires_reason: movementType.requires_reason,
            requires_attachment: movementType.requires_attachment,
            is_active: movementType.is_active,
            sort_order: movementType.sort_order,
        });
        setModalOpen(true);
        setError("");
    }

    async function submitForm(event) {
        event.preventDefault();
        setSaving(true);
        setError("");

        try {
            const payload = { ...form, code: form.code.trim().toUpperCase(), sort_order: Number(form.sort_order) };
            if (editing) {
                await axios.put("/api/admin/cash/movement-types", { ...payload, encrypted_id: editing.encrypted_id });
            } else {
                await axios.post("/api/admin/cash/movement-types", payload);
            }

            setModalOpen(false);
            await loadMovementTypes();
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setSaving(false);
        }
    }

    async function deleteMovementType() {
        if (!deleteTarget) {
            return;
        }

        setSaving(true);
        setError("");

        try {
            await axios.delete("/api/admin/cash/movement-types", { data: { encrypted_id: deleteTarget.encrypted_id } });
            setDeleteTarget(null);
            await loadMovementTypes();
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
                    <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Types de mouvement de caisse</h1>
                    <p className="mt-2 text-sm text-slate-600">Définissez les entrées et sorties disponibles lors d’un mouvement de caisse.</p>
                </div>
                {abilities.create && <button type="button" onClick={openCreateModal} className="h-11 rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white hover:bg-emerald-900">Nouveau type</button>}
            </header>

            {error && !modalOpen && !deleteTarget && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}

            <div className="flex flex-wrap gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <input aria-label="Rechercher un type de mouvement" placeholder="Rechercher par code ou nom" value={search} onChange={(event) => setSearch(event.target.value)} className="h-10 min-w-64 flex-1 rounded-lg border border-slate-300 px-3 text-sm" />
                <select aria-label="Filtrer par statut" value={status} onChange={(event) => setStatus(event.target.value)} className="h-10 rounded-lg border border-slate-300 px-3 text-sm">
                    <option value="">Tous les statuts</option>
                    <option value="true">Actifs</option>
                    <option value="false">Inactifs</option>
                </select>
            </div>

            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[900px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr><th className="px-5 py-4">Type</th><th className="px-5 py-4">Sens</th><th className="px-5 py-4">Exigences</th><th className="px-5 py-4">Ordre</th><th className="px-5 py-4">Statut</th><th className="px-5 py-4 text-right">Actions</th></tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? (
                                <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Chargement des types…</td></tr>
                            ) : filteredTypes.length === 0 ? (
                                <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Aucun type de mouvement trouvé.</td></tr>
                            ) : filteredTypes.map((movementType) => (
                                <tr key={movementType.encrypted_id}>
                                    <td className="px-5 py-4"><p className="font-semibold text-slate-900">{movementType.name}{movementType.is_system && <span className="ml-2 rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-800">Système</span>}</p><p className="mt-1 text-xs text-slate-500">{movementType.code}</p>{movementType.description && <p className="mt-1 max-w-md text-xs text-slate-500">{movementType.description}</p>}</td>
                                    <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${movementType.direction === "IN" ? "bg-emerald-50 text-emerald-800" : "bg-amber-50 text-amber-800"}`}>{movementType.direction_label}</span></td>
                                    <td className="px-5 py-4 text-slate-600">{movementType.requires_reason ? "Motif requis" : "Motif facultatif"}<br />{movementType.requires_attachment ? "Pièce jointe requise" : "Pièce jointe facultative"}</td>
                                    <td className="px-5 py-4 text-slate-700">{movementType.sort_order}</td>
                                    <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${movementType.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-600"}`}>{movementType.is_active ? "Actif" : "Inactif"}</span></td>
                                    <td className="px-5 py-4 text-right"><div className="flex justify-end gap-2">{abilities.update && <button type="button" onClick={() => openEditModal(movementType)} className="rounded-md px-2 py-1 text-sm font-semibold text-blue-700 hover:bg-blue-50">Modifier</button>}{abilities.delete && !movementType.is_system && <button type="button" onClick={() => setDeleteTarget(movementType)} className="rounded-md px-2 py-1 text-sm font-semibold text-rose-700 hover:bg-rose-50">Supprimer</button>}</div></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div className="border-t border-slate-100 px-5 py-3 text-sm text-slate-500">{filteredTypes.length} type(s)</div>
            </div>

            {modalOpen && <div className="fixed inset-0 z-[70] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setModalOpen(false); }}><section role="dialog" aria-modal="true" aria-labelledby="cash-movement-type-title" className="my-auto w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl sm:p-8"><h2 id="cash-movement-type-title" className="text-xl font-semibold text-slate-950">{editing ? "Modifier le type" : "Nouveau type de mouvement"}</h2><form onSubmit={submitForm} className="mt-6 space-y-5">
                <div className="grid gap-4 sm:grid-cols-2">
                    <label className="space-y-1.5 text-sm font-medium text-slate-700">Code<input required maxLength="50" disabled={editing?.is_system} value={form.code} onChange={(event) => setForm((current) => ({ ...current, code: event.target.value.toUpperCase() }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal disabled:bg-slate-100" /></label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700">Nom<input required maxLength="100" value={form.name} onChange={(event) => setForm((current) => ({ ...current, name: event.target.value }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal" /></label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700">Sens<select required disabled={editing?.is_system} value={form.direction} onChange={(event) => setForm((current) => ({ ...current, direction: event.target.value }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal disabled:bg-slate-100"><option value="IN">Entrée</option><option value="OUT">Sortie</option></select></label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700">Ordre d’affichage<input required min="0" type="number" value={form.sort_order} onChange={(event) => setForm((current) => ({ ...current, sort_order: event.target.value }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal" /></label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">Description<textarea rows="3" maxLength="10000" value={form.description} onChange={(event) => setForm((current) => ({ ...current, description: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label>
                </div>
                <div className="grid gap-3 sm:grid-cols-2">
                    <label className="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" checked={form.requires_reason} onChange={(event) => setForm((current) => ({ ...current, requires_reason: event.target.checked }))} />Motif obligatoire</label>
                    <label className="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" checked={form.requires_attachment} onChange={(event) => setForm((current) => ({ ...current, requires_attachment: event.target.checked }))} />Pièce jointe obligatoire</label>
                    <label className="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" checked={form.is_active} onChange={(event) => setForm((current) => ({ ...current, is_active: event.target.checked }))} />Type actif</label>
                </div>
                {error && <p role="alert" className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">{error}</p>}
                {editing?.is_system && <p className="rounded-lg bg-blue-50 px-3 py-2 text-sm text-blue-800">Le code et le sens d’un type système sont verrouillés.</p>}
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" onClick={() => setModalOpen(false)} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-700">Annuler</button><button disabled={saving} className="h-10 rounded-lg bg-emerald-800 px-4 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Enregistrement…" : "Enregistrer"}</button></div>
            </form></section></div>}

            {deleteTarget && <div className="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setDeleteTarget(null); }}><section role="alertdialog" aria-modal="true" aria-labelledby="delete-cash-movement-type-title" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"><h2 id="delete-cash-movement-type-title" className="text-lg font-semibold text-slate-950">Supprimer ce type ?</h2><p className="mt-2 text-sm text-slate-600">Le type « {deleteTarget.name} » sera archivé et ne sera plus proposé pour les nouveaux mouvements.</p>{error && <p role="alert" className="mt-4 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">{error}</p>}<div className="mt-6 flex justify-end gap-3"><button type="button" onClick={() => setDeleteTarget(null)} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-700">Annuler</button><button type="button" disabled={saving} onClick={deleteMovementType} className="h-10 rounded-lg bg-rose-700 px-4 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Suppression…" : "Supprimer"}</button></div></section></div>}
        </section>
    );
}
