import React, { useEffect, useRef, useState } from "react";
import axios from "axios";
import { Link, useSearchParams } from "react-router-dom";
import { ProductBarcodeDialog } from "./ProductBarcodeDialog";
import { ProductBarcodeValue } from "./ProductBarcodeValue";
import { ProductImageDialog } from "./ProductImageDialog";
import { ProductPackagingDialog } from "./ProductPackagingDialog";
import { ProductPriceFields } from "./ProductPriceFields";
import { requestErrorMessage } from "./requestErrorMessage";

const tabs = [
    { id: "prices", label: "Prix" },
    { id: "units", label: "Unités" },
    { id: "images", label: "Images" },
    { id: "barcodes", label: "Codes-barres" },
    { id: "packagings", label: "Emballages" },
    { id: "stock", label: "Stock" },
    { id: "movements", label: "Mouvements" },
    { id: "price-history", label: "Historique des prix" },
];
const quantityFormatter = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 6 });
const dateFormatter = new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeStyle: "short" });
const movementLabels = {
    OPENING_BALANCE: "Stock initial",
    INVENTORY_GAIN: "Gain d’inventaire",
    INVENTORY_LOSS: "Perte d’inventaire",
    DAMAGE: "Détérioration",
    LOSS: "Perte",
    CORRECTION: "Correction",
};

function formatMoney(value, currency) {
    return value == null ? "—" : new Intl.NumberFormat("fr-FR", {
        style: "currency",
        currency,
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(Number(value));
}

function formatQuantity(value) {
    return value == null ? "—" : quantityFormatter.format(Number(value));
}

function formatDate(value) {
    return value ? dateFormatter.format(new Date(value)) : "—";
}

function ProductPreviewImage({ image, name }) {
    const [failedUrl, setFailedUrl] = useState(null);

    return (
        <div className="flex size-12 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
            {image?.url && image.url !== failedUrl ? (
                <img src={image.url} alt={image.alt_text || (name ? `Image de ${name}` : "Image du produit")} loading="lazy" onError={() => setFailedUrl(image.url)} className="size-full object-contain" />
            ) : (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" className="size-5 text-slate-400" role="img" aria-label="Aucune image">
                    <path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9Z" /><path d="m3.5 7.7 8.5 4.4 8.5-4.4M12 12v9" />
                </svg>
            )}
        </div>
    );
}

const tabTables = {
    packagings: {
        emptyMessage: "Aucun emballage associé à ce produit.",
        columns: [
            ["Image", (entry) => <ProductPreviewImage image={{ url: entry.packaging?.image_url }} name={entry.packaging?.name} />],
            ["Type", (entry) => entry.packaging?.packaging_type_name ?? "—"],
            ["Désignation", (entry) => <>
                <span className="font-medium text-slate-900">{entry.packaging?.name ?? "Emballage indisponible"}</span>
                {entry.packaging && <p className="mt-1 text-xs text-slate-500">{entry.packaging.code}{entry.packaging.is_available ? "" : " · Indisponible dans le catalogue"}</p>}
            </>],
            ["Quantité/Emballage", (entry) => entry.quantity_per_packaging == null ? "—" : quantityFormatter.format(entry.quantity_per_packaging)],
            ["Montant de la consigne", (entry, currency) => entry.packaging?.is_deposit_required ? formatMoney(entry.packaging.deposit_amount, currency) : "—"],
            ["Réutilisable", (entry) => entry.packaging ? (entry.packaging.is_reusable ? "Oui" : "Non") : "—"],
            ["Description", (entry) => entry.description ?? "—"],
            ["Principal", (entry) => entry.is_primary ? "Oui" : "—"],
            ["Statut", (entry) => entry.is_active ? "Active" : "Inactive"],
        ],
    },
    barcodes: {
        emptyMessage: "Aucun code-barres enregistré pour ce produit.",
        columns: [
            ["Images", (entry) => <ProductPreviewImage image={entry.image} name={entry.product_unit?.name} />],
            ["Code-barres", (entry) => <ProductBarcodeValue barcode={entry.barcode} type={entry.type} />, "max-w-96"],
            ["Type", (entry) => entry.type ?? "—"],
            ["Affectation", (entry) => entry.product_unit?.name ?? "Produit entier"],
            ["Principal", (entry) => entry.is_primary ? "Oui" : "—"],
            ["Statut", (entry) => entry.deleted_at ? "Archivé" : entry.is_active ? "Actif" : "Inactif"],
            ["Date d’ajout", (entry) => entry.created_at ? <time dateTime={entry.created_at}>{formatDate(entry.created_at)}</time> : "—"],
        ],
    },
    images: {
        emptyMessage: "Aucune image enregistrée pour ce produit.",
        columns: [
            ["Aperçu", (entry) => (
                <a href={entry.image_url} target="_blank" rel="noreferrer" aria-label={`Ouvrir ${entry.original_name || "l’image"} dans un nouvel onglet`}>
                    <img src={entry.image_url} alt={entry.alt_text || ""} loading="lazy" className="h-16 w-20 rounded-lg border border-slate-200 bg-slate-50 object-contain" />
                </a>
            )],
            ["Fichier", (entry) => <>
                <span className="font-medium text-slate-900">{entry.original_name || "Image"}</span>
                {entry.alt_text && <p className="mt-1 text-xs text-slate-500">{entry.alt_text}</p>}
            </>],
            ["Affectation", (entry) => entry.product_unit?.name ?? "Produit entier"],
            ["Image principale", (entry) => entry.is_primary ? "Oui" : "—"],
            ["Ordre", (entry) => entry.sort_order],
            ["Statut", (entry) => entry.is_active ? "Active" : "Inactive"],
        ],
    },
    units: {
        emptyMessage: "Aucune unité enregistrée pour ce produit.",
        columns: [
            ["Image", (entry) => <ProductPreviewImage image={entry.image} name={entry.name} />],
            ["Code", (entry) => entry.code],
            ["Nom", (entry) => <>
                <span className="font-medium text-slate-900">{entry.name}</span>
                {entry.description && <p className="mt-1 text-xs text-slate-500">{entry.description}</p>}
            </>],
            ["Unité de mesure", (entry) => entry.unit ? `${entry.unit.name} (${entry.unit.symbol})` : "—"],
            ["Facteur de conversion", (entry) => quantityFormatter.format(entry.conversion_factor)],
            ["Rôle", (entry) => [entry.is_base && "De base", entry.is_default && "Par défaut"].filter(Boolean).join(" · ") || "—"],
            ["Statut", (entry) => entry.is_active ? "Active" : "Inactive"],
        ],
    },
    stock: {
        emptyMessage: "Aucun stock enregistré pour ce produit.",
        columns: [
            ["Entrepôt", (entry) => entry.warehouse?.name ?? "—"],
            ["Quantité", (entry) => formatQuantity(entry.quantity)],
            ["Endommagée", (entry) => formatQuantity(entry.damaged_quantity)],
            ["Minimum", (entry) => formatQuantity(entry.minimum_quantity)],
            ["Maximum", (entry) => formatQuantity(entry.maximum_quantity)],
            ["Dernier inventaire", (entry) => formatDate(entry.last_counted_at)],
        ],
    },
    movements: {
        emptyMessage: "Aucun mouvement enregistré pour ce produit.",
        columns: [
            ["Date", (entry) => formatDate(entry.occurred_at)],
            ["Référence", (entry) => entry.reference],
            ["Entrepôt", (entry) => entry.warehouse?.name ?? "—"],
            ["Type", (entry) => movementLabels[entry.type] ?? entry.type],
            ["Variation", (entry) => formatQuantity(entry.quantity_delta)],
            ["Avant", (entry) => formatQuantity(entry.quantity_before)],
            ["Après", (entry) => formatQuantity(entry.quantity_after)],
        ],
    },
    "price-history": {
        emptyMessage: "Aucune modification de prix enregistrée.",
        columns: [
            ["Date", (entry) => formatDate(entry.effective_at)],
            ["Tarif", (entry) => entry.price_type],
            ["Ancien prix", (entry) => formatMoney(entry.old_price, entry.currency)],
            ["Nouveau prix", (entry) => formatMoney(entry.new_price, entry.currency)],
            ["Utilisateur", (entry) => entry.changed_by ?? "—"],
            ["Motif", (entry) => entry.reason ?? "—"],
        ],
    },
};

function ProductSummary({ product }) {
    const [failedImage, setFailedImage] = useState(null);
    const attributes = [
        ["Catégorie", product.category?.name],
        ["Marque", product.brand?.name],
        ["Unité de base", product.base_unit],
        ["Référence", product.reference],
        ["Suivi du stock", product.track_stock ? "Activé" : "Désactivé"],
    ];

    return (
        <article className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
            <div className="flex items-start gap-4 sm:gap-6">
                <div className="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 sm:size-28">
                    {product.image_url && failedImage !== product.image_url ? (
                        <img src={product.image_url} alt="" onError={() => setFailedImage(product.image_url)} className="size-full object-contain" />
                    ) : (
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" className="size-9 text-slate-400" aria-hidden="true">
                            <path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9Z" /><path d="m3.5 7.7 8.5 4.4 8.5-4.4M12 12v9" />
                        </svg>
                    )}
                </div>
                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center gap-2.5">
                        <h1 className="break-words text-xl font-semibold text-slate-950 sm:text-2xl">{product.name}</h1>
                        <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${product.is_active ? "bg-emerald-50 text-emerald-800" : "bg-red-50 text-red-700"}`}>
                            {product.is_active ? "Actif" : "Inactif"}
                        </span>
                    </div>
                    <p className="mt-1 break-words text-sm text-slate-600">{product.code}</p>
                    {product.description && <p className="mt-3 whitespace-pre-wrap break-words text-sm text-slate-700">{product.description}</p>}
                </div>
            </div>
            <dl className="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4 text-sm sm:mt-6 sm:grid-cols-3 lg:grid-cols-5">
                {attributes.filter(([, value]) => value).map(([label, value]) => (
                    <div key={label} className="min-w-0">
                        <dt className="text-xs font-medium text-slate-500">{label}</dt>
                        <dd className="mt-1 break-words font-medium text-slate-900">{value}</dd>
                    </div>
                ))}
            </dl>
        </article>
    );
}

function ProductPricesForm({ product, productId, currency, onSaved }) {
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");

    async function savePrices(event) {
        event.preventDefault();
        if (saving) return;

        const values = Object.fromEntries(new FormData(event.currentTarget));
        setSaving(true);
        setError("");
        try {
            const { data } = await axios.put("/api/admin/categories/products/prices", {
                ...values,
                product_encrypted_id: productId,
            });
            onSaved(data.message);
        } catch (requestError) {
            setError(requestErrorMessage(requestError, "Les prix n’ont pas pu être enregistrés."));
        } finally {
            setSaving(false);
        }
    }

    return (
        <form onSubmit={savePrices} className="max-w-2xl space-y-4 p-4 sm:p-6">
            <p className="text-sm text-slate-600">Prix par unité de base{product.base_unit ? ` · ${product.base_unit}` : ""}</p>
            <fieldset disabled={saving} className="space-y-4">
                <ProductPriceFields product={product} currency={product.currency ?? currency} />
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                    Motif de la modification
                    <textarea name="reason" rows={2} maxLength={1000} className="w-full rounded-lg border border-slate-300 px-3 py-2" />
                </label>
            </fieldset>
            {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
            <button type="submit" disabled={saving} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60">
                {saving ? "Enregistrement…" : "Enregistrer les prix"}
            </button>
        </form>
    );
}

function ProductUnitDialog({ unit, unitOptions, productId, removing, onClose, onSaved }) {
    const dialogRef = useRef(null);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const [isActive, setIsActive] = useState(unit?.is_active ?? true);
    const [isDefault, setIsDefault] = useState(unit?.is_default ?? false);
    const isBase = unit?.is_base;
    const currentUnit = unitOptions.find((option) => option.code === unit?.unit?.code);
    const fieldClass = "w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 disabled:bg-slate-100";

    useEffect(() => {
        const dialog = dialogRef.current;
        dialog.showModal();
        return () => dialog.close();
    }, []);

    async function submit(event) {
        event.preventDefault();
        if (saving) return;

        const fields = Object.fromEntries(new FormData(event.currentTarget));
        setSaving(true);
        setError("");

        try {
            const { data } = await axios({
                url: "/api/admin/categories/products/units",
                method: removing ? "delete" : unit ? "put" : "post",
                data: {
                    product_encrypted_id: productId,
                    product_unit_encrypted_id: unit?.encrypted_id,
                    ...(removing ? {} : {
                        ...fields,
                        unit_encrypted_id: isBase ? unit.unit.encrypted_id : fields.unit_encrypted_id,
                        is_active: isActive,
                        is_default: isActive && isDefault,
                    }),
                },
            });
            dialogRef.current?.close();
            onSaved(data.message);
        } catch (requestError) {
            setError(requestErrorMessage(requestError, "Impossible d’enregistrer cette opération."));
        } finally {
            setSaving(false);
        }
    }

    return (
        <dialog ref={dialogRef} aria-labelledby="product-unit-dialog-title" onCancel={(event) => {
            event.preventDefault();
            if (!saving) onClose();
        }} className="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-950/50">
            <form onSubmit={submit} className="space-y-4">
                <h2 id="product-unit-dialog-title" className="text-lg font-semibold text-slate-950">
                    {removing ? "Supprimer l’unité" : unit ? "Modifier l’unité" : "Ajouter une unité"}
                </h2>
                {removing ? (
                    <p className="text-sm text-slate-600">Supprimer « {unit.name} » de ce produit ?</p>
                ) : (
                    <fieldset disabled={saving} className="grid gap-4 text-sm text-slate-700 sm:grid-cols-2">
                        <label className="space-y-1.5">Code
                            <input name="code" required maxLength={50} defaultValue={unit?.code} className={fieldClass} />
                        </label>
                        <label className="space-y-1.5">Nom
                            <input name="name" required maxLength={150} defaultValue={unit?.name} className={fieldClass} />
                        </label>
                        <label className="space-y-1.5">Unité de mesure
                            <select name="unit_encrypted_id" required disabled={isBase} defaultValue={currentUnit?.encrypted_id ?? unit?.unit?.encrypted_id ?? ""} className={fieldClass}>
                                <option value="" disabled>Sélectionner une unité</option>
                                {unit?.unit && !currentUnit && <option value={unit.unit.encrypted_id}>{unit.unit.name} ({unit.unit.symbol})</option>}
                                {unitOptions.map((option) => <option key={option.code} value={option.encrypted_id}>{option.name} ({option.symbol})</option>)}
                            </select>
                        </label>
                        <label className="space-y-1.5">Quantité en unités de base
                            <input name="conversion_factor" type="number" required min="0.000001" max="999999999999.999999" step="0.000001" readOnly={isBase} defaultValue={unit?.conversion_factor ?? "1"} className={fieldClass} />
                        </label>
                        <label className="space-y-1.5">Ordre d’affichage
                            <input name="sort_order" type="number" required min="0" max="4294967295" defaultValue={unit?.sort_order ?? 0} className={fieldClass} />
                        </label>
                        <label className="space-y-1.5 sm:col-span-2">Description
                            <textarea name="description" rows={2} maxLength={10000} defaultValue={unit?.description ?? ""} className={fieldClass} />
                        </label>
                        <label className="flex items-center gap-2">
                            <input type="checkbox" checked={isActive} disabled={isBase} onChange={(event) => setIsActive(event.target.checked)} /> Active
                        </label>
                        <label className="flex items-center gap-2">
                            <input type="checkbox" checked={isActive && isDefault} disabled={!isActive || (isBase && unit.is_default)} onChange={(event) => setIsDefault(event.target.checked)} /> Par défaut
                        </label>
                    </fieldset>
                )}
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4">
                    <button type="button" disabled={saving} onClick={onClose} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 disabled:opacity-60">Annuler</button>
                    <button type="submit" disabled={saving} className={`rounded-lg px-4 py-2 text-sm font-semibold text-white disabled:opacity-60 ${removing ? "bg-red-700 hover:bg-red-800" : "bg-emerald-800 hover:bg-emerald-900"}`}>
                        {saving ? "En cours…" : removing ? "Supprimer" : "Enregistrer"}
                    </button>
                </div>
            </form>
        </dialog>
    );
}

function ProductUnitsPanel({ details, productId, loading, onRefresh, onSaved, pageLink }) {
    const [dialog, setDialog] = useState(null);
    const unitOptions = details?.product_unit_options ?? [];

    return (
        <>
            <div className="flex flex-wrap items-center justify-end gap-3 border-b border-slate-100 p-4 sm:px-6">
                {details && unitOptions.length === 0 && <p className="text-sm text-slate-600">Aucune unité de mesure active dans le catalogue.</p>}
                <button type="button" disabled={loading} onClick={onRefresh} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">
                    Actualiser
                </button>
                <button type="button" disabled={unitOptions.length === 0} onClick={() => setDialog({ unit: null })} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60">
                    Ajouter une unité
                </button>
            </div>
            {loading && <p role="status" className="p-6 text-sm text-slate-600">Chargement des unités…</p>}
            {details && <ProductEntries tab="units" entries={details.entries} pagination={details.pagination} pageLink={pageLink} renderActions={(unit) => (
                <div className="flex flex-wrap gap-2">
                    <button type="button" onClick={() => setDialog({ unit })} aria-label={`Modifier ${unit.name}`} className="rounded-md px-2 py-1 font-semibold text-emerald-800 hover:bg-emerald-50">Modifier</button>
                    {!unit.is_base && details.abilities.delete && (
                        <button type="button" onClick={() => setDialog({ unit, removing: true })} aria-label={`Supprimer ${unit.name}`} className="rounded-md px-2 py-1 font-semibold text-red-700 hover:bg-red-50">Supprimer</button>
                    )}
                </div>
            )} />}
            {details && dialog && <ProductUnitDialog {...dialog} unitOptions={unitOptions} productId={productId} onClose={() => setDialog(null)} onSaved={(message) => {
                setDialog(null);
                onSaved(message);
            }} />}
        </>
    );
}

function ProductImagesPanel({ details, productId, loading, onRefresh, onSaved, pageLink }) {
    const [dialog, setDialog] = useState(null);

    return (
        <>
            <div className="flex flex-wrap items-center justify-end gap-3 border-b border-slate-100 p-4 sm:px-6">
                <button type="button" disabled={loading} onClick={onRefresh} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">
                    Actualiser
                </button>
                <button type="button" disabled={!details} onClick={() => setDialog({ image: null })} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60">
                    Ajouter une image
                </button>
            </div>
            {loading && <p role="status" className="p-6 text-sm text-slate-600">Chargement des images…</p>}
            {details && <ProductEntries tab="images" entries={details.entries} pagination={details.pagination} pageLink={pageLink} renderActions={(image) => (
                <div className="flex flex-wrap gap-2">
                    <button type="button" onClick={() => setDialog({ image })} aria-label={`Modifier ${image.original_name || "l’image"}`} className="rounded-md px-2 py-1 font-semibold text-emerald-800 hover:bg-emerald-50">Modifier</button>
                    {details.abilities.delete && (
                        <button type="button" onClick={() => setDialog({ image, removing: true })} aria-label={`Supprimer ${image.original_name || "l’image"}`} className="rounded-md px-2 py-1 font-semibold text-red-700 hover:bg-red-50">Supprimer</button>
                    )}
                </div>
            )} />}
            {details && dialog && <ProductImageDialog {...dialog} unitOptions={details.image_unit_options} productId={productId} onClose={() => setDialog(null)} onSaved={(message) => {
                setDialog(null);
                onSaved(message);
            }} />}
        </>
    );
}

function ProductBarcodesPanel({ details, productId, loading, onRefresh, onSaved, pageLink, archived, archiveLink }) {
    const [dialog, setDialog] = useState(null);
    const actionClass = "rounded-md px-2 py-1 font-semibold text-emerald-800 hover:bg-emerald-50";
    const canRestore = details?.abilities.restore;

    return (
        <>
            <div className="flex flex-wrap items-center justify-end gap-3 border-b border-slate-100 p-4 sm:px-6">
                <Link to={archiveLink} className="mr-auto text-sm font-semibold text-emerald-800 hover:text-emerald-950">
                    {archived ? "Retour aux codes-barres" : "Voir les archives"}
                </Link>
                <button type="button" disabled={loading} onClick={onRefresh} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">
                    Actualiser
                </button>
                {!archived && (
                    <button type="button" disabled={!details} onClick={() => setDialog({ barcode: null, action: "save" })} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60">
                        Ajouter un code-barres
                    </button>
                )}
            </div>
            {loading && <p role="status" className="p-6 text-sm text-slate-600">Chargement des codes-barres…</p>}
            {details && <ProductEntries
                tab="barcodes"
                entries={details.entries}
                pagination={details.pagination}
                pageLink={pageLink}
                emptyMessage={archived ? "Aucun code-barres archivé pour ce produit." : undefined}
                renderActions={archived && !canRestore ? undefined : (barcode) => archived ? (
                    <button type="button" onClick={() => setDialog({ barcode, action: "restore" })} aria-label={`Restaurer ${barcode.barcode}`} className={actionClass}>Restaurer</button>
                ) : (
                    <div className="flex flex-wrap gap-2">
                        <button type="button" onClick={() => setDialog({ barcode, action: "save" })} aria-label={`Modifier ${barcode.barcode}`} className={actionClass}>Modifier</button>
                        {details.abilities.delete && (
                            <button type="button" onClick={() => setDialog({ barcode, action: "archive" })} aria-label={`Archiver ${barcode.barcode}`} className="rounded-md px-2 py-1 font-semibold text-red-700 hover:bg-red-50">Archiver</button>
                        )}
                    </div>
                )}
            />}
            {details && dialog && <ProductBarcodeDialog {...dialog} unitOptions={details.barcode_unit_options} productId={productId} onClose={() => setDialog(null)} onSaved={(message) => {
                setDialog(null);
                onSaved(message);
            }} />}
        </>
    );
}

function ProductPackagingsPanel({ details, productId, loading, onRefresh, onSaved, pageLink }) {
    const [dialog, setDialog] = useState(null);
    const options = details?.packaging_options ?? [];

    return (
        <>
            <div className="flex flex-wrap items-center justify-end gap-3 border-b border-slate-100 p-4 sm:px-6">
                {details && options.length === 0 && <p className="text-sm text-slate-600">Aucun autre emballage actif disponible dans le catalogue.</p>}
                <button type="button" disabled={loading} onClick={onRefresh} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">
                    Actualiser
                </button>
                <button type="button" disabled={options.length === 0} onClick={() => setDialog({ association: null })} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60">
                    Associer un emballage
                </button>
            </div>
            {loading && <p role="status" className="p-6 text-sm text-slate-600">Chargement des emballages…</p>}
            {details && <ProductEntries tab="packagings" entries={details.entries} currency={details.currency} pagination={details.pagination} pageLink={pageLink} renderActions={(association) => (
                <div className="flex flex-wrap gap-2">
                    <button type="button" onClick={() => setDialog({ association })} aria-label={`Modifier ${association.packaging?.name || "l’association"}`} className="rounded-md px-2 py-1 font-semibold text-emerald-800 hover:bg-emerald-50">Modifier</button>
                    {details.abilities.delete && (
                        <button type="button" onClick={() => setDialog({ association, removing: true })} aria-label={`Retirer ${association.packaging?.name || "l’emballage"}`} className="rounded-md px-2 py-1 font-semibold text-red-700 hover:bg-red-50">Retirer</button>
                    )}
                </div>
            )} />}
            {details && dialog && <ProductPackagingDialog {...dialog} options={options} productId={productId} onClose={() => setDialog(null)} onSaved={(message) => {
                setDialog(null);
                onSaved(message);
            }} />}
        </>
    );
}

function ProductEntries({ tab, entries, pagination, pageLink, renderActions, currency, emptyMessage = tabTables[tab].emptyMessage }) {
    const { columns } = tabTables[tab];

    return (
        <>
            {entries.length === 0 ? <p className="p-6 text-sm text-slate-600">{emptyMessage}</p> : (
                <div className="overflow-x-auto">
                    <table className="w-full min-w-max text-left text-sm">
                        <thead className="bg-slate-50 text-xs font-semibold text-slate-600">
                            <tr>
                                {columns.map(([label]) => <th key={label} scope="col" className="px-4 py-3">{label}</th>)}
                                {renderActions && <th scope="col" className="px-4 py-3">Actions</th>}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 text-slate-700">
                            {entries.map((entry) => (
                                <tr key={entry.id}>
                                    {columns.map(([label, render, widthClass = "max-w-64"]) => <td key={label} className={`${widthClass} break-words px-4 py-3`}>{render(entry, currency)}</td>)}
                                    {renderActions && <td className="px-4 py-3">{renderActions(entry)}</td>}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
            {pagination && (pagination.page > 1 || pagination.has_more) && (
                <nav aria-label="Pagination" className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-4 py-3 text-sm text-slate-700">
                    <span>Page {pagination.page}</span>
                    <div className="flex gap-2">
                        {pagination.page > 1 && <Link to={pageLink(pagination.page - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50">Précédent</Link>}
                        {pagination.has_more && <Link to={pageLink(pagination.page + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50">Suivant</Link>}
                    </div>
                </nav>
            )}
        </>
    );
}

const managedPanels = {
    units: ProductUnitsPanel,
    images: ProductImagesPanel,
    barcodes: ProductBarcodesPanel,
    packagings: ProductPackagingsPanel,
};

export function ProductManagerPage() {
    const [searchParams] = useSearchParams();
    const productId = searchParams.get("product");
    const requestedTab = searchParams.get("tab");
    const tab = tabs.some((item) => item.id === requestedTab) ? requestedTab : "prices";
    const archived = tab === "barcodes" && searchParams.get("archived") === "1";
    const ManagedPanel = managedPanels[tab];
    const requestedPage = Number(searchParams.get("page"));
    const page = Number.isSafeInteger(requestedPage) && requestedPage > 0 ? requestedPage : 1;
    const [response, setResponse] = useState(null);
    const [notification, setNotification] = useState(null);
    const [revision, setRevision] = useState(0);
    const requestKey = `${productId}:${tab}:${page}:${archived}:${revision}`;
    const details = response?.productId === productId ? response.data : null;
    const loaded = response?.requestKey === requestKey;
    const error = productId ? (loaded ? response.error : "") : "Aucun produit sélectionné.";
    const productCategory = details?.product.category;

    useEffect(() => {
        if (!productId) return;

        const controller = new AbortController();
        axios.get("/api/admin/categories/products/manage", {
            params: { product_encrypted_id: productId, tab, page, archived: archived ? 1 : undefined },
            signal: controller.signal,
        }).then(({ data }) => {
            if (!controller.signal.aborted) setResponse({ data, requestKey, productId });
        }).catch((requestError) => {
            if (controller.signal.aborted) return;

            setResponse((previous) => ({
                data: previous?.productId === productId ? previous.data : null,
                error: requestErrorMessage(requestError, "Impossible de charger la fiche produit."),
                requestKey,
                productId,
            }));
        });

        return () => controller.abort();
    }, [productId, tab, page, archived, requestKey]);

    function tabLink(nextTab, nextPage = 1, showArchived = archived) {
        const params = new URLSearchParams(searchParams);
        params.set("tab", nextTab);
        if (nextPage > 1) params.set("page", String(nextPage));
        else params.delete("page");
        if (nextTab === "barcodes" && showArchived) params.set("archived", "1");
        else params.delete("archived");

        return { search: `?${params}` };
    }

    function refreshDetails() {
        setRevision((current) => current + 1);
    }

    function refreshAfterSave(message) {
        setNotification({ productId, tab, message });
        refreshDetails();
    }

    return (
        <section className="space-y-5">
            <nav aria-label="Fil d’Ariane">
                <ol className="flex flex-wrap items-center gap-2 text-sm">
                    <li><Link to="/admin/categories" className="font-medium text-emerald-800 hover:text-emerald-950">Catégories</Link></li>
                    {productCategory && (
                        <li className="inline-flex min-w-0 items-center gap-2">
                            <span aria-hidden="true" className="text-slate-400">›</span>
                            <Link to={{ pathname: "/admin/categories/details", search: `?${new URLSearchParams({ category: productCategory.encrypted_id })}` }} className="break-words font-medium text-emerald-800 hover:text-emerald-950">
                                {productCategory.name}
                            </Link>
                        </li>
                    )}
                    <li aria-current="page" className="inline-flex min-w-0 items-center gap-2 font-medium text-slate-700">
                        <span aria-hidden="true" className="text-slate-400">›</span>
                        <span className="break-words">{details?.product.name ?? "Fiche produit"}</span>
                    </li>
                </ol>
            </nav>
            {details && <ProductSummary key={productId} product={details.product} />}
            {!details && !error && <p role="status" className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">Chargement du produit…</p>}
            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}
            {details && (
                <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <nav aria-label="Gestion du produit" className="flex gap-1 overflow-x-auto border-b border-slate-200 px-2 sm:px-4">
                        {tabs.map((item) => (
                            <Link key={item.id} to={tabLink(item.id)} aria-current={tab === item.id ? "page" : undefined} className={`shrink-0 border-b-2 px-3 py-3 text-sm font-semibold ${tab === item.id ? "border-emerald-800 text-emerald-900" : "border-transparent text-slate-600 hover:text-emerald-900"}`}>
                                {item.label}
                            </Link>
                        ))}
                    </nav>
                    {notification?.tab === tab && notification.productId === productId && <p role="status" className="mx-4 mt-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800 sm:mx-6">{notification.message}</p>}
                    {!ManagedPanel && !loaded && <p role="status" className="p-6 text-sm text-slate-600">Chargement…</p>}
                    {ManagedPanel ? (
                        <ManagedPanel
                            key={`${productId}:${page}:${archived}`}
                            details={loaded && !error ? details : null}
                            productId={productId}
                            loading={!loaded}
                            onRefresh={refreshDetails}
                            onSaved={refreshAfterSave}
                            pageLink={(nextPage) => tabLink(tab, nextPage)}
                            archived={archived}
                            archiveLink={tabLink(tab, 1, !archived)}
                        />
                    ) : loaded && !error && (tab === "prices" ? (
                        <ProductPricesForm product={details.product} productId={productId} currency={details.currency} onSaved={refreshAfterSave} />
                    ) : (
                        <ProductEntries tab={tab} entries={details.entries} pagination={details.pagination} pageLink={(nextPage) => tabLink(tab, nextPage)} />
                    ))}
                </div>
            )}
        </section>
    );
}
