import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";

const initialForm = { code: "", name: "", symbol: "", description: "", allows_decimal: false, is_active: true };

function errorMessage(error) {
    const errors = error.response?.data?.errors;
    return errors ? Object.values(errors).flat().join(" ") : error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

export function UnitsPage() {
    const [units, setUnits] = useState([]);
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
    const [modalOpen, setModalOpen] = useState(false);
    const [editingUnit, setEditingUnit] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [form, setForm] = useState(initialForm);

    const loadUnits = useCallback(async () => {
        setLoading(true);
        setError("");
        try {
            const { data } = await axios.get("/api/admin/units", { params: { search, status: status || undefined, trashed: trashed ? 1 : 0, per_page: perPage, page } });
            setUnits(data.data ?? []);
            setAbilities(data.abilities ?? {});
            setMeta(data.meta ?? { current_page: 1, last_page: 1, total: 0 });
        } catch (requestError) {
            setError(errorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [page, perPage, search, status, trashed]);

    useEffect(() => { loadUnits(); }, [loadUnits]);

    function openCreate() {
        setEditingUnit(null);
        setForm(initialForm);
        setError("");
        setModalOpen(true);
    }

    function openEdit(unit) {
        setEditingUnit(unit);
        setForm({ code: unit.code, name: unit.name, symbol: unit.symbol, description: unit.description ?? "", allows_decimal: unit.allows_decimal, is_active: unit.is_active });
        setError("");
        setModalOpen(true);
    }

    async function saveUnit(event) {
        event.preventDefault();
        setSaving(true);
        setError("");
        try {
            const payload = { ...form, allows_decimal: form.allows_decimal ? 1 : 0, is_active: form.is_active ? 1 : 0 };
            if (editingUnit) payload.encrypted_id = editingUnit.encrypted_id;
            await axios({ method: editingUnit ? "put" : "post", url: "/api/admin/units", data: payload });
            setModalOpen(false);
            await loadUnits();
        } catch (requestError) {
            setError(errorMessage(requestError));
        } finally {
            setSaving(false);
        }
    }

    async function removeUnit() {
        if (!deleteTarget) return;
        try {
            await axios.delete("/api/admin/units", { data: { encrypted_id: deleteTarget.encrypted_id } });
            setDeleteTarget(null);
            await loadUnits();
        } catch (requestError) {
            setError(errorMessage(requestError));
        }
    }

    async function restoreUnit(unit) {
        try {
            await axios.post("/api/admin/units/restore", { encrypted_id: unit.encrypted_id });
            await loadUnits();
        } catch (requestError) {
            setError(errorMessage(requestError));
        }
    }

    return (
        <section className="space-y-6">
            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><h1 className="text-2xl font-semibold tracking-tight text-slate-950">Unités</h1><p className="mt-2 text-sm text-slate-600">Gérez les unités de mesure utilisées pour les produits.</p></div>{abilities.create && !trashed && <button type="button" onClick={openCreate} className="rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900">Ajouter une unité</button>}</div>
            <div className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center"><input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Rechercher par code, nom ou symbole…" aria-label="Rechercher une unité" className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" /><select aria-label="Filtrer par statut" value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="">Tous les statuts</option><option value="active">Actives</option><option value="inactive">Inactives</option></select><select aria-label="État des unités" value={trashed ? "deleted" : "active"} onChange={(event) => { setTrashed(event.target.value === "deleted"); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="active">Actives</option><option value="deleted">Supprimées</option></select><select aria-label="Nombre de lignes" value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">{[10, 20, 50, 100].map((count) => <option key={count} value={count}>{count} lignes</option>)}</select></div>
            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}
            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white"><div className="overflow-x-auto"><table className="w-full min-w-[800px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Unité</th><th className="px-5 py-3">Code</th><th className="px-5 py-3">Symbole</th><th className="px-5 py-3">Décimales</th><th className="px-5 py-3">Statut</th><th className="px-5 py-3 text-right">Actions</th></tr></thead><tbody className="divide-y divide-slate-100">{loading ? <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Chargement des unités…</td></tr> : units.length === 0 ? <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Aucune unité trouvée.</td></tr> : units.map((unit) => <tr key={unit.encrypted_id}><td className="px-5 py-4"><p className="font-semibold text-slate-900">{unit.name}</p>{unit.description && <p className="mt-1 max-w-md truncate text-xs text-slate-500">{unit.description}</p>}</td><td className="px-5 py-4 text-slate-700">{unit.code}</td><td className="px-5 py-4 text-slate-700">{unit.symbol}</td><td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${unit.allows_decimal ? "bg-blue-50 text-blue-700" : "bg-slate-100 text-slate-600"}`}>{unit.allows_decimal ? "Autorisées" : "Non"}</span></td><td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${unit.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-600"}`}>{unit.is_active ? "Active" : "Inactive"}</span></td><td className="px-5 py-4"><div className="flex justify-end gap-1.5">{trashed ? abilities.restore && <button type="button" onClick={() => restoreUnit(unit)} className="rounded-md px-2 py-1 font-semibold text-emerald-700 hover:bg-emerald-50">Restaurer</button> : <>{abilities.update && <button type="button" onClick={() => openEdit(unit)} className="rounded-md px-2 py-1 font-semibold text-blue-700 hover:bg-blue-50">Modifier</button>}{abilities.delete && <button type="button" onClick={() => setDeleteTarget(unit)} className="rounded-md px-2 py-1 font-semibold text-red-700 hover:bg-red-50">Supprimer</button>}</>}</div></td></tr>)}</tbody></table></div><div className="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600"><span>{meta.total} unité(s) · page {meta.current_page} sur {meta.last_page}</span><div className="flex gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div></div></div>
            {modalOpen && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"><form onSubmit={saveUnit} className="max-h-[92vh] w-full max-w-2xl space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-xl"><div><h2 className="text-xl font-semibold text-slate-950">{editingUnit ? "Modifier l’unité" : "Ajouter une unité"}</h2><p className="mt-1 text-sm text-slate-500">Le code doit être unique.</p></div><div className="grid gap-4 sm:grid-cols-2"><label className="space-y-1.5 text-sm font-medium text-slate-700">Code<input required maxLength="30" value={form.code} onChange={(event) => setForm((current) => ({ ...current, code: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Nom<input required maxLength="255" value={form.name} onChange={(event) => setForm((current) => ({ ...current, name: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Symbole<input required maxLength="20" value={form.symbol} onChange={(event) => setForm((current) => ({ ...current, symbol: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label></div><label className="block space-y-1.5 text-sm font-medium text-slate-700">Description<textarea rows="3" maxLength="10000" value={form.description} onChange={(event) => setForm((current) => ({ ...current, description: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><div className="grid gap-3 sm:grid-cols-2"><label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" checked={form.allows_decimal} onChange={(event) => setForm((current) => ({ ...current, allows_decimal: event.target.checked }))} className="rounded border-slate-300 text-emerald-800 focus:ring-emerald-700" />Autoriser les quantités décimales</label><label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" checked={form.is_active} onChange={(event) => setForm((current) => ({ ...current, is_active: event.target.checked }))} className="rounded border-slate-300 text-emerald-800 focus:ring-emerald-700" />Unité active</label></div>{error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}<div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" disabled={saving} onClick={() => setModalOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="submit" disabled={saving} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{saving ? "Enregistrement…" : "Enregistrer"}</button></div></form></div>}
            {deleteTarget && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"><div role="alertdialog" aria-modal="true" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"><h2 className="text-lg font-semibold text-slate-950">Supprimer cette unité ?</h2><p className="mt-2 text-sm text-slate-600">L’unité « {deleteTarget.name} » pourra être restaurée ultérieurement.</p>{error && <p role="alert" className="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}<div className="mt-6 flex justify-end gap-3"><button type="button" onClick={() => setDeleteTarget(null)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="button" onClick={removeUnit} className="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white">Supprimer</button></div></div></div>}
        </section>
    );
}
