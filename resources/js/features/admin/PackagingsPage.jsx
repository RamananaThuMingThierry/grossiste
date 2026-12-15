import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";

const initialForm = {
    packaging_type_encrypted_id: "",
    code: "",
    name: "",
    description: "",
    size: "",
    material: "",
    image: null,
    is_reusable: false,
    is_returnable: false,
    is_deposit_required: false,
    deposit_amount: "0.00",
    deposit_change_reason: "",
    cost_price: "0.00",
    is_active: true,
};

function errorMessage(error) {
    const errors = error.response?.data?.errors;
    return errors ? Object.values(errors).flat().join(" ") : error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

export function PackagingsPage() {
    const [packagings, setPackagings] = useState([]);
    const [packagingTypes, setPackagingTypes] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [typeFilter, setTypeFilter] = useState("");
    const [status, setStatus] = useState("");
    const [trashed, setTrashed] = useState(false);
    const [page, setPage] = useState(1);
    const [perPage, setPerPage] = useState(10);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const [modalOpen, setModalOpen] = useState(false);
    const [editingPackaging, setEditingPackaging] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [form, setForm] = useState(initialForm);
    const [imagePreview, setImagePreview] = useState("");

    const loadPackagings = useCallback(async () => {
        setLoading(true);
        setError("");
        try {
            const { data } = await axios.get("/api/admin/packagings", {
                params: {
                    search,
                    status: status || undefined,
                    packaging_type_encrypted_id: typeFilter || undefined,
                    trashed: trashed ? 1 : 0,
                    per_page: perPage,
                    page,
                },
            });
            setPackagings(data.data ?? []);
            setPackagingTypes(data.packaging_types ?? []);
            setAbilities(data.abilities ?? {});
            setMeta(data.meta ?? { current_page: 1, last_page: 1, total: 0 });
        } catch (requestError) {
            setError(errorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [page, perPage, search, status, trashed, typeFilter]);

    useEffect(() => { loadPackagings(); }, [loadPackagings]);

    useEffect(() => {
        if (!form.image) {
            setImagePreview("");
            return undefined;
        }
        const previewUrl = URL.createObjectURL(form.image);
        setImagePreview(previewUrl);
        return () => URL.revokeObjectURL(previewUrl);
    }, [form.image]);

    function openCreate() {
        setEditingPackaging(null);
        setForm({ ...initialForm, packaging_type_encrypted_id: packagingTypes[0]?.encrypted_id ?? "" });
        setError("");
        setModalOpen(true);
    }

    function openEdit(packaging) {
        setEditingPackaging(packaging);
        setForm({
            packaging_type_encrypted_id: packaging.packaging_type_encrypted_id ?? "",
            code: packaging.code ?? "",
            name: packaging.name,
            description: packaging.description ?? "",
            size: packaging.size ?? "",
            material: packaging.material ?? "",
            image: null,
            is_reusable: packaging.is_reusable,
            is_returnable: packaging.is_returnable,
            is_deposit_required: packaging.is_deposit_required,
            deposit_amount: packaging.deposit_amount ?? "0.00",
            deposit_change_reason: "",
            cost_price: packaging.cost_price ?? "0.00",
            is_active: packaging.is_active,
        });
        setError("");
        setModalOpen(true);
    }

    async function savePackaging(event) {
        event.preventDefault();
        setSaving(true);
        setError("");
        try {
            const payload = new FormData();
            Object.entries(form).forEach(([key, value]) => {
                if (key === "image") {
                    if (value) payload.append(key, value);
                } else if (value !== null) {
                    payload.append(key, ["is_reusable", "is_returnable", "is_deposit_required", "is_active"].includes(key) ? (value ? "1" : "0") : String(value));
                }
            });
            if (editingPackaging) {
                payload.append("encrypted_id", editingPackaging.encrypted_id);
                payload.append("_method", "PUT");
            }
            await axios.post("/api/admin/packagings", payload);
            setModalOpen(false);
            await loadPackagings();
        } catch (requestError) {
            setError(errorMessage(requestError));
        } finally {
            setSaving(false);
        }
    }

    async function removePackaging() {
        if (!deleteTarget) return;
        try {
            await axios.delete("/api/admin/packagings", { data: { encrypted_id: deleteTarget.encrypted_id } });
            setDeleteTarget(null);
            await loadPackagings();
        } catch (requestError) {
            setError(errorMessage(requestError));
        }
    }

    async function restorePackaging(packaging) {
        try {
            await axios.post("/api/admin/packagings/restore", { encrypted_id: packaging.encrypted_id });
            await loadPackagings();
        } catch (requestError) {
            setError(errorMessage(requestError));
        }
    }

    return (
        <section className="space-y-6">
            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><h1 className="text-2xl font-semibold tracking-tight text-slate-950">Emballages</h1><p className="mt-2 text-sm text-slate-600">Gérez les formats, matériaux, consignes et coûts des emballages.</p></div>{abilities.create && !trashed && <button type="button" disabled={packagingTypes.length === 0} onClick={openCreate} className="rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-50">Ajouter un emballage</button>}</div>
            <div className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center"><input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Rechercher code, nom, taille, matériau…" aria-label="Rechercher un emballage" className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" /><select aria-label="Filtrer par type" value={typeFilter} onChange={(event) => { setTypeFilter(event.target.value); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="">Tous les types</option>{packagingTypes.map((type) => <option key={type.encrypted_id} value={type.encrypted_id}>{type.name}</option>)}</select><select aria-label="Filtrer par statut" value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="">Tous les statuts</option><option value="active">Actifs</option><option value="inactive">Inactifs</option></select><select aria-label="État des emballages" value={trashed ? "deleted" : "active"} onChange={(event) => { setTrashed(event.target.value === "deleted"); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="active">Actifs</option><option value="deleted">Supprimés</option></select><select aria-label="Nombre de lignes" value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">{[10, 20, 50, 100].map((count) => <option key={count} value={count}>{count} lignes</option>)}</select></div>
            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}
            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white"><div className="overflow-x-auto"><table className="w-full min-w-[1050px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Emballage</th><th className="px-5 py-3">Type</th><th className="px-5 py-3">Taille / matériau</th><th className="px-5 py-3">Réutilisable</th><th className="px-5 py-3">Consigne</th><th className="px-5 py-3">Coût</th><th className="px-5 py-3">Statut</th><th className="px-5 py-3 text-right">Actions</th></tr></thead><tbody className="divide-y divide-slate-100">{loading ? <tr><td colSpan="8" className="px-5 py-12 text-center text-slate-500">Chargement des emballages…</td></tr> : packagings.length === 0 ? <tr><td colSpan="8" className="px-5 py-12 text-center text-slate-500">Aucun emballage trouvé.</td></tr> : packagings.map((packaging) => <tr key={packaging.encrypted_id}><td className="px-5 py-3"><div className="flex items-center gap-3">{packaging.image_url ? <img src={packaging.image_url} alt={packaging.name} className="h-12 w-12 rounded-lg border border-slate-200 object-contain" /> : <span className="flex h-12 w-12 items-center justify-center rounded-lg bg-slate-100 text-xs text-slate-400">—</span>}<div><p className="font-semibold text-slate-900">{packaging.name}</p><p className="mt-1 text-xs text-slate-500">{packaging.code || "—"}</p></div></div></td><td className="px-5 py-4 text-slate-700">{packaging.packaging_type_name ?? "—"}</td><td className="px-5 py-4 text-slate-700">{[packaging.size, packaging.material].filter(Boolean).join(" · ") || "—"}</td><td className="px-5 py-4 text-slate-700">{packaging.is_reusable ? "Oui" : "Non"}</td><td className="px-5 py-4 text-slate-700">{packaging.is_deposit_required ? `${packaging.deposit_amount}` : "Aucune"}</td><td className="px-5 py-4 text-slate-700">{packaging.cost_price}</td><td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${packaging.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-600"}`}>{packaging.is_active ? "Actif" : "Inactif"}</span></td><td className="px-5 py-4"><div className="flex justify-end gap-1.5">{trashed ? abilities.restore && <button type="button" onClick={() => restorePackaging(packaging)} className="rounded-md px-2 py-1 font-semibold text-emerald-700 hover:bg-emerald-50">Restaurer</button> : <>{abilities.update && <button type="button" onClick={() => openEdit(packaging)} className="rounded-md px-2 py-1 font-semibold text-blue-700 hover:bg-blue-50">Modifier</button>}{abilities.delete && <button type="button" onClick={() => setDeleteTarget(packaging)} className="rounded-md px-2 py-1 font-semibold text-red-700 hover:bg-red-50">Supprimer</button>}</>}</div></td></tr>)}</tbody></table></div><div className="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600"><span>{meta.total} emballage(s) · page {meta.current_page} sur {meta.last_page}</span><div className="flex gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div></div></div>

            {modalOpen && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"><form onSubmit={savePackaging} className="max-h-[92vh] w-full max-w-3xl space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-xl"><div><h2 className="text-xl font-semibold text-slate-950">{editingPackaging ? "Modifier l’emballage" : "Ajouter un emballage"}</h2><p className="mt-1 text-sm text-slate-500">Les montants sont enregistrés avec deux décimales maximum.</p></div>
                <div className="grid gap-4 sm:grid-cols-2"><label className="space-y-1.5 text-sm font-medium text-slate-700">Type d’emballage<select required value={form.packaging_type_encrypted_id} onChange={(event) => setForm((current) => ({ ...current, packaging_type_encrypted_id: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Sélectionner un type</option>{packagingTypes.map((type) => <option key={type.encrypted_id} value={type.encrypted_id}>{type.name} ({type.code})</option>)}</select></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Code<input required maxLength="50" value={form.code} onChange={(event) => setForm((current) => ({ ...current, code: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Nom<input required maxLength="255" value={form.name} onChange={(event) => setForm((current) => ({ ...current, name: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Taille / capacité<input maxLength="30" value={form.size} onChange={(event) => setForm((current) => ({ ...current, size: event.target.value }))} placeholder="Ex. 1 L, 500 g" className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Matériau<input maxLength="50" value={form.material} onChange={(event) => setForm((current) => ({ ...current, material: event.target.value }))} placeholder="Ex. Verre, PET, carton" className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><div className="space-y-2"><label htmlFor="packaging-image" className="block text-sm font-medium text-slate-700">Image</label><input id="packaging-image" type="file" accept="image/*" onChange={(event) => setForm((current) => ({ ...current, image: event.target.files?.[0] ?? null }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" /><p className="text-xs text-slate-500">Image, 2 Mo maximum.</p>{(imagePreview || editingPackaging?.image_url) && <img src={imagePreview || editingPackaging.image_url} alt="Aperçu de l’emballage" className="h-20 w-20 rounded-lg border border-slate-200 object-contain" />}</div></div>
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">Description<textarea rows="2" maxLength="10000" value={form.description} onChange={(event) => setForm((current) => ({ ...current, description: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label>
                <div className="grid gap-4 sm:grid-cols-2"><label className="space-y-1.5 text-sm font-medium text-slate-700">Montant de la consigne<input type="number" min="0" step="0.01" required value={form.deposit_amount} onChange={(event) => setForm((current) => ({ ...current, deposit_amount: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Prix de revient<input type="number" min="0" step="0.01" required value={form.cost_price} onChange={(event) => setForm((current) => ({ ...current, cost_price: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label></div>
                {editingPackaging && <label className="block space-y-1.5 text-sm font-medium text-slate-700">Motif du changement de consigne (facultatif)<textarea rows="2" maxLength="1000" value={form.deposit_change_reason} onChange={(event) => setForm((current) => ({ ...current, deposit_change_reason: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label>}
                <div className="grid gap-3 sm:grid-cols-2"><label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" checked={form.is_reusable} onChange={(event) => setForm((current) => ({ ...current, is_reusable: event.target.checked }))} className="rounded border-slate-300 text-emerald-800 focus:ring-emerald-700" />Réutilisable</label><label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" checked={form.is_returnable} onChange={(event) => setForm((current) => ({ ...current, is_returnable: event.target.checked }))} className="rounded border-slate-300 text-emerald-800 focus:ring-emerald-700" />Consigné / retournable</label><label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" checked={form.is_deposit_required} onChange={(event) => setForm((current) => ({ ...current, is_deposit_required: event.target.checked }))} className="rounded border-slate-300 text-emerald-800 focus:ring-emerald-700" />Exiger une consigne</label><label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" checked={form.is_active} onChange={(event) => setForm((current) => ({ ...current, is_active: event.target.checked }))} className="rounded border-slate-300 text-emerald-800 focus:ring-emerald-700" />Emballage actif</label></div>
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}<div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" disabled={saving} onClick={() => setModalOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="submit" disabled={saving} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{saving ? "Enregistrement…" : "Enregistrer"}</button></div></form></div>}

            {deleteTarget && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"><div role="alertdialog" aria-modal="true" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"><h2 className="text-lg font-semibold text-slate-950">Supprimer cet emballage ?</h2><p className="mt-2 text-sm text-slate-600">« {deleteTarget.name} » pourra être restauré ultérieurement.</p>{error && <p role="alert" className="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}<div className="mt-6 flex justify-end gap-3"><button type="button" onClick={() => setDeleteTarget(null)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="button" onClick={removePackaging} className="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white">Supprimer</button></div></div></div>}
        </section>
    );
}
