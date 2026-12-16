import React, { useEffect, useRef, useState } from "react";
import axios from "axios";
import { useNavigate, useSearchParams } from "react-router-dom";
import { ProductPriceFields, ProductPriceWarehouseField } from "./ProductPriceFields";

function requestErrorMessage(error, fallback = "Impossible de charger la catégorie.") {
    const validationErrors = error.response?.data?.errors;

    return validationErrors
        ? Object.values(validationErrors).flat().join(" ")
        : error.response?.data?.message || fallback;
}

function ProductCard({ product, actions }) {
    const [failedImageUrl, setFailedImageUrl] = useState(null);
    const showImage = product.image_url && product.image_url !== failedImageUrl;

    return (
        <li className="relative flex min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div className="flex flex-1 flex-col gap-3 px-3 pb-3 pt-8 text-sm">
                <div className="flex items-start gap-3">
                    <div className="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-100 bg-slate-50">
                        {showImage ? (
                            <img src={product.image_url} alt="" loading="lazy" onError={() => setFailedImageUrl(product.image_url)} className="size-full object-contain" />
                        ) : (
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.4" strokeLinecap="round" strokeLinejoin="round" className="size-6 text-slate-400" role="img" aria-label="Aucune image">
                                <path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9Z" /><path d="m3.5 7.7 8.5 4.4 8.5-4.4M12 12v9" />
                            </svg>
                        )}
                    </div>
                    <div className="min-w-0 flex-1 space-y-1">
                        <p className="break-words font-semibold text-slate-950">{product.name}</p>
                        <p className="break-words text-xs text-slate-600">{product.code} · {product.base_unit ?? "Unité non renseignée"}</p>
                        {product.reference_price != null && (
                            <p className="font-semibold text-slate-900 tabular-nums">{new Intl.NumberFormat("fr-FR", { style: "currency", currency: product.currency, minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(Number(product.reference_price))}</p>
                        )}
                    </div>
                </div>
                <span className={`absolute top-0 right-0 inline-flex items-center gap-1 rounded-bl-lg px-2 py-1 text-xs font-medium ${product.is_active ? "bg-emerald-50 text-emerald-800" : "bg-red-50 text-red-700"}`}>
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="size-3.5" aria-hidden="true">
                        <circle cx="10" cy="10" r="8" />
                        <path d={product.is_active ? "m6.5 10 2.5 2.5 4.5-5" : "m7.5 7.5 5 5m0-5-5 5"} />
                    </svg>
                    {product.is_active ? "Actif" : "Inactif"}
                </span>
                {(actions.manage || actions.edit || actions.remove) && (
                    <div className="mt-auto flex flex-wrap items-center gap-1 border-t border-slate-100 pt-2 text-xs font-semibold">
                        {actions.manage && <button type="button" onClick={() => actions.manage(product)} aria-label={`Gérer ${product.name}`} className="rounded-md bg-emerald-800 px-2 py-1.5 text-white hover:bg-emerald-900">Gérer</button>}
                        {actions.edit && <button type="button" onClick={() => actions.edit(product)} aria-label={`Modifier ${product.name}`} className="rounded-md px-2 py-1.5 text-blue-700 hover:bg-blue-50">Modifier</button>}
                        {actions.remove && <button type="button" onClick={() => actions.remove(product)} aria-label={`Supprimer ${product.name}`} className="rounded-md px-2 py-1.5 text-red-700 hover:bg-red-50">Supprimer</button>}
                    </div>
                )}
            </div>
        </li>
    );
}

function ProductGrid({ products, label, actions, onAdd }) {
    return (
        <ul aria-label={label} className="grid grid-cols-1 gap-3 rounded-lg bg-slate-50 p-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            {products.length > 0 ? products.map((product) => <ProductCard key={product.code} product={product} actions={actions} />) : <li className="col-span-full text-sm text-slate-500">Aucun produit disponible.</li>}
            {onAdd && <li className="col-span-full"><button type="button" onClick={onAdd} className="rounded-lg border border-dashed border-emerald-300 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50">Ajouter un produit</button></li>}
        </ul>
    );
}

function AddSubcategoryButton({ parentName, onClick, label = "Ajouter une sous-catégorie" }) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-label={`Ajouter une sous-catégorie à ${parentName}`}
            className="inline-flex size-11 shrink-0 items-center justify-center rounded-md bg-emerald-800 text-sm font-semibold text-white hover:bg-emerald-900 sm:size-auto sm:px-3 sm:py-1.5"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" className="size-5 sm:hidden" aria-hidden="true">
                <path d="M12 5v14M5 12h14" />
            </svg>
            <span className="hidden sm:inline">{label}</span>
        </button>
    );
}

function CategoryTreeNode({ category, canCreate, canUpdate, canDelete, productActions, onAddProduct, onAddSubcategory, onEdit, onDelete }) {
    const children = category.children ?? [];
    const products = category.products ?? [];
    const [isExpanded, setIsExpanded] = useState(false);
    const canAddSubcategory = canCreate && category.is_active && !category.deleted_at;

    return (
        <li role="treeitem" aria-expanded={isExpanded} className="space-y-2">
            <div className="flex flex-wrap items-start gap-2 rounded-xl border border-slate-200 bg-white p-2 sm:items-center sm:p-3">
                <button type="button" aria-expanded={isExpanded} onClick={() => setIsExpanded((expanded) => !expanded)} className="flex min-w-0 flex-1 basis-32 flex-wrap items-center gap-x-2 gap-y-1 text-left hover:text-emerald-900 sm:basis-0 sm:gap-3">
                    <svg viewBox="0 0 20 20" fill="currentColor" className={`h-4 w-4 shrink-0 text-slate-400 transition-transform ${isExpanded ? "rotate-90" : ""}`} aria-hidden="true"><path fillRule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L10.94 10 7.23 6.29a.75.75 0 1 1 1.06-1.06l4.24 4.24a.75.75 0 0 1 0 1.06l-4.24 4.24a.75.75 0 0 1-1.08 0Z" clipRule="evenodd" /></svg>
                    <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-800" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" className="h-5 w-5"><path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9Z" /><path d="m3.5 7.7 8.5 4.4 8.5-4.4M12 12v9" /></svg></span>
                    <div className="min-w-0 flex-1 break-words"><p className="font-semibold text-slate-900">{category.name}</p><p className="mt-0.5 text-xs text-slate-500">{category.code} · {category.slug}</p></div>
                    <span className="hidden rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800 sm:inline">{category.products_count ?? 0} produit(s)</span>
                    <span className={`hidden rounded-full px-2.5 py-1 text-xs font-semibold sm:inline ${category.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-600"}`}>{category.is_active ? "Active" : "Inactive"}</span>
                </button>
                {(canAddSubcategory || canUpdate || canDelete) && (
                    <div className="ml-auto flex shrink-0 items-center gap-1">
                        {canAddSubcategory && (
                            <AddSubcategoryButton parentName={category.name} label="Ajouter" onClick={() => {
                                setIsExpanded(true);
                                onAddSubcategory(category);
                            }} />
                        )}
                        {canUpdate && (
                            <button
                                type="button"
                                onClick={() => onEdit(category)}
                                aria-label={`Modifier la sous-catégorie ${category.name}`}
                                className="inline-flex size-11 items-center justify-center rounded-md bg-blue-50 text-sm font-semibold text-blue-700 hover:bg-blue-100 sm:size-auto sm:bg-transparent sm:px-2.5 sm:py-1.5 sm:hover:bg-blue-50"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className="size-5 sm:hidden" aria-hidden="true">
                                    <path d="m16 4 4 4M4 20l4.25-1 11-11a2.8 2.8 0 0 0-4-4l-11 11L4 20Z" />
                                </svg>
                                <span className="hidden sm:inline">Modifier</span>
                            </button>
                        )}
                        {canDelete && (
                            <button
                                type="button"
                                onClick={() => onDelete(category)}
                                aria-label={`Supprimer la sous-catégorie ${category.name}`}
                                className="inline-flex size-11 items-center justify-center rounded-md bg-red-50 text-sm font-semibold text-red-700 hover:bg-red-100 sm:size-auto sm:bg-transparent sm:px-2.5 sm:py-1.5 sm:hover:bg-red-50"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className="size-5 sm:hidden" aria-hidden="true">
                                    <path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5" />
                                </svg>
                                <span className="hidden sm:inline">Supprimer</span>
                            </button>
                        )}
                    </div>
                )}
            </div>
            {isExpanded && <div className="ml-2 space-y-3 border-l-2 border-slate-200 py-2 pl-2 sm:ml-5 sm:pl-4">
                <ProductGrid products={products} label={`Produits de ${category.name}`} actions={productActions} onAdd={canUpdate && category.is_active && !category.deleted_at ? () => onAddProduct(category) : undefined} />
                {children.length > 0 && (
                    <ul role="group" className="space-y-2">
                        {children.map((child) => <CategoryTreeNode
                            key={child.code}
                            category={child}
                            canCreate={canCreate}
                            canUpdate={canUpdate}
                            canDelete={canDelete}
                            productActions={productActions}
                            onAddProduct={onAddProduct}
                            onAddSubcategory={onAddSubcategory}
                            onEdit={onEdit}
                            onDelete={onDelete}
                        />)}
                    </ul>
                )}
            </div>}
        </li>
    );
}

function DefaultProductsNode({ productsCount, products = [], productActions, onAdd }) {
    return (
        <li role="treeitem" className="space-y-2">
            <div className="flex flex-wrap items-center gap-3 rounded-xl border border-dashed border-emerald-300 bg-emerald-50/50 p-3">
                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" className="h-5 w-5"><path d="M5 8h14l1 12H4L5 8Z" /><path d="M9 8a3 3 0 0 1 6 0" /></svg></span>
                <div className="min-w-0 flex-1"><p className="font-semibold text-slate-900">Par défaut</p><p className="mt-0.5 text-xs text-slate-500">Produits directement rattachés à la catégorie</p></div>
                <span className="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-900">{productsCount} produit(s)</span>
            </div>
            <div className="ml-5 border-l-2 border-emerald-200 py-2 pl-4">
                <ProductGrid products={products} label="Produits directement rattachés à la catégorie" actions={productActions} onAdd={onAdd} />
            </div>
        </li>
    );
}

function ProductFormDialog({ category, product, units, brands, currency, priceWarehouses, onClose, onSaved }) {
    const dialogRef = useRef(null);
    const [image, setImage] = useState(null);
    const [imagePreview, setImagePreview] = useState("");
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const editing = Boolean(product);
    const defaultUnit = units.find((unit) => unit.code === "UNIT") ?? units[0];
    const currentBrand = brands.find((brand) => brand.code === product?.brand?.code);
    const keepUnavailableBrand = product?.brand && !currentBrand;
    const fieldClassName = "w-full rounded-lg border border-slate-300 px-3 py-2";

    useEffect(() => {
        const dialog = dialogRef.current;
        dialog.showModal();

        return () => dialog.close();
    }, []);

    useEffect(() => {
        if (!image) {
            setImagePreview("");
            return;
        }

        const previewUrl = URL.createObjectURL(image);
        setImagePreview(previewUrl);

        return () => URL.revokeObjectURL(previewUrl);
    }, [image]);

    async function saveProduct(event) {
        event.preventDefault();
        if (saving) return;

        const fields = new FormData(event.currentTarget);
        if (editing) {
            fields.set("product_encrypted_id", product.encrypted_id);
            fields.set("_method", "PUT");
            if (fields.get("brand_encrypted_id") === "keep-existing") fields.delete("brand_encrypted_id");
        } else {
            fields.set("category_encrypted_id", category.encrypted_id);
        }
        fields.set("track_stock", fields.has("track_stock") ? "1" : "0");
        fields.set("is_active", fields.has("is_active") ? "1" : "0");
        setSaving(true);
        setError("");

        try {
            await axios.post("/api/admin/categories/products", fields);
        } catch (requestError) {
            setError(requestErrorMessage(requestError, "Le produit n’a pas pu être enregistré."));
            setSaving(false);
            return;
        }

        await onSaved();
    }

    return (
        <dialog
            ref={dialogRef}
            aria-labelledby="product-form-title"
            onCancel={(event) => {
                event.preventDefault();
                if (!saving) onClose();
            }}
            className="m-auto max-h-[92vh] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-950/50"
        >
            <form onSubmit={saveProduct} className="space-y-4">
                <div>
                    <h2 id="product-form-title" className="text-xl font-semibold text-slate-950">{editing ? "Modifier le produit" : "Ajouter un produit"}</h2>
                    <p className="mt-1 text-sm text-slate-500">{editing ? product.name : `Catégorie « ${category.name} »`}</p>
                </div>
                <fieldset disabled={saving} className="grid gap-4 sm:grid-cols-2">
                    <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                        Nom
                        <input name="name" required maxLength={255} defaultValue={product?.name ?? ""} className={fieldClassName} />
                    </label>
                    <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                        Code
                        <input name="code" required maxLength={50} defaultValue={product?.code ?? ""} className={fieldClassName} />
                    </label>
                    <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                        Slug
                        <input name="slug" maxLength={255} pattern="[a-z0-9]+(?:-[a-z0-9]+)*" defaultValue={product?.slug ?? ""} placeholder="Généré si laissé vide" className={fieldClassName} />
                    </label>
                    <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                        Référence
                        <input name="reference" maxLength={100} defaultValue={product?.reference ?? ""} className={fieldClassName} />
                    </label>
                    {editing ? (
                        <div className="space-y-1.5 text-sm">
                            <p className="font-medium text-slate-700">Unité de base</p>
                            <p className="rounded-lg bg-slate-50 px-3 py-2 text-slate-700">{product.base_unit}</p>
                        </div>
                    ) : <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                        Unité de base
                        <select name="base_unit_encrypted_id" required defaultValue={defaultUnit?.encrypted_id ?? ""} disabled={units.length === 0} className={fieldClassName}>
                            <option value="" disabled>Choisir une unité</option>
                            {units.map((unit) => <option key={unit.encrypted_id} value={unit.encrypted_id}>{unit.name} ({unit.symbol})</option>)}
                        </select>
                    </label>}
                    <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                        Marque
                        <select name="brand_encrypted_id" defaultValue={currentBrand?.encrypted_id ?? (keepUnavailableBrand ? "keep-existing" : "")} className={fieldClassName}>
                            <option value="">Aucune marque</option>
                            {keepUnavailableBrand && <option value="keep-existing">{product.brand.name}</option>}
                            {brands.map((brand) => <option key={brand.encrypted_id} value={brand.encrypted_id}>{brand.name} ({brand.code})</option>)}
                        </select>
                    </label>
                    <label className="block space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">
                        Description
                        <textarea name="description" rows={3} maxLength={10000} defaultValue={product?.description ?? ""} className={fieldClassName} />
                    </label>
                    <div className="space-y-2 sm:col-span-2">
                        <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                            {product?.has_gallery_primary_image ? "Image de secours" : "Image principale"}
                            <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" onChange={(event) => setImage(event.target.files?.[0] ?? null)} aria-describedby="product-image-formats" className={fieldClassName} />
                        </label>
                        <p id="product-image-formats" className="text-xs text-slate-500">JPEG, PNG, WebP ou GIF. 2 Mo maximum.</p>
                        {(imagePreview || product?.fallback_image_url) && <img src={imagePreview || product.fallback_image_url} alt="Aperçu de l’image du produit" className="h-20 w-20 rounded-lg border border-slate-200 object-cover" />}
                    </div>
                    <label className="flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" name="track_stock" defaultChecked={product?.track_stock ?? true} className="rounded border-slate-300 text-emerald-800 focus:ring-emerald-700" />
                        Suivre le stock
                    </label>
                    <label className="flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" name="is_active" defaultChecked={product?.is_active ?? true} className="rounded border-slate-300 text-emerald-800 focus:ring-emerald-700" />
                        Produit actif
                    </label>
                    {!editing && priceWarehouses.length > 0 && (
                        <div className="space-y-4 sm:col-span-2">
                            <ProductPriceWarehouseField warehouses={priceWarehouses} />
                            <ProductPriceFields currency={currency} />
                        </div>
                    )}
                    {!editing && priceWarehouses.length === 0 && <p className="text-sm text-slate-600 sm:col-span-2">Un entrepôt actif est nécessaire pour renseigner les prix.</p>}
                </fieldset>
                {!editing && units.length === 0 && <p className="text-sm text-slate-600">Aucune unité active. Activez ou créez une unité pour ajouter un produit.</p>}
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4">
                    <button type="button" onClick={onClose} disabled={saving} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button>
                    <button type="submit" disabled={saving || (!editing && units.length === 0)} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60">{saving ? "Enregistrement…" : editing ? "Enregistrer" : "Ajouter le produit"}</button>
                </div>
            </form>
        </dialog>
    );
}

function DeleteProductDialog({ product, onClose, onSaved }) {
    const dialogRef = useRef(null);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");

    useEffect(() => {
        const dialog = dialogRef.current;
        dialog.showModal();
        return () => dialog.close();
    }, []);

    async function submit(event) {
        event.preventDefault();
        if (saving) return;

        setSaving(true);
        setError("");

        try {
            await axios.delete("/api/admin/categories/products", { data: { product_encrypted_id: product.encrypted_id } });
        } catch (requestError) {
            setError(requestErrorMessage(requestError, "Le produit n’a pas pu être supprimé."));
            setSaving(false);
            return;
        }

        await onSaved();
    }

    return (
        <dialog
            ref={dialogRef}
            aria-labelledby="delete-product-title"
            onCancel={(event) => {
                event.preventDefault();
                if (!saving) onClose();
            }}
            className="m-auto max-h-[92vh] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-950/50"
        >
            <form onSubmit={submit} className="space-y-4">
                <div>
                    <h2 id="delete-product-title" className="text-xl font-semibold text-slate-950">Supprimer le produit ?</h2>
                    <p className="mt-1 text-sm text-slate-600">{product.name} ({product.code})</p>
                </div>
                <p className="text-sm text-slate-600">Le produit sera retiré du catalogue.</p>
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4">
                    <button type="button" onClick={onClose} disabled={saving} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button>
                    <button type="submit" disabled={saving} className="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800 disabled:opacity-60">
                        {saving ? "Suppression…" : "Supprimer"}
                    </button>
                </div>
            </form>
        </dialog>
    );
}

export function CategoryDetailsPage() {
    const navigate = useNavigate();
    const [searchParams] = useSearchParams();
    const encryptedId = searchParams.get("category");
    const [details, setDetails] = useState(null);
    const {
        category,
        children = [],
        parent_options: parentOptions = [],
        product_unit_options: productUnits = [],
        product_brand_options: productBrands = [],
        product_currency: productCurrency = "MGA",
        price_warehouse_options: priceWarehouses = [],
        abilities = {},
    } = details ?? {};
    const { create: canCreate, update: canUpdate, delete: canDelete } = abilities;
    const [productTask, setProductTask] = useState(null);
    const productActions = {
        manage: canUpdate ? (product) => navigate({
            pathname: "/admin/products/manage",
            search: new URLSearchParams({ product: product.encrypted_id }).toString(),
        }) : undefined,
        edit: canUpdate ? (product) => setProductTask({ type: "edit", product }) : undefined,
        remove: canDelete ? (product) => setProductTask({ type: "delete", product }) : undefined,
    };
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
                    setDetails(data);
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

    function openCreateSubcategoryModal(parentCategory) {
        setFormMode("create");
        setEditTargetCategory(null);
        setEditForm({
            parent_encrypted_id: parentCategory.encrypted_id,
            parent_name: parentCategory.name,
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
            setDetails(data);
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
            setDetails(data);
            setDeleteTarget(null);
        } catch (requestError) {
            const validationErrors = requestError.response?.data?.errors;
            setDeleteError(validationErrors ? Object.values(validationErrors).flat().join(" ") : requestError.response?.data?.message || "La sous-catégorie n’a pas pu être supprimée.");
        } finally {
            setDeleteSaving(false);
        }
    }

    function openCreateProduct(target) {
        setProductTask({ type: "create", category: target });
    }

    async function refreshAfterProductChange() {
        setError("");

        try {
            const { data } = await axios.get("/api/admin/categories/details", { params: { encrypted_id: encryptedId } });
            setDetails(data);
        } catch {
            setError("L’action a été enregistrée. Actualisez la page pour mettre la liste à jour.");
        } finally {
            setProductTask(null);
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
                        {canCreate && category.is_active && !category.deleted_at && <AddSubcategoryButton parentName={category.name} onClick={() => openCreateSubcategoryModal(category)} />}
                    </div>
                    <div className="p-5">
                        <ul role="tree" aria-label={`Sous-catégories de ${category.name}`} className="space-y-2">
                            <DefaultProductsNode
                                productsCount={category.direct_products_count}
                                products={category.direct_products ?? []}
                                productActions={productActions}
                                onAdd={canUpdate && category.is_active && !category.deleted_at ? () => openCreateProduct(category) : undefined}
                            />
                            {children.map((child) => <CategoryTreeNode
                                key={child.code}
                                category={child}
                                canCreate={canCreate}
                                canUpdate={canUpdate}
                                canDelete={canDelete}
                                productActions={productActions}
                                onAddProduct={openCreateProduct}
                                onAddSubcategory={openCreateSubcategoryModal}
                                onEdit={openEditModal}
                                onDelete={(target) => { setDeleteTarget(target); setDeleteError(""); }}
                            />)}
                        </ul>
                    </div>
                </article>
            </>}

            {(productTask?.type === "create" || productTask?.type === "edit") && <ProductFormDialog
                category={productTask.category}
                product={productTask.product}
                units={productUnits}
                brands={productBrands}
                currency={productCurrency}
                priceWarehouses={priceWarehouses}
                onClose={() => setProductTask(null)}
                onSaved={refreshAfterProductChange}
            />}

            {productTask?.type === "delete" && <DeleteProductDialog
                product={productTask.product}
                onClose={() => setProductTask(null)}
                onSaved={refreshAfterProductChange}
            />}

            {editOpen && editForm && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4">
                <form onSubmit={saveCategory} className="max-h-[92vh] w-full max-w-2xl space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                    <div><h2 className="text-xl font-semibold text-slate-950">{formMode === "create" ? "Ajouter une sous-catégorie" : "Modifier la catégorie"}</h2>{formMode === "edit" && <p className="mt-1 text-sm text-slate-500">Modifiez les informations de la catégorie.</p>}</div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <label className="space-y-1.5 text-sm font-medium text-slate-700">Code<input required maxLength="50" value={editForm.code} onChange={(event) => setEditForm((current) => ({ ...current, code: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label>
                        <label className="space-y-1.5 text-sm font-medium text-slate-700">Nom<input required maxLength="255" value={editForm.name} onChange={(event) => setEditForm((current) => ({ ...current, name: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label>
                        <label className="space-y-1.5 text-sm font-medium text-slate-700">Slug<input maxLength="255" value={editForm.slug} onChange={(event) => setEditForm((current) => ({ ...current, slug: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label>
                        {formMode === "create" ? <div className="space-y-1.5 text-sm"><span className="block font-medium text-slate-700">Catégorie parente</span><p className="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-slate-700">{editForm.parent_name}</p></div> : <label className="space-y-1.5 text-sm font-medium text-slate-700">Catégorie parente<select value={editForm.parent_encrypted_id} onChange={(event) => setEditForm((current) => ({ ...current, parent_encrypted_id: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Aucune (catégorie racine)</option>{parentOptions.filter((parent) => parent.encrypted_id !== editTargetCategory?.encrypted_id).map((parent) => <option key={parent.encrypted_id} value={parent.encrypted_id}>{parent.name} ({parent.code})</option>)}</select></label>}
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
