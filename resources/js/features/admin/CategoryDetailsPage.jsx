import React, { useEffect, useState } from "react";
import axios from "axios";
import { useNavigate, useSearchParams } from "react-router-dom";

function requestErrorMessage(error) {
    const validationErrors = error.response?.data?.errors;

    return validationErrors
        ? Object.values(validationErrors).flat().join(" ")
        : error.response?.data?.message || "Impossible de charger la catégorie.";
}

function CategoryTreeNode({ category, canUpdate, canDelete, onEdit, onDelete }) {
    const children = category.children ?? [];
    const products = category.products ?? [];
    const [isExpanded, setIsExpanded] = useState(false);

    return (
        <li role="treeitem" aria-expanded={isExpanded} className="space-y-2">
            <div className="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-white p-3">
                <button type="button" aria-expanded={isExpanded} onClick={() => setIsExpanded((expanded) => !expanded)} className="flex min-w-0 flex-1 flex-wrap items-center gap-3 text-left hover:text-emerald-900">
                    <svg viewBox="0 0 20 20" fill="currentColor" className={`h-4 w-4 shrink-0 text-slate-400 transition-transform ${isExpanded ? "rotate-90" : ""}`} aria-hidden="true"><path fillRule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L10.94 10 7.23 6.29a.75.75 0 1 1 1.06-1.06l4.24 4.24a.75.75 0 0 1 0 1.06l-4.24 4.24a.75.75 0 0 1-1.08 0Z" clipRule="evenodd" /></svg>
                    <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-800" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" className="h-5 w-5"><path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9Z" /><path d="m3.5 7.7 8.5 4.4 8.5-4.4M12 12v9" /></svg></span>
                    <div className="min-w-0 flex-1"><p className="font-semibold text-slate-900">{category.name}</p><p className="mt-0.5 text-xs text-slate-500">{category.code} · {category.slug}</p></div>
                    <span className="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800">{category.products_count ?? 0} produit(s)</span>
                    <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${category.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-600"}`}>{category.is_active ? "Active" : "Inactive"}</span>
                </button>
                {canUpdate && <button type="button" onClick={() => onEdit(category)} className="rounded-md px-2.5 py-1.5 text-sm font-semibold text-blue-700 hover:bg-blue-50">Modifier</button>}
                {canDelete && <button type="button" onClick={() => onDelete(category)} className="rounded-md px-2.5 py-1.5 text-sm font-semibold text-red-700 hover:bg-red-50">Supprimer</button>}
            </div>
            {isExpanded && <div className="ml-5 space-y-3 border-l-2 border-slate-200 py-2 pl-4">
                <div className="space-y-2 rounded-lg bg-slate-50 p-3">
                    <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Produits de cette sous-catégorie</p>
                    {products.length > 0 ? products.map((product) => <div key={product.encrypted_id ?? product.id} className="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm"><span className="font-medium text-slate-900">{product.name}</span>{product.code && <span className="ml-2 text-xs text-slate-500">{product.code}</span>}</div>) : <p className="text-sm text-slate-500">Aucun produit disponible.</p>}
                </div>
                {children.length > 0 && <ul role="group" className="space-y-2">{children.map((child) => <CategoryTreeNode key={child.encrypted_id} category={child} canUpdate={canUpdate} canDelete={canDelete} onEdit={onEdit} onDelete={onDelete} />)}</ul>}
            </div>}
        </li>
    );
}

function DefaultProductsNode({ productsCount, products = [] }) {
    return (
        <li role="treeitem" className="space-y-2">
            <div className="flex flex-wrap items-center gap-3 rounded-xl border border-dashed border-emerald-300 bg-emerald-50/50 p-3">
                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" className="h-5 w-5"><path d="M5 8h14l1 12H4L5 8Z" /><path d="M9 8a3 3 0 0 1 6 0" /></svg></span>
                <div className="min-w-0 flex-1"><p className="font-semibold text-slate-900">Par défaut</p><p className="mt-0.5 text-xs text-slate-500">Produits directement rattachés à la catégorie</p></div>
                <span className="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-900">{productsCount} produit(s)</span>
            </div>
            <div className="ml-5 space-y-2 border-l-2 border-emerald-200 py-2 pl-4">
                {products.length > 0 ? products.map((product) => <div key={product.encrypted_id ?? product.id} className="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm"><span className="font-medium text-slate-900">{product.name}</span>{product.code && <span className="ml-2 text-xs text-slate-500">{product.code}</span>}</div>) : <p className="text-sm text-slate-500">Aucun produit disponible.</p>}
            </div>
        </li>
    );
}

export function CategoryDetailsPage() {
    const navigate = useNavigate();
    const [searchParams] = useSearchParams();
    const encryptedId = searchParams.get("category");
    const [category, setCategory] = useState(null);
    const [children, setChildren] = useState([]);
    const [parentOptions, setParentOptions] = useState([]);
    const [canCreate, setCanCreate] = useState(false);
    const [canUpdate, setCanUpdate] = useState(false);
    const [canDelete, setCanDelete] = useState(false);
    const [editOpen, setEditOpen] = useState(false);
    const [formMode, setFormMode] = useState("edit");
    const [editTargetCategory, setEditTargetCategory] = useState(null);
    const [editSaving, setEditSaving] = useState(false);
    const [editError, setEditError] = useState("");
    const [editForm, setEditForm] = useState(null);
    const [editImagePreview, setEditImagePreview] = useState("");
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [deleteSaving, setDeleteSaving] = useState(false);
    const [deleteError, setDeleteError] = useState("");
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    useEffect(() => {
        let active = true;

        if (!encryptedId) {
            setError("Aucune catégorie n’a été sélectionnée.");
            setLoading(false);

            return () => { active = false; };
        }

        axios.get("/api/admin/categories/details", { params: { encrypted_id: encryptedId } })
            .then(({ data }) => {
                if (active) {
                    setCategory(data.category);
                    setChildren(data.children ?? []);
                    setParentOptions(data.parent_options ?? []);
                    setCanCreate(Boolean(data.abilities?.create));
                    setCanUpdate(Boolean(data.abilities?.update));
                    setCanDelete(Boolean(data.abilities?.delete));
                    setError("");
                }
            })
            .catch((requestError) => {
                if (active) setError(requestErrorMessage(requestError));
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        return () => { active = false; };
    }, [encryptedId]);

    useEffect(() => {
        if (!editForm?.image) {
            setEditImagePreview("");

            return undefined;
        }

        const previewUrl = URL.createObjectURL(editForm.image);
        setEditImagePreview(previewUrl);

        return () => URL.revokeObjectURL(previewUrl);
    }, [editForm?.image]);

    function openEditModal(categoryToEdit = category) {
        if (!categoryToEdit) return;

        setFormMode("edit");
        setEditTargetCategory(categoryToEdit);
        setEditForm({
            parent_encrypted_id: categoryToEdit.parent_encrypted_id ?? "",
            code: categoryToEdit.code,
            name: categoryToEdit.name,
            slug: categoryToEdit.slug,
            description: categoryToEdit.description ?? "",
            sort_order: categoryToEdit.sort_order,
            is_active: categoryToEdit.is_active,
            image: null,
        });
        setEditError("");
        setEditOpen(true);
    }

    function openCreateSubcategoryModal() {
        if (!category) return;

        setFormMode("create");
        setEditTargetCategory(null);
        setEditForm({
            parent_encrypted_id: category.encrypted_id,
            code: "",
            name: "",
            slug: "",
            description: "",
            sort_order: 0,
            is_active: true,
            image: null,
        });
        setEditError("");
        setEditOpen(true);
    }

    async function saveCategory(event) {
        event.preventDefault();
        if (!category || !editForm) return;

        setEditSaving(true);
        setEditError("");
        const payload = new FormData();
        if (formMode === "edit") payload.append("encrypted_id", editTargetCategory.encrypted_id);
        payload.append("parent_encrypted_id", editForm.parent_encrypted_id);
        payload.append("code", editForm.code);
        payload.append("name", editForm.name);
        payload.append("slug", editForm.slug);
        payload.append("description", editForm.description);
        payload.append("sort_order", String(editForm.sort_order));
        payload.append("is_active", editForm.is_active ? "1" : "0");
        if (formMode === "edit") payload.append("_method", "PUT");
        if (editForm.image) payload.append("image", editForm.image);

        try {
            await axios.post("/api/admin/categories", payload);
            const { data } = await axios.get("/api/admin/categories/details", { params: { encrypted_id: encryptedId } });
            setCategory(data.category);
            setChildren(data.children ?? []);
            setParentOptions(data.parent_options ?? []);
            setCanCreate(Boolean(data.abilities?.create));
            setCanUpdate(Boolean(data.abilities?.update));
            setCanDelete(Boolean(data.abilities?.delete));
            setEditOpen(false);
        } catch (requestError) {
            const validationErrors = requestError.response?.data?.errors;
            setEditError(validationErrors ? Object.values(validationErrors).flat().join(" ") : requestError.response?.data?.message || `La catégorie n’a pas pu être ${formMode === "create" ? "créée" : "modifiée"}.`);
        } finally {
            setEditSaving(false);
        }
    }

    async function confirmDeleteSubcategory() {
        if (!deleteTarget) return;

        setDeleteSaving(true);
        setDeleteError("");

        try {
            await axios.delete("/api/admin/categories", { data: { encrypted_id: deleteTarget.encrypted_id } });
            const { data } = await axios.get("/api/admin/categories/details", { params: { encrypted_id: encryptedId } });
            setCategory(data.category);
            setChildren(data.children ?? []);
            setParentOptions(data.parent_options ?? []);
            setCanCreate(Boolean(data.abilities?.create));
            setCanUpdate(Boolean(data.abilities?.update));
            setCanDelete(Boolean(data.abilities?.delete));
            setDeleteTarget(null);
        } catch (requestError) {
            const validationErrors = requestError.response?.data?.errors;
            setDeleteError(validationErrors ? Object.values(validationErrors).flat().join(" ") : requestError.response?.data?.message || "La sous-catégorie n’a pas pu être supprimée.");
        } finally {
            setDeleteSaving(false);
        }
    }

    return (
        <section className="space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <nav aria-label="Fil d’Ariane">
                    <ol className="flex flex-wrap items-center gap-2 text-sm">
                        <li><button type="button" onClick={() => navigate("/admin/categories")} className="font-medium text-emerald-800 hover:text-emerald-950">Catégories</button></li>
                        <li aria-hidden="true" className="text-slate-400">›</li>
                        <li aria-current="page" className="font-medium text-slate-700">{category?.name ?? "Détails"}</li>
                    </ol>
                </nav>
                {canUpdate && category && <button type="button" onClick={openEditModal} className="rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900">Modifier</button>}
            </div>

            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}
            {loading ? <div className="rounded-xl border border-slate-200 bg-white px-5 py-12 text-center text-slate-500">Chargement de la catégorie…</div> : category && <>
                <article className="grid gap-6 rounded-2xl border border-slate-200 bg-white p-6 lg:grid-cols-[minmax(0,1fr)_minmax(340px,0.8fr)] lg:items-center">
                    <div className="flex min-w-0 flex-col gap-5 sm:flex-row sm:items-start">
                        {category.image_url ? <img src={category.image_url} alt={`Catégorie ${category.name}`} className="h-24 w-24 shrink-0 rounded-2xl border border-slate-200 object-cover" /> : <div className="flex h-24 w-24 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-sm text-slate-400">Aucune image</div>}
                        <div className="min-w-0 flex-1">
                            <div className="flex flex-wrap items-center gap-3"><h1 className="text-2xl font-semibold tracking-tight text-slate-950">{category.name}</h1><span className={`rounded-full px-3 py-1.5 text-sm font-semibold ${category.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-600"}`}>{category.is_active ? "Active" : "Inactive"}</span></div>
                            <p className="mt-1 break-all text-sm text-slate-500">{category.slug}</p>
                            <p className="mt-3 whitespace-pre-wrap text-sm leading-6 text-slate-600">{category.description || "Aucune description."}</p>
                        </div>
                    </div>
                    <div className="grid grid-cols-2 gap-3 border-t border-slate-100 pt-5 sm:grid-cols-2 lg:border-l lg:border-t-0 lg:pl-6 lg:pt-0">
                        <div className="flex items-center gap-3 rounded-xl bg-slate-50 p-4">
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" className="h-5 w-5" aria-hidden="true"><rect x="3" y="4" width="8" height="7" rx="1.5" /><rect x="13" y="4" width="8" height="7" rx="1.5" /><rect x="3" y="13" width="8" height="7" rx="1.5" /><rect x="13" y="13" width="8" height="7" rx="1.5" /></svg>
                            </span>
                            <div><p className="text-xs font-medium text-slate-500">Sous-catégories</p><p className="text-xl font-semibold text-slate-950">{category.children_count}</p></div>
                        </div>
                        <div className="flex items-center gap-3 rounded-xl bg-slate-50 p-4">
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-800">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" className="h-5 w-5" aria-hidden="true"><path d="M5 8h14l1 12H4L5 8Z" /><path d="M9 8a3 3 0 0 1 6 0" /></svg>
                            </span>
                            <div><p className="text-xs font-medium text-slate-500">Produits</p><p className="text-xl font-semibold text-slate-950">{category.products_count}</p></div>
                        </div>
                    </div>
                </article>

                <div role="tablist" aria-label="Contenu de la catégorie" className="border-b border-slate-200">
                    <button type="button" role="tab" aria-selected="true" className="border-b-2 border-emerald-800 px-4 py-3 text-sm font-semibold text-emerald-900">
                        Produits ({category.products_count})
                    </button>
                </div>

                <article role="tabpanel" className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                        <div><h2 className="font-semibold text-slate-950">Arborescence des produits</h2><p className="mt-1 text-sm text-slate-500">Les produits directement associés à la catégorie principale sont regroupés sous « Par défaut ».</p></div>
                        {canCreate && category.is_active && !category.deleted_at && <button type="button" onClick={openCreateSubcategoryModal} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">Ajouter une sous-catégorie</button>}
                    </div>
                    <div className="p-5">
                        <ul role="tree" aria-label={`Sous-catégories de ${category.name}`} className="space-y-2">
                            <DefaultProductsNode productsCount={category.direct_products_count} products={category.direct_products ?? []} />
                            {children.map((child) => <CategoryTreeNode
                                key={child.encrypted_id}
                                category={child}
                                canUpdate={canUpdate}
                                canDelete={canDelete}
                                onEdit={openEditModal}
                                onDelete={(target) => { setDeleteTarget(target); setDeleteError(""); }}
                            />)}
                        </ul>
                    </div>
                    <p className="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">Le nombre de produits sera calculé dès que le catalogue produits sera disponible.</p>
                </article>
            </>}

            {editOpen && editForm && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4">
                <form onSubmit={saveCategory} className="max-h-[92vh] w-full max-w-2xl space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                    <div><h2 className="text-xl font-semibold text-slate-950">{formMode === "create" ? "Ajouter une sous-catégorie" : "Modifier la catégorie"}</h2><p className="mt-1 text-sm text-slate-500">{formMode === "create" ? `Nouvelle sous-catégorie de ${category?.name}.` : "Modifiez les informations de la catégorie."}</p></div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <label className="space-y-1.5 text-sm font-medium text-slate-700">Code<input required maxLength="50" value={editForm.code} onChange={(event) => setEditForm((current) => ({ ...current, code: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label>
                        <label className="space-y-1.5 text-sm font-medium text-slate-700">Nom<input required maxLength="255" value={editForm.name} onChange={(event) => setEditForm((current) => ({ ...current, name: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label>
                        <label className="space-y-1.5 text-sm font-medium text-slate-700">Slug<input maxLength="255" value={editForm.slug} onChange={(event) => setEditForm((current) => ({ ...current, slug: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label>
                        {formMode === "create" ? <div className="space-y-1.5 text-sm"><span className="block font-medium text-slate-700">Catégorie parente</span><p className="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-slate-700">{category?.name}</p></div> : <label className="space-y-1.5 text-sm font-medium text-slate-700">Catégorie parente<select value={editForm.parent_encrypted_id} onChange={(event) => setEditForm((current) => ({ ...current, parent_encrypted_id: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Aucune (catégorie racine)</option>{parentOptions.filter((parent) => parent.encrypted_id !== editTargetCategory?.encrypted_id).map((parent) => <option key={parent.encrypted_id} value={parent.encrypted_id}>{parent.name} ({parent.code})</option>)}</select></label>}
                        <label className="space-y-1.5 text-sm font-medium text-slate-700">Ordre d’affichage<input type="number" min="0" required value={editForm.sort_order} onChange={(event) => setEditForm((current) => ({ ...current, sort_order: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label>
                        <div className="space-y-2"><label htmlFor="category-detail-image" className="block text-sm font-medium text-slate-700">Image de la catégorie</label><input id="category-detail-image" type="file" accept="image/*" onChange={(event) => setEditForm((current) => ({ ...current, image: event.target.files?.[0] ?? null }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" /><p className="text-xs text-slate-500">Formats image, 2 Mo maximum.</p>{(editImagePreview || editTargetCategory?.image_url) && <img src={editImagePreview || editTargetCategory.image_url} alt="Aperçu de l’image de la catégorie" className="h-20 w-20 rounded-lg border border-slate-200 object-cover" />}</div>
                    </div>
                    <label className="block space-y-1.5 text-sm font-medium text-slate-700">Description<textarea rows="3" maxLength="10000" value={editForm.description} onChange={(event) => setEditForm((current) => ({ ...current, description: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label>
                    <label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" checked={editForm.is_active} onChange={(event) => setEditForm((current) => ({ ...current, is_active: event.target.checked }))} className="rounded border-slate-300 text-emerald-800 focus:ring-emerald-700" />Catégorie active</label>
                    {editError && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{editError}</p>}
                    <div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" disabled={editSaving} onClick={() => setEditOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="submit" disabled={editSaving} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{editSaving ? "Enregistrement…" : formMode === "create" ? "Créer" : "Enregistrer"}</button></div>
                </form>
            </div>}

            {deleteTarget && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4">
                <div role="alertdialog" aria-modal="true" aria-labelledby="delete-subcategory-title" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                    <h2 id="delete-subcategory-title" className="text-lg font-semibold text-slate-950">Supprimer cette sous-catégorie ?</h2>
                    <p className="mt-2 text-sm text-slate-600">« {deleteTarget.name} » sera déplacée dans les catégories supprimées.</p>
                    {deleteError && <p role="alert" className="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{deleteError}</p>}
                    <div className="mt-6 flex justify-end gap-3"><button type="button" disabled={deleteSaving} onClick={() => setDeleteTarget(null)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="button" disabled={deleteSaving} onClick={confirmDeleteSubcategory} className="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{deleteSaving ? "Suppression…" : "Supprimer"}</button></div>
                </div>
            </div>}
        </section>
    );
}
