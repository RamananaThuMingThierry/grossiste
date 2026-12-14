import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";
import { useNavigate } from "react-router-dom";

const blankWarehouse = {
    code: "",
    name: "",
    description: "",
    address: "",
    city: "",
    phone: "",
    email: "",
    is_main: false,
    is_active: true,
};

function requestErrorMessage(error) {
    const validationErrors = error.response?.data?.errors;

    return validationErrors
        ? Object.values(validationErrors).flat().join(" ")
        : error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

export function WarehousesPage() {
    const navigate = useNavigate();
    const [warehouses, setWarehouses] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [activeFilter, setActiveFilter] = useState("");
    const [trashed, setTrashed] = useState(false);
    const [perPage, setPerPage] = useState(10);
    const [page, setPage] = useState(1);
    const [sortBy, setSortBy] = useState("name");
    const [sortDirection, setSortDirection] = useState("asc");
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const [filterOpen, setFilterOpen] = useState(false);
    const [filterDraft, setFilterDraft] = useState({ active: "", account: "active" });
    const [warehouseModalOpen, setWarehouseModalOpen] = useState(false);
    const [editingWarehouse, setEditingWarehouse] = useState(null);
    const [warehouseForm, setWarehouseForm] = useState(blankWarehouse);
    const [saving, setSaving] = useState(false);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [deleting, setDeleting] = useState(false);

    const loadWarehouses = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/warehouses", {
                params: {
                    search,
                    status: activeFilter || undefined,
                    trashed: trashed ? 1 : 0,
                    per_page: perPage,
                    page,
                    sort_by: sortBy,
                    sort_direction: sortDirection,
                },
            });
            setWarehouses(data.data);
            setAbilities(data.abilities);
            setMeta(data.meta);
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [activeFilter, page, perPage, search, sortBy, sortDirection, trashed]);

    useEffect(() => {
        loadWarehouses();
    }, [loadWarehouses]);

    function openCreateModal() {
        setEditingWarehouse(null);
        setWarehouseForm(blankWarehouse);
        setWarehouseModalOpen(true);
    }

    function openEditModal(warehouse) {
        setEditingWarehouse(warehouse);
        setWarehouseForm({
            code: warehouse.code,
            name: warehouse.name,
            description: warehouse.description || "",
            address: warehouse.address || "",
            city: warehouse.city || "",
            phone: warehouse.phone || "",
            email: warehouse.email || "",
            is_main: warehouse.is_main,
            is_active: warehouse.is_active,
        });
        setWarehouseModalOpen(true);
    }

    async function submitWarehouse(event) {
        event.preventDefault();
        setSaving(true);
        setError("");

        try {
            if (editingWarehouse) {
                await axios.put("/api/admin/warehouses", {
                    ...warehouseForm,
                    encrypted_id: editingWarehouse.encrypted_id,
                });
            } else {
                await axios.post("/api/admin/warehouses", warehouseForm);
            }
            setWarehouseModalOpen(false);
            await loadWarehouses();
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setSaving(false);
        }
    }

    async function confirmDelete() {
        if (!deleteTarget) return;
        setDeleting(true);

        try {
            await axios.delete("/api/admin/warehouses", {
                data: { encrypted_id: deleteTarget.encrypted_id },
            });
            setDeleteTarget(null);
            await loadWarehouses();
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setDeleting(false);
        }
    }

    async function restoreWarehouse(warehouse) {
        try {
            await axios.post("/api/admin/warehouses/restore", {
                encrypted_id: warehouse.encrypted_id,
            });
            await loadWarehouses();
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        }
    }

    function openFilterModal() {
        setFilterDraft({ active: activeFilter, account: trashed ? "deleted" : "active" });
        setFilterOpen(true);
    }

    function applyFilters(event) {
        event.preventDefault();
        setActiveFilter(filterDraft.active);
        setTrashed(filterDraft.account === "deleted");
        setPage(1);
        setFilterOpen(false);
    }

    function resetTable() {
        setSearch("");
        setActiveFilter("");
        setTrashed(false);
        setFilterDraft({ active: "", account: "active" });
        setPerPage(10);
        setSortBy("name");
        setSortDirection("asc");
        setPage(1);
        setFilterOpen(false);
    }

    function sortColumn(column) {
        if (sortBy === column) {
            setSortDirection((direction) => direction === "asc" ? "desc" : "asc");
        } else {
            setSortBy(column);
            setSortDirection("asc");
        }
        setPage(1);
    }

    function sortMark(column) {
        if (sortBy !== column) return "↕";
        return sortDirection === "asc" ? "↑" : "↓";
    }

    function sortState(column) {
        if (sortBy !== column) return "none";
        return sortDirection === "asc" ? "ascending" : "descending";
    }

    return (
        <section className="space-y-6">
            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Entrepôts</h1>
                    <p className="mt-2 text-sm text-slate-600">Gérez les dépôts, leur activité et les collaborateurs affectés.</p>
                </div>
                <div className="flex items-center gap-2">
                    <button type="button" onClick={openFilterModal} className="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Filtre</button>
                    {abilities.create && !trashed && <button type="button" onClick={openCreateModal} className="rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900">Ajouter un entrepôt</button>}
                </div>
            </div>

            <div className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center">
                <input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Rechercher par code, nom, ville, téléphone…" aria-label="Rechercher un entrepôt" className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" />
                <label className="flex items-center gap-2 text-sm text-slate-600">Afficher<select value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">{[10, 20, 50, 100].map((count) => <option key={count} value={count}>{count}</option>)}</select></label>
                <button type="button" onClick={resetTable} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Réinitialiser</button>
            </div>

            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[900px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                {[["code", "Code"], ["name", "Entrepôt"], ["city", "Ville"], ["is_main", "Principal"], ["is_active", "Statut"]].map(([column, label]) => <th key={column} aria-sort={sortState(column)} className="px-5 py-3"><button type="button" onClick={() => sortColumn(column)} className="inline-flex items-center gap-2">{label}<span>{sortMark(column)}</span></button></th>)}
                                <th className="px-5 py-3">Utilisateurs</th><th className="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? <tr><td colSpan="7" className="px-5 py-12 text-center text-slate-500">Chargement des entrepôts…</td></tr> : warehouses.length === 0 ? <tr><td colSpan="7" className="px-5 py-12 text-center text-slate-500">Aucun entrepôt trouvé.</td></tr> : warehouses.map((warehouse) => (
                                <tr key={warehouse.encrypted_id}>
                                    <td className="px-5 py-4 font-medium text-slate-800">{warehouse.code}</td>
                                    <td className="px-5 py-4"><p className="font-semibold text-slate-900">{warehouse.name}</p><p className="mt-1 max-w-xs truncate text-xs text-slate-500">{warehouse.address || "Adresse non renseignée"}</p></td>
                                    <td className="px-5 py-4 text-slate-700">{warehouse.city || "—"}</td>
                                    <td className="px-5 py-4">{warehouse.is_main ? <span className="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-800">Principal</span> : <span className="text-slate-400">—</span>}</td>
                                    <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${warehouse.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-600"}`}>{warehouse.is_active ? "Actif" : "Inactif"}</span></td>
                                    <td className="px-5 py-4 text-slate-700">{warehouse.users_count}</td>
                                    <td className="px-5 py-4"><div className="flex justify-end gap-1.5">
                                        <button type="button" onClick={() => navigate(`/admin/warehouses/details?warehouse=${encodeURIComponent(warehouse.encrypted_id)}`)} className="rounded-md px-2 py-1 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">Détails</button>
                                        {trashed ? abilities.restore && <button type="button" onClick={() => restoreWarehouse(warehouse)} className="rounded-md px-2 py-1 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">Restaurer</button> : <>
                                            {abilities.update && <button type="button" onClick={() => openEditModal(warehouse)} className="rounded-md px-2 py-1 text-sm font-semibold text-blue-700 hover:bg-blue-50">Modifier</button>}
                                            {abilities.delete && <button type="button" onClick={() => setDeleteTarget(warehouse)} className="rounded-md px-2 py-1 text-sm font-semibold text-red-700 hover:bg-red-50">Supprimer</button>}
                                        </>}
                                    </div></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div className="flex items-center justify-between border-t border-slate-100 px-5 py-3 text-sm text-slate-600">
                    <span>{meta.total} entrepôt(s)</span>
                    <div className="flex items-center gap-3"><button disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="disabled:opacity-40">Précédent</button><span>{meta.current_page} / {meta.last_page}</span><button disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="disabled:opacity-40">Suivant</button></div>
                </div>
            </div>

            {filterOpen && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setFilterOpen(false); }}><div role="dialog" aria-modal="true" aria-labelledby="warehouse-filter-title" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"><h2 id="warehouse-filter-title" className="text-xl font-semibold text-slate-950">Filtrer les entrepôts</h2><form onSubmit={applyFilters} className="mt-5 space-y-4"><label className="block space-y-1.5 text-sm font-medium text-slate-700">Statut<select value={filterDraft.active} onChange={(event) => setFilterDraft((current) => ({ ...current, active: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Tous</option><option value="active">Actifs</option><option value="inactive">Inactifs</option></select></label><label className="block space-y-1.5 text-sm font-medium text-slate-700">État des comptes<select value={filterDraft.account} onChange={(event) => setFilterDraft((current) => ({ ...current, account: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2"><option value="active">Entrepôts actifs</option><option value="deleted">Entrepôts supprimés</option></select></label><div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" onClick={() => setFilterOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white">Appliquer</button></div></form></div></div>}

            {warehouseModalOpen && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setWarehouseModalOpen(false); }}><div role="dialog" aria-modal="true" aria-labelledby="warehouse-form-title" className="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl"><div className="flex items-start justify-between"><div><h2 id="warehouse-form-title" className="text-xl font-semibold text-slate-950">{editingWarehouse ? "Modifier l’entrepôt" : "Nouvel entrepôt"}</h2><p className="mt-1 text-sm text-slate-500">Renseignez les coordonnées et l’état du dépôt.</p></div><button type="button" onClick={() => setWarehouseModalOpen(false)} aria-label="Fermer" className="text-xl text-slate-400">×</button></div><form onSubmit={submitWarehouse} className="mt-6 space-y-5"><div className="grid gap-4 sm:grid-cols-2"><label className="space-y-1.5 text-sm font-medium text-slate-700">Code<input required maxLength="30" value={warehouseForm.code} onChange={(event) => setWarehouseForm((current) => ({ ...current, code: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Nom<input required maxLength="255" value={warehouseForm.name} onChange={(event) => setWarehouseForm((current) => ({ ...current, name: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Ville<input maxLength="100" value={warehouseForm.city} onChange={(event) => setWarehouseForm((current) => ({ ...current, city: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Téléphone<input maxLength="30" value={warehouseForm.phone} onChange={(event) => setWarehouseForm((current) => ({ ...current, phone: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">E-mail<input type="email" maxLength="255" value={warehouseForm.email} onChange={(event) => setWarehouseForm((current) => ({ ...current, email: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">Adresse<textarea rows="2" value={warehouseForm.address} onChange={(event) => setWarehouseForm((current) => ({ ...current, address: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">Description<textarea rows="3" value={warehouseForm.description} onChange={(event) => setWarehouseForm((current) => ({ ...current, description: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label></div><div className="flex flex-wrap gap-5"><label className="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" checked={warehouseForm.is_main} onChange={(event) => setWarehouseForm((current) => ({ ...current, is_main: event.target.checked }))} />Entrepôt principal</label><label className="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" checked={warehouseForm.is_active} onChange={(event) => setWarehouseForm((current) => ({ ...current, is_active: event.target.checked }))} />Entrepôt actif</label></div>{error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}<div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" onClick={() => setWarehouseModalOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button disabled={saving} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{saving ? "Enregistrement…" : "Enregistrer"}</button></div></form></div></div>}

            {deleteTarget && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget && !deleting) setDeleteTarget(null); }}><div role="alertdialog" aria-modal="true" aria-labelledby="delete-warehouse-title" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"><div className="flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-xl font-semibold text-red-700">!</div><h2 id="delete-warehouse-title" className="mt-4 text-lg font-semibold text-slate-950">Supprimer cet entrepôt ?</h2><p className="mt-2 text-sm leading-6 text-slate-600"><span className="font-semibold text-slate-900">{deleteTarget.name}</span> sera déplacé dans les entrepôts supprimés. Ses affectations seront conservées pour une éventuelle restauration.</p>{error && <p role="alert" className="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}<div className="mt-6 flex justify-end gap-3"><button type="button" disabled={deleting} onClick={() => setDeleteTarget(null)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="button" disabled={deleting} onClick={confirmDelete} className="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{deleting ? "Suppression…" : "Supprimer"}</button></div></div></div>}
        </section>
    );
}
