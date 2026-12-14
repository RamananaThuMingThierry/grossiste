import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";
import { useNavigate } from "react-router-dom";

const blankCategory = {
    parent_encrypted_id: "",
    code: "",
    name: "",
    slug: "",
    description: "",
    sort_order: 0,
    is_active: true,
    image: null,
};

function requestErrorMessage(error) {
    const validationErrors = error.response?.data?.errors;

    return validationErrors
        ? Object.values(validationErrors).flat().join(" ")
        : error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

export function CategoriesPage() {
    const navigate = useNavigate();
    const [categories, setCategories] = useState([]);
    const [parentOptions, setParentOptions] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [trashed, setTrashed] = useState(false);
    const [status, setStatus] = useState("");
    const [page, setPage] = useState(1);
    const [perPage, setPerPage] = useState(10);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const [editingCategory, setEditingCategory] = useState(null);
    const [form, setForm] = useState(blankCategory);
    const [selectedImagePreview, setSelectedImagePreview] = useState("");
    const [modalOpen, setModalOpen] = useState(false);
    const [deleteTarget, setDeleteTarget] = useState(null);

    const loadCategories = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/categories", {
                params: {
                    search,
                    status: status || undefined,
                    trashed: trashed ? 1 : 0,
                    per_page: perPage,
                    page,
                },
            });
            setCategories(data.data ?? []);
            setParentOptions(data.parent_options ?? []);
            setAbilities(data.abilities ?? {});
            setMeta(data.meta ?? { current_page: 1, last_page: 1, total: 0 });
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [page, perPage, search, status, trashed]);

    useEffect(() => {
        loadCategories();
    }, [loadCategories]);

    useEffect(() => {
        if (!form.image) {
            setSelectedImagePreview("");

            return undefined;
        }

        const previewUrl = URL.createObjectURL(form.image);
        setSelectedImagePreview(previewUrl);

        return () => URL.revokeObjectURL(previewUrl);
    }, [form.image]);

    function openCreateModal() {
        setEditingCategory(null);
        setForm(blankCategory);
        setModalOpen(true);
    }

    function openEditModal(category) {
        setEditingCategory(category);
        setForm({
            parent_encrypted_id: category.parent_encrypted_id ?? "",
            code: category.code,
            name: category.name,
            slug: category.slug,
            description: category.description ?? "",
            sort_order: category.sort_order,
            is_active: category.is_active,
            image: null,
        });
        setModalOpen(true);
    }

    async function submitCategory(event) {
        event.preventDefault();
        setSaving(true);
        setError("");

        const payload = new FormData();
        payload.append("parent_encrypted_id", form.parent_encrypted_id);
        payload.append("code", form.code);
        payload.append("name", form.name);
        payload.append("slug", form.slug);
        payload.append("description", form.description);
        payload.append("sort_order", String(form.sort_order));
        payload.append("is_active", form.is_active ? "1" : "0");
        if (form.image) payload.append("image", form.image);

        try {
            if (editingCategory) {
                payload.append("encrypted_id", editingCategory.encrypted_id);
                payload.append("_method", "PUT");
            }
            await axios.post("/api/admin/categories", payload);
            setModalOpen(false);
            await loadCategories();
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setSaving(false);
        }
    }

    async function deleteCategory() {
        if (!deleteTarget) return;

        try {
            await axios.delete("/api/admin/categories", { data: { encrypted_id: deleteTarget.encrypted_id } });
            setDeleteTarget(null);
            await loadCategories();
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        }
    }

    async function restoreCategory(category) {
        try {
            await axios.post("/api/admin/categories/restore", { encrypted_id: category.encrypted_id });
            await loadCategories();
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        }
    }

    return (
        <section className="space-y-6">
            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Catégories</h1>
                    <p className="mt-2 text-sm text-slate-600">Organisez les produits par catégories et sous-catégories.</p>
                </div>
                {abilities.create && !trashed && <button type="button" onClick={openCreateModal} className="rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900">Ajouter une catégorie</button>}
            </div>

            <div className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center">
                <input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Rechercher par code, nom ou slug…" aria-label="Rechercher une catégorie" className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" />
                <select aria-label="Filtrer par statut" value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="">Tous les statuts</option><option value="active">Actives</option><option value="inactive">Inactives</option></select>
                <select aria-label="État des catégories" value={trashed ? "deleted" : "active"} onChange={(event) => { setTrashed(event.target.value === "deleted"); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="active">Actives</option><option value="deleted">Supprimées</option></select>
                <select aria-label="Nombre de lignes" value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">{[10, 20, 50, 100].map((count) => <option key={count} value={count}>{count} lignes</option>)}</select>
            </div>

            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[800px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Image</th><th className="px-5 py-3">Catégorie</th><th className="px-5 py-3">Sous-catégories</th><th className="px-5 py-3">Produits</th><th className="px-5 py-3">Statut</th><th className="px-5 py-3 text-right">Actions</th></tr></thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Chargement des catégories…</td></tr> : categories.length === 0 ? <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Aucune catégorie trouvée.</td></tr> : categories.map((category) => (
                                <tr key={category.encrypted_id}>
                                    <td className="px-5 py-3">{category.image_url ? <img src={category.image_url} alt={`Catégorie ${category.name}`} className="h-12 w-12 rounded-lg border border-slate-200 object-cover" /> : <span className="flex h-12 w-12 items-center justify-center rounded-lg bg-slate-100 text-xs text-slate-400">—</span>}</td>
                                    <td className="px-5 py-4"><p className="font-semibold text-slate-900">{category.name}</p><p className="mt-1 text-xs text-slate-500">{category.slug}</p></td>
                                    <td className="px-5 py-4 text-slate-700">{category.children_count}</td>
                                    <td className="px-5 py-4 text-slate-700">{category.products_count}</td>
                                    <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${category.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-600"}`}>{category.is_active ? "Active" : "Inactive"}</span></td>
                                    <td className="px-5 py-4"><div className="flex justify-end gap-1.5"><button type="button" onClick={() => navigate(`/admin/categories/details?category=${encodeURIComponent(category.encrypted_id)}`)} className="rounded-md px-2 py-1 font-semibold text-emerald-700 hover:bg-emerald-50">Gérer</button>{trashed ? abilities.restore && <button type="button" onClick={() => restoreCategory(category)} className="rounded-md px-2 py-1 font-semibold text-emerald-700 hover:bg-emerald-50">Restaurer</button> : <>{abilities.update && <button type="button" onClick={() => openEditModal(category)} className="rounded-md px-2 py-1 font-semibold text-blue-700 hover:bg-blue-50">Modifier</button>}{abilities.delete && <button type="button" onClick={() => setDeleteTarget(category)} className="rounded-md px-2 py-1 font-semibold text-red-700 hover:bg-red-50">Supprimer</button>}</>}</div></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <p className="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">Le total des produits sera calculé dès que le catalogue produits sera disponible.</p>
                <div className="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600"><span>{meta.total} catégorie(s) · page {meta.current_page} sur {meta.last_page}</span><div className="flex gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div></div>
            </div>

            {modalOpen && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"><form onSubmit={submitCategory} className="max-h-[92vh] w-full max-w-2xl space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-xl"><div><h2 className="text-xl font-semibold text-slate-950">{editingCategory ? "Modifier la catégorie" : "Ajouter une catégorie"}</h2><p className="mt-1 text-sm text-slate-500">Le slug est généré automatiquement s’il n’est pas renseigné.</p></div>
                <div className="grid gap-4 sm:grid-cols-2"><label className="space-y-1.5 text-sm font-medium text-slate-700">Code<input required maxLength="50" value={form.code} onChange={(event) => setForm((current) => ({ ...current, code: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Nom<input required maxLength="255" value={form.name} onChange={(event) => setForm((current) => ({ ...current, name: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Slug<input maxLength="255" value={form.slug} onChange={(event) => setForm((current) => ({ ...current, slug: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Catégorie parente<select value={form.parent_encrypted_id} onChange={(event) => setForm((current) => ({ ...current, parent_encrypted_id: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Aucune (catégorie racine)</option>{parentOptions.filter((parent) => parent.encrypted_id !== editingCategory?.encrypted_id).map((parent) => <option key={parent.encrypted_id} value={parent.encrypted_id}>{parent.name} ({parent.code})</option>)}</select></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Ordre d’affichage<input type="number" min="0" required value={form.sort_order} onChange={(event) => setForm((current) => ({ ...current, sort_order: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><div className="space-y-2"><label htmlFor="category-image" className="block text-sm font-medium text-slate-700">Image de la catégorie</label><input id="category-image" type="file" accept="image/*" onChange={(event) => setForm((current) => ({ ...current, image: event.target.files?.[0] ?? null }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" /><p className="text-xs text-slate-500">Formats image, 2 Mo maximum.</p>{(selectedImagePreview || editingCategory?.image_url) && <img src={selectedImagePreview || editingCategory.image_url} alt="Aperçu de l’image de la catégorie" className="h-20 w-20 rounded-lg border border-slate-200 object-cover" />}</div></div>
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">Description<textarea rows="3" maxLength="10000" value={form.description} onChange={(event) => setForm((current) => ({ ...current, description: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" checked={form.is_active} onChange={(event) => setForm((current) => ({ ...current, is_active: event.target.checked }))} className="rounded border-slate-300 text-emerald-800 focus:ring-emerald-700" />Catégorie active</label>
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}<div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" disabled={saving} onClick={() => setModalOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="submit" disabled={saving} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{saving ? "Enregistrement…" : "Enregistrer"}</button></div></form></div>}

            {deleteTarget && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"><div role="alertdialog" aria-modal="true" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"><h2 className="text-lg font-semibold text-slate-950">Supprimer cette catégorie ?</h2><p className="mt-2 text-sm text-slate-600">La catégorie « {deleteTarget.name} » pourra être restaurée ultérieurement. Une catégorie ayant des sous-catégories ne peut pas être supprimée.</p>{error && <p role="alert" className="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}<div className="mt-6 flex justify-end gap-3"><button type="button" onClick={() => setDeleteTarget(null)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="button" onClick={deleteCategory} className="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white">Supprimer</button></div></div></div>}
        </section>
    );
}
