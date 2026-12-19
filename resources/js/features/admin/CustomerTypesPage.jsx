import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";

const blankForm = { code: "", name: "", description: "", sort_order: 0, is_active: true };

function requestErrorMessage(error) {
    const validationErrors = error.response?.data?.errors;

    return validationErrors
        ? Object.values(validationErrors).flat().join(" ")
        : error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

export function CustomerTypesPage() {
    const [customerTypes, setCustomerTypes] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [status, setStatus] = useState("");
    const [trashed, setTrashed] = useState(false);
    const [page, setPage] = useState(1);
    const [perPage, setPerPage] = useState(10);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const [editing, setEditing] = useState(null);
    const [form, setForm] = useState(blankForm);
    const [modalOpen, setModalOpen] = useState(false);
    const [deleteTarget, setDeleteTarget] = useState(null);

    const loadCustomerTypes = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/customer-types", {
                params: { search, status: status || undefined, trashed: trashed ? 1 : 0, per_page: perPage, page },
            });
            setCustomerTypes(data.data ?? []);
            setAbilities(data.abilities ?? {});
            setMeta(data.meta ?? { current_page: 1, last_page: 1, total: 0 });
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [page, perPage, search, status, trashed]);

    useEffect(() => { loadCustomerTypes(); }, [loadCustomerTypes]);

    function openCreateModal() {
        setEditing(null);
        setForm(blankForm);
        setError("");
        setModalOpen(true);
    }

    function openEditModal(customerType) {
        setEditing(customerType);
        setForm({
            code: customerType.code,
            name: customerType.name,
            description: customerType.description ?? "",
            sort_order: customerType.sort_order,
            is_active: customerType.is_active,
        });
        setError("");
        setModalOpen(true);
    }

    async function submitForm(event) {
        event.preventDefault();
        setSaving(true);
        setError("");

        try {
            const payload = {
                ...form,
                sort_order: Number(form.sort_order),
                ...(editing ? { encrypted_id: editing.encrypted_id } : {}),
            };
            if (editing) {
                await axios.put("/api/admin/customer-types", payload);
            } else {
                await axios.post("/api/admin/customer-types", payload);
            }
            setModalOpen(false);
            await loadCustomerTypes();
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setSaving(false);
        }
    }

    async function deleteCustomerType() {
        if (!deleteTarget) return;

        try {
            await axios.delete("/api/admin/customer-types", { data: { encrypted_id: deleteTarget.encrypted_id } });
            setDeleteTarget(null);
            await loadCustomerTypes();
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        }
    }

    async function restoreCustomerType(customerType) {
        try {
            await axios.post("/api/admin/customer-types/restore", { encrypted_id: customerType.encrypted_id });
            await loadCustomerTypes();
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        }
    }

    return (
        <section className="space-y-6">
            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Types de clients</h1>
                    <p className="mt-2 text-sm text-slate-600">Classez les clients selon leur profil et leurs besoins.</p>
                </div>
                {abilities.create && !trashed && <button type="button" onClick={openCreateModal} className="rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900">Ajouter un type</button>}
            </div>

            <div className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center">
                <input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Rechercher par code, nom ou description…" aria-label="Rechercher un type de client" className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" />
                <select aria-label="Filtrer par statut" value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="">Tous les statuts</option><option value="active">Actifs</option><option value="inactive">Inactifs</option></select>
                <select aria-label="État des types" value={trashed ? "deleted" : "active"} onChange={(event) => { setTrashed(event.target.value === "deleted"); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="active">Actifs</option><option value="deleted">Supprimés</option></select>
                <select aria-label="Nombre de lignes" value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">{[10, 20, 50, 100].map((count) => <option key={count} value={count}>{count} lignes</option>)}</select>
            </div>

            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[760px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Code</th><th className="px-5 py-3">Type de client</th><th className="px-5 py-3">Clients</th><th className="px-5 py-3">Ordre</th><th className="px-5 py-3">Statut</th><th className="px-5 py-3 text-right">Actions</th></tr></thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Chargement des types…</td></tr> : customerTypes.length === 0 ? <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Aucun type de client trouvé.</td></tr> : customerTypes.map((customerType) => (
                                <tr key={customerType.encrypted_id}>
                                    <td className="px-5 py-4"><span className="rounded-md bg-slate-100 px-2 py-1 font-mono text-xs font-semibold text-slate-700">{customerType.code}</span></td>
                                    <td className="px-5 py-4"><p className="font-semibold text-slate-900">{customerType.name}</p>{customerType.description && <p className="mt-1 max-w-lg text-xs text-slate-500">{customerType.description}</p>}</td>
                                    <td className="px-5 py-4 text-slate-700">{customerType.customers_count}</td>
                                    <td className="px-5 py-4 text-slate-700">{customerType.sort_order}</td>
                                    <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${customerType.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-600"}`}>{customerType.is_active ? "Actif" : "Inactif"}</span></td>
                                    <td className="px-5 py-4"><div className="flex justify-end gap-1.5">{trashed ? abilities.restore && <button type="button" onClick={() => restoreCustomerType(customerType)} className="rounded-md px-2 py-1 font-semibold text-emerald-700 hover:bg-emerald-50">Restaurer</button> : <>{abilities.update && <button type="button" onClick={() => openEditModal(customerType)} className="rounded-md px-2 py-1 font-semibold text-blue-700 hover:bg-blue-50">Modifier</button>}{abilities.delete && <button type="button" disabled={customerType.customers_count > 0} onClick={() => setDeleteTarget(customerType)} title={customerType.customers_count > 0 ? "Ce type est utilisé par des clients" : "Supprimer"} className="rounded-md px-2 py-1 font-semibold text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40">Supprimer</button>}</>}</div></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div className="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600"><span>{meta.total} type(s) · page {meta.current_page} sur {meta.last_page}</span><div className="flex gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div></div>
            </div>

            {modalOpen && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"><form onSubmit={submitForm} className="max-h-[92vh] w-full max-w-2xl space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-xl"><div><h2 className="text-xl font-semibold text-slate-950">{editing ? "Modifier le type" : "Ajouter un type de client"}</h2><p className="mt-1 text-sm text-slate-500">Le code est unique et sera enregistré en majuscules.</p></div>
                <div className="grid gap-4 sm:grid-cols-2"><label className="space-y-1.5 text-sm font-medium text-slate-700">Code<input required maxLength="50" value={form.code} onChange={(event) => setForm((current) => ({ ...current, code: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Nom<input required maxLength="100" value={form.name} onChange={(event) => setForm((current) => ({ ...current, name: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Ordre d’affichage<input type="number" min="0" required value={form.sort_order} onChange={(event) => setForm((current) => ({ ...current, sort_order: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="flex items-center gap-2 pt-6 text-sm font-medium text-slate-700"><input type="checkbox" checked={form.is_active} onChange={(event) => setForm((current) => ({ ...current, is_active: event.target.checked }))} className="rounded border-slate-300 text-emerald-800 focus:ring-emerald-700" />Type actif</label></div>
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">Description<textarea rows="3" maxLength="10000" value={form.description} onChange={(event) => setForm((current) => ({ ...current, description: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label>
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}<div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" disabled={saving} onClick={() => setModalOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="submit" disabled={saving} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{saving ? "Enregistrement…" : "Enregistrer"}</button></div></form></div>}

            {deleteTarget && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"><div role="alertdialog" aria-modal="true" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"><h2 className="text-lg font-semibold text-slate-950">Supprimer ce type ?</h2><p className="mt-2 text-sm text-slate-600">Le type « {deleteTarget.name} » sera placé dans la liste des éléments supprimés et pourra être restauré.</p>{error && <p role="alert" className="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}<div className="mt-6 flex justify-end gap-3"><button type="button" onClick={() => setDeleteTarget(null)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="button" onClick={deleteCustomerType} className="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white">Supprimer</button></div></div></div>}
        </section>
    );
}
