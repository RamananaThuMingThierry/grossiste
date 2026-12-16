import React, { useEffect, useMemo, useRef, useState } from "react";
import axios from "axios";
import { Link, useSearchParams } from "react-router-dom";
import { ProductBarcodeDialog } from "./ProductBarcodeDialog";
import { ProductBarcodeValue } from "./ProductBarcodeValue";
import { ProductImageDialog } from "./ProductImageDialog";
import { ProductPackagingDialog } from "./ProductPackagingDialog";
import { ProductPreviewImage } from "./ProductPreviewImage";
import { ProductPriceDialog } from "./ProductPriceDialog";
import { ProductPriceFilterDialog } from "./ProductPriceFilterDialog";
import { ProductStockAdjustmentDialog } from "./ProductStockAdjustmentDialog";
import { ProductStockDialog } from "./ProductStockDialog";
import { formatStockDate, ProductStockInventoryDialog, StockOperationStatus } from "./ProductStockInventoryDialog";
import { requestErrorMessage } from "./requestErrorMessage";

const tabs = [
    { id: "prices", label: "Prix" },
    { id: "units", label: "Unités" },
    { id: "images", label: "Images" },
    { id: "barcodes", label: "Codes-barres" },
    { id: "packagings", label: "Emballages" },
    { id: "stock", label: "Stock" },
    { id: "inventories", label: "Inventaires" },
    { id: "adjustments", label: "Ajustements" },
    { id: "price-history", label: "Historique des prix" },
];
const priceFilterKeys = ["warehouse_code", "status", "date_from", "date_to"];
const priceHistoryFilterKeys = ["date_from", "date_to", "unit_code", "user_encrypted_id"];
const priceHistoryQueryKeys = ["search", "per_page", ...priceHistoryFilterKeys];
const priceHistoryPageSizes = [10, 20, 50, 100];
const stockMovementPageSizes = [10, 20, 50];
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
    return value == null ? "—" : quantityFormatter.format(value);
}

function formatDate(value) {
    return value ? dateFormatter.format(new Date(value)) : "—";
}

function StockQuantityVariation({ quantity }) {
    const color = quantity < 0 ? "text-red-700" : quantity > 0 ? "text-emerald-700" : "text-slate-700";

    return <span className={`whitespace-nowrap font-semibold tabular-nums ${color}`}>{quantity > 0 && "+"}{formatQuantity(quantity)}</span>;
}

const tabTables = {
    prices: {
        emptyMessage: "Aucun tarif enregistré pour ce produit.",
        columns: [
            ["Unité", (entry) => entry.product_unit?.name ?? "—"],
            ["Entrepôt", (entry) => entry.warehouse?.name ?? "Non renseigné"],
            ["Prix d’achat", (entry) => formatMoney(entry.purchase_price, entry.currency)],
            ["Prix de vente de référence", (entry) => formatMoney(entry.reference_price, entry.currency)],
            ["Date d’effet", (entry) => formatDate(entry.effective_at)],
            ["Statut", (entry) => entry.is_active ? "Actif" : "Inactif"],
        ],
    },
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
            ["Disponible", (entry) => formatQuantity(entry.quantity)],
            ["Endommagée", (entry) => formatQuantity(entry.damaged_quantity)],
            ["Minimum", (entry) => formatQuantity(entry.minimum_quantity)],
            ["Maximum", (entry) => formatQuantity(entry.maximum_quantity)],
            ["Dernier inventaire", (entry) => formatDate(entry.last_counted_at)],
            ["Dernier mouvement", (entry) => formatDate(entry.last_movement_at)],
        ],
    },
    inventories: {
        emptyMessage: "Aucun inventaire enregistré pour ce produit.",
        columns: [
            ["Inventaire", (entry) => <>
                <span className="font-medium text-slate-950">{entry.name || entry.reference}</span>
                {entry.name && <p className="mt-1 text-xs text-slate-500">{entry.reference}</p>}
            </>],
            ["Entrepôt", (entry) => entry.warehouse?.name ?? "—"],
            ["Date", (entry) => formatStockDate(entry.inventory_date)],
            ["Attendu", (entry) => formatQuantity(entry.expected_quantity)],
            ["Compté", (entry) => formatQuantity(entry.counted_quantity)],
            ["Écart", (entry) => <StockQuantityVariation quantity={entry.variance} />],
            ["Statut", (entry) => <StockOperationStatus status={entry.status} label={entry.status_label} />],
        ],
    },
    adjustments: {
        emptyMessage: "Aucun ajustement enregistré pour ce produit.",
        columns: [
            ["Référence", (entry) => <span className="font-medium text-slate-950">{entry.reference}</span>],
            ["Entrepôt", (entry) => entry.warehouse?.name ?? "—"],
            ["Date", (entry) => formatStockDate(entry.adjustment_date)],
            ["Type", (entry) => entry.type_label],
            ["Avant", (entry) => formatQuantity(entry.quantity_before)],
            ["Après", (entry) => formatQuantity(entry.quantity_after)],
            ["Variation", (entry) => <StockQuantityVariation quantity={entry.variance} />],
            ["Statut", (entry) => <StockOperationStatus status={entry.status} label={entry.status_label} />],
        ],
    },
    "stock-movements": {
        emptyMessage: "Aucun mouvement enregistré pour ce stock.",
        resultLabel: "mouvement",
        columns: [
            ["Date", (entry) => formatDate(entry.occurred_at)],
            ["Référence", (entry) => entry.reference],
            ["Entrepôt", (entry) => entry.warehouse?.name ?? "—"],
            ["Type", (entry) => movementLabels[entry.type] ?? entry.type],
            ["Variation", (entry) => <StockQuantityVariation quantity={entry.quantity_delta} />],
            ["Avant", (entry) => formatQuantity(entry.quantity_before)],
            ["Après", (entry) => formatQuantity(entry.quantity_after)],
            ["Motif", (entry) => <>
                {entry.reason ?? "—"}
                {entry.notes && <p className="mt-1 text-xs text-slate-500">{entry.notes}</p>}
            </>],
        ],
    },
    "price-history": {
        emptyMessage: "Aucune modification de prix enregistrée.",
        resultLabel: "modification",
        columns: [
            ["Date", (entry) => formatDate(entry.effective_at)],
            ["Unité", (entry) => entry.product_unit?.name ?? "—"],
            ["Entrepôt", (entry) => entry.warehouse?.name ?? "Non renseigné"],
            ["Tarif", (entry) => entry.price_type],
            ["Ancien prix", (entry) => formatMoney(entry.old_price, entry.currency)],
            ["Nouveau prix", (entry) => formatMoney(entry.new_price, entry.currency)],
            ["Utilisateur", (entry) => entry.changed_by ?? "—"],
            ["Motif", (entry) => entry.reason ?? "—"],
        ],
    },
};

function ProductSummary({ product, currency }) {
    const [failedImage, setFailedImage] = useState(null);
    const priceCurrency = product.currency ?? currency;
    const baseBarcode = product.base_barcode;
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
            <dl className="mt-4 grid grid-cols-3 gap-4 border-t border-slate-100 pt-4 text-sm xl:grid-cols-5">
                <div className="min-w-0">
                    <dt className="text-xs font-medium text-slate-500">Stock disponible</dt>
                    <dd className="mt-1 break-words font-semibold tabular-nums text-slate-950">{formatQuantity(product.available_stock)}</dd>
                </div>
                <div className="min-w-0">
                    <dt className="text-xs font-medium text-slate-500">Prix d’achat</dt>
                    <dd className="mt-1 break-words font-semibold tabular-nums text-slate-950">{formatMoney(product.purchase_price, priceCurrency)}</dd>
                </div>
                <div className="min-w-0">
                    <dt className="text-xs font-medium text-slate-500">Prix de référence</dt>
                    <dd className="mt-1 break-words font-semibold tabular-nums text-slate-950">{formatMoney(product.reference_price, priceCurrency)}</dd>
                </div>
                <div className="col-span-3 min-w-0 xl:col-span-2">
                    <dt className="text-xs font-medium text-slate-500">Code-barres de l’unité de base</dt>
                    <dd className="mt-1 text-slate-950">
                        {baseBarcode ? <ProductBarcodeValue key={baseBarcode.barcode} barcode={baseBarcode.barcode} type={baseBarcode.type} /> : "—"}
                    </dd>
                </div>
            </dl>
        </article>
    );
}

function ProductPricesPanel({ details, productId, loading, onRefresh, onSaved, pageLink, priceFilters, filterWarehouses, onApplyPriceFilters }) {
    const [dialog, setDialog] = useState(null);
    const [filterOpen, setFilterOpen] = useState(false);
    const hasWarehouses = (details?.price_warehouse_options.length ?? 0) > 0;
    const filterCount = Object.keys(priceFilters).length;

    return (
        <>
            <div className="flex flex-wrap items-center justify-end gap-3 border-b border-slate-100 p-4 sm:px-6">
                {details && !hasWarehouses && <p className="text-sm text-slate-600">Un entrepôt actif est nécessaire pour ajouter un tarif.</p>}
                <button type="button" aria-haspopup="dialog" disabled={loading} onClick={() => setFilterOpen(true)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">
                    Filtrer{filterCount > 0 && ` (${filterCount})`}
                </button>
                <button type="button" disabled={loading} onClick={onRefresh} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">
                    Actualiser
                </button>
                <button type="button" disabled={!hasWarehouses} onClick={() => setDialog({ price: null })} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60">
                    Ajouter un tarif
                </button>
            </div>
            {loading && <p role="status" className="p-6 text-sm text-slate-600">Chargement des prix…</p>}
            {details && <ProductEntries tab="prices" entries={details.entries} pagination={details.pagination} pageLink={pageLink} emptyMessage={filterCount > 0 ? "Aucun tarif ne correspond aux filtres." : undefined} renderActions={(price) => (
                <button type="button" onClick={() => setDialog({ price })} className="rounded-md px-2 py-1 font-semibold text-emerald-800 hover:bg-emerald-50">Modifier</button>
            )} />}
            {filterOpen && <ProductPriceFilterDialog filters={priceFilters} warehouses={filterWarehouses} onClose={() => setFilterOpen(false)} onApply={(nextFilters) => {
                setFilterOpen(false);
                onApplyPriceFilters(nextFilters);
            }} />}
            {details && dialog && <ProductPriceDialog price={dialog.price} details={details} productId={productId} onClose={() => setDialog(null)} onSaved={(message) => {
                setDialog(null);
                onSaved(message);
            }} />}
        </>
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

function ProductStockMovementsDialog({ stock, productId, onClose }) {
    const dialogRef = useRef(null);
    const [request, setRequest] = useState({ page: 1, search: "", perPage: stockMovementPageSizes[0] });
    const [response, setResponse] = useState(null);
    const loaded = response?.request === request;

    useEffect(() => {
        const dialog = dialogRef.current;
        dialog.showModal();
        return () => dialog.close();
    }, []);

    useEffect(() => {
        const controller = new AbortController();
        const delay = window.setTimeout(() => {
            axios.get("/api/admin/categories/products/manage", {
                params: {
                    product_encrypted_id: productId,
                    stock_encrypted_id: stock.encrypted_id,
                    tab: "movements",
                    page: request.page,
                    per_page: request.perPage,
                    search: request.search.trim() || undefined,
                },
                signal: controller.signal,
            }).then(({ data }) => {
                if (!controller.signal.aborted) setResponse({ request, data });
            }).catch((error) => {
                if (!controller.signal.aborted) setResponse({
                    request,
                    error: requestErrorMessage(error, "Impossible de charger les mouvements du stock."),
                });
            });
        }, 250);

        return () => {
            window.clearTimeout(delay);
            controller.abort();
        };
    }, [productId, stock.encrypted_id, request]);

    return (
        <dialog
            ref={dialogRef}
            aria-labelledby="product-stock-movements-title"
            onCancel={(event) => {
                event.preventDefault();
                onClose();
            }}
            className="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-6xl overflow-y-auto rounded-2xl bg-white shadow-xl backdrop:bg-slate-950/50"
        >
            <header className="sticky top-0 z-10 flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 bg-white px-4 py-4 sm:px-6">
                <div className="min-w-0">
                    <h2 id="product-stock-movements-title" className="text-lg font-semibold text-slate-950">Mouvements du stock</h2>
                    {stock.warehouse && <p className="mt-1 break-words text-sm text-slate-600">{stock.warehouse.name} ({stock.warehouse.code})</p>}
                </div>
                <button type="button" onClick={onClose} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Fermer</button>
            </header>
            <div className="flex flex-wrap items-center gap-3 border-b border-slate-100 px-4 py-3 sm:px-6">
                <input
                    type="search"
                    aria-label="Rechercher un mouvement de stock"
                    placeholder="Rechercher par référence ou motif…"
                    maxLength={255}
                    value={request.search}
                    onChange={(event) => setRequest({ ...request, search: event.target.value, page: 1 })}
                    className="min-w-0 flex-1 basis-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 sm:basis-64"
                />
                <select
                    aria-label="Nombre de mouvements par page"
                    value={request.perPage}
                    onChange={(event) => setRequest({ ...request, perPage: Number(event.target.value), page: 1 })}
                    className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"
                >
                    {stockMovementPageSizes.map((size) => <option key={size} value={size}>{size} lignes</option>)}
                </select>
            </div>
            {!loaded && <p role="status" className="p-6 text-sm text-slate-600">Chargement des mouvements…</p>}
            {loaded && response.error && (
                <div className="flex flex-wrap items-center gap-3 p-6 text-sm">
                    <p role="alert" className="text-red-700">{response.error}</p>
                    <button type="button" onClick={() => setRequest({ ...request })} className="rounded-lg border border-slate-300 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50">Réessayer</button>
                </div>
            )}
            {loaded && response.data && <ProductEntries
                tab="stock-movements"
                entries={response.data.entries}
                pagination={response.data.pagination}
                onPageChange={(page) => setRequest({ ...request, page })}
                emptyMessage={request.search.trim() ? "Aucun mouvement ne correspond à votre recherche." : undefined}
            />}
        </dialog>
    );
}

function StockActionButton({ label, ariaLabel, className, onClick, children }) {
    return (
        <span className="group relative inline-flex shrink-0">
            <button
                type="button"
                aria-haspopup="dialog"
                aria-label={ariaLabel}
                onClick={onClick}
                className={`inline-flex size-9 items-center justify-center rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 ${className}`}
            >
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className="size-5">
                    {children}
                </svg>
            </button>
            <span aria-hidden="true" className="pointer-events-none invisible absolute right-0 bottom-full z-10 mb-1 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-xs font-medium text-white group-hover:visible group-focus-within:visible">
                {label}
            </span>
        </span>
    );
}

function ProductStocksPanel({ details, productId, loading, onRefresh, onSaved, pageLink }) {
    const [dialog, setDialog] = useState(null);
    const trackStock = details?.product.track_stock;
    const warehouses = details?.stock_warehouse_options ?? [];

    return (
        <>
            <div className="flex flex-wrap items-center justify-end gap-3 border-b border-slate-100 p-4 sm:px-6">
                {details && !trackStock && <p className="mr-auto text-sm text-slate-600">Le suivi du stock est désactivé pour ce produit.</p>}
                {trackStock && !warehouses.length && <p className="mr-auto text-sm text-slate-600">Aucun entrepôt disponible pour initialiser un stock.</p>}
                <button type="button" disabled={loading} onClick={onRefresh} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">
                    Actualiser
                </button>
                {trackStock && warehouses.length > 0 && (
                    <button type="button" onClick={() => setDialog({ type: "edit", stock: null })} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">
                        Initialiser un stock
                    </button>
                )}
            </div>
            {loading && <p role="status" className="p-6 text-sm text-slate-600">Chargement du stock…</p>}
            {details && <ProductEntries
                tab="stock"
                entries={details.entries}
                pagination={details.pagination}
                pageLink={pageLink}
                renderActions={(stock) => (
                    <div className="flex flex-wrap items-center gap-2">
                        <StockActionButton
                            label="Mouvements"
                            ariaLabel={stock.warehouse ? `Mouvements du stock de ${stock.warehouse.name}` : "Mouvements du stock"}
                            onClick={() => setDialog({ type: "movements", stock })}
                            className="bg-blue-700 text-white hover:bg-blue-800"
                        >
                            <path d="M3 12a9 9 0 1 1 2.64 6.36M3 7v5h5m4-5v5l3 2" />
                        </StockActionButton>
                        {trackStock && (stock.warehouse_available ? (
                            <StockActionButton
                                label="Modifier"
                                ariaLabel={`Modifier le stock de ${stock.warehouse.name}`}
                                onClick={() => setDialog({ type: "edit", stock })}
                                className="text-emerald-800 hover:bg-emerald-50"
                            >
                                <path d="m16 4 4 4M4 20l4.25-1 11-11a2.8 2.8 0 0 0-4-4l-11 11L4 20Z" />
                            </StockActionButton>
                        ) : <span className="text-xs text-slate-500">Entrepôt indisponible</span>)}
                    </div>
                )}
            />}
            {dialog?.type === "movements" && <ProductStockMovementsDialog stock={dialog.stock} productId={productId} onClose={() => setDialog(null)} />}
            {details && dialog?.type === "edit" && <ProductStockDialog
                stock={dialog.stock}
                warehouses={warehouses}
                productId={productId}
                baseUnit={details.product.base_unit}
                onClose={() => setDialog(null)}
                onSaved={(message) => {
                    setDialog(null);
                    onSaved(message);
                }}
                onRefresh={() => {
                    setDialog(null);
                    onRefresh();
                }}
            />}
        </>
    );
}

function ProductInventoriesPanel({ details, productId, loading, onRefresh, onSaved, pageLink }) {
    const [dialog, setDialog] = useState(null);
    const trackStock = details?.product.track_stock;
    const warehouses = details?.inventory_warehouse_options ?? [];

    function openInventory(initialInventory = null) {
        setDialog({ initialInventory, warehouses, trackingEnabled: trackStock, product: details.product });
    }

    return (
        <>
            <div className="flex flex-wrap items-center justify-end gap-3 border-b border-slate-100 p-4 sm:px-6">
                {details && !trackStock && <p className="mr-auto text-sm text-slate-600">Le suivi du stock est désactivé pour ce produit.</p>}
                {trackStock && !warehouses.length && <p className="mr-auto text-sm text-slate-600">Aucun entrepôt actif disponible pour un inventaire.</p>}
                <button type="button" disabled={loading} onClick={onRefresh} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">Actualiser</button>
                {trackStock && warehouses.length > 0 && (
                    <button type="button" aria-haspopup="dialog" onClick={() => openInventory()} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">Nouvel inventaire</button>
                )}
            </div>
            {loading && <p role="status" className="p-6 text-sm text-slate-600">Chargement des inventaires…</p>}
            {details && <ProductEntries
                tab="inventories"
                entries={details.entries}
                pagination={details.pagination}
                pageLink={pageLink}
                renderActions={(inventory) => (
                    <button type="button" aria-haspopup="dialog" aria-label={`Ouvrir l’inventaire ${inventory.reference}`} onClick={() => openInventory(inventory)} className="rounded-md px-2 py-1 font-semibold text-emerald-800 hover:bg-emerald-50">Ouvrir</button>
                )}
            />}
            {dialog && <ProductStockInventoryDialog {...dialog} productId={productId} onClose={() => setDialog(null)} onSaved={onSaved} />}
        </>
    );
}

function ProductAdjustmentsPanel({ details, productId, loading, onRefresh, onSaved, pageLink }) {
    const [dialog, setDialog] = useState(null);
    const trackStock = details?.product.track_stock;
    const warehouses = details?.adjustment_warehouse_options ?? [];

    function openAdjustment(initialAdjustment = null) {
        setDialog({ initialAdjustment, warehouses, types: details.adjustment_type_options, product: details.product });
    }

    return (
        <>
            <div className="flex flex-wrap items-center justify-end gap-3 border-b border-slate-100 p-4 sm:px-6">
                {details && !trackStock && <p className="mr-auto text-sm text-slate-600">Le suivi du stock est désactivé pour ce produit.</p>}
                {trackStock && !warehouses.length && <p className="mr-auto text-sm text-slate-600">Aucun entrepôt actif disponible pour un ajustement.</p>}
                <button type="button" disabled={loading} onClick={onRefresh} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">Actualiser</button>
                {trackStock && warehouses.length > 0 && (
                    <button type="button" aria-haspopup="dialog" onClick={() => openAdjustment()} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">Nouvel ajustement</button>
                )}
            </div>
            {loading && <p role="status" className="p-6 text-sm text-slate-600">Chargement des ajustements…</p>}
            {details && <ProductEntries
                tab="adjustments"
                entries={details.entries}
                pagination={details.pagination}
                pageLink={pageLink}
                renderActions={(adjustment) => (
                    <button type="button" aria-haspopup="dialog" aria-label={`Ouvrir l’ajustement ${adjustment.reference}`} onClick={() => openAdjustment(adjustment)} className="rounded-md px-2 py-1 font-semibold text-emerald-800 hover:bg-emerald-50">Ouvrir</button>
                )}
            />}
            {dialog && <ProductStockAdjustmentDialog {...dialog} productId={productId} onClose={() => setDialog(null)} onSaved={onSaved} />}
        </>
    );
}

function ProductPriceHistoryPanel({ details, loading, pageLink, query, onChangeQuery }) {
    const [filterOpen, setFilterOpen] = useState(false);
    const filterCount = [query.date_from || query.date_to, query.unit_code, query.user_encrypted_id].filter(Boolean).length;
    const selectedPageSize = Number(query.per_page ?? 10);

    return (
        <>
            <div className="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4 sm:px-6">
                <input
                    type="search"
                    aria-label="Rechercher dans l’historique des prix"
                    placeholder="Rechercher par motif, unité, entrepôt ou utilisateur…"
                    value={query.search ?? ""}
                    maxLength={255}
                    onChange={(event) => onChangeQuery({ search: event.target.value }, { replace: true })}
                    className="min-w-0 flex-1 basis-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 sm:basis-64"
                />
                <select
                    aria-label="Nombre de lignes par page"
                    value={priceHistoryPageSizes.includes(selectedPageSize) ? selectedPageSize : 10}
                    onChange={(event) => onChangeQuery({ per_page: event.target.value })}
                    className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"
                >
                    {priceHistoryPageSizes.map((size) => <option key={size} value={size}>{size} lignes</option>)}
                </select>
                <button type="button" aria-haspopup="dialog" disabled={!details} onClick={() => setFilterOpen(true)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">
                    Filtre{filterCount > 0 && ` (${filterCount})`}
                </button>
            </div>
            {loading && <p role="status" className="p-6 text-sm text-slate-600">Chargement de l’historique des prix…</p>}
            {details && <ProductEntries
                tab="price-history"
                entries={details.entries}
                pagination={details.pagination}
                pageLink={pageLink}
                emptyMessage={query.search?.trim() || filterCount ? "Aucune modification de prix ne correspond à vos critères." : undefined}
            />}
            {filterOpen && details && <ProductPriceFilterDialog
                filters={query}
                historyOptions={{ units: details.history_unit_options, users: details.history_user_options }}
                onClose={() => setFilterOpen(false)}
                onApply={(nextFilters) => {
                    setFilterOpen(false);
                    onChangeQuery(Object.fromEntries(priceHistoryFilterKeys.map((key) => [key, nextFilters[key]])));
                }}
            />}
        </>
    );
}

function ProductEntries({ tab, entries, pagination, pageLink, onPageChange, renderActions, currency, emptyMessage = tabTables[tab].emptyMessage }) {
    const { columns, resultLabel } = tabTables[tab];

    function renderPageControl(label, page) {
        const className = "rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50";
        return onPageChange
            ? <button type="button" onClick={() => onPageChange(page)} className={className}>{label}</button>
            : <Link to={pageLink(page)} className={className}>{label}</Link>;
    }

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
            {pagination && (pagination.last_page || pagination.page > 1 || pagination.has_more) && (
                <nav aria-label="Pagination" className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-4 py-3 text-sm text-slate-700">
                    <span>
                        {resultLabel && pagination.total != null && `${pagination.total} ${resultLabel}${pagination.total > 1 ? "s" : ""} · `}
                        Page {pagination.page}{pagination.last_page && ` sur ${pagination.last_page}`}
                    </span>
                    <div className="flex gap-2">
                        {pagination.page > 1 && renderPageControl("Précédent", Math.min(pagination.page - 1, pagination.last_page ?? pagination.page))}
                        {pagination.has_more && renderPageControl("Suivant", pagination.page + 1)}
                    </div>
                </nav>
            )}
        </>
    );
}

const managedPanels = {
    prices: ProductPricesPanel,
    units: ProductUnitsPanel,
    images: ProductImagesPanel,
    barcodes: ProductBarcodesPanel,
    packagings: ProductPackagingsPanel,
    stock: ProductStocksPanel,
    inventories: ProductInventoriesPanel,
    adjustments: ProductAdjustmentsPanel,
};

export function ProductManagerPage() {
    const [searchParams, setSearchParams] = useSearchParams();
    const productId = searchParams.get("product");
    const requestedTab = searchParams.get("tab");
    const activeTab = requestedTab === "movements" ? "inventories" : requestedTab;
    const tab = tabs.some((item) => item.id === activeTab) ? activeTab : "prices";
    const isPriceHistory = tab === "price-history";
    const archived = tab === "barcodes" && searchParams.get("archived") === "1";
    const ManagedPanel = managedPanels[tab];
    const requestedPage = Number(searchParams.get("page"));
    const page = Number.isSafeInteger(requestedPage) && requestedPage > 0 ? requestedPage : 1;
    const [response, setResponse] = useState(null);
    const [notification, setNotification] = useState(null);
    const [revision, setRevision] = useState(0);
    const entryFilters = useMemo(() => {
        const keys = isPriceHistory ? priceHistoryQueryKeys : tab === "prices" ? priceFilterKeys : [];
        return Object.fromEntries(keys.map((key) => [key, searchParams.get(isPriceHistory ? `history_${key}` : key)]).filter(([, value]) => value));
    }, [searchParams, tab, isPriceHistory]);
    const requestKey = `${productId}:${tab}:${page}:${archived}:${revision}:${new URLSearchParams(entryFilters)}`;
    const details = response?.productId === productId ? response.data : null;
    const loaded = response?.requestKey === requestKey;
    const error = productId ? (loaded ? response.error : "") : "Aucun produit sélectionné.";
    const productCategory = details?.product.category;

    useEffect(() => {
        if (!productId) return;

        const controller = new AbortController();
        function loadDetails() {
            axios.get("/api/admin/categories/products/manage", {
                params: { product_encrypted_id: productId, tab, page, archived: archived ? 1 : undefined, ...entryFilters },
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
        }

        const delay = isPriceHistory ? window.setTimeout(loadDetails, 250) : undefined;
        if (delay === undefined) loadDetails();

        return () => {
            window.clearTimeout(delay);
            controller.abort();
        };
    }, [productId, tab, page, archived, entryFilters, requestKey, isPriceHistory]);

    function applyPriceFilters(nextFilters) {
        const params = new URLSearchParams(searchParams);
        for (const key of priceFilterKeys) {
            if (nextFilters[key]) params.set(key, nextFilters[key]);
            else params.delete(key);
        }
        params.delete("page");
        setSearchParams(params);
    }

    function updatePriceHistoryQuery(changes, options) {
        const params = new URLSearchParams(searchParams);
        for (const [key, value] of Object.entries(changes)) {
            if (value) params.set(`history_${key}`, value);
            else params.delete(`history_${key}`);
        }
        params.delete("page");
        setSearchParams(params, options);
    }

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
            {details && <ProductSummary key={productId} product={details.product} currency={details.currency} />}
            {!details && !error && <p role="status" className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">Chargement du produit…</p>}
            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}
            {error && (!details || isPriceHistory) && Object.keys(entryFilters).length > 0 && (
                <button type="button" onClick={() => isPriceHistory ? updatePriceHistoryQuery(Object.fromEntries(priceHistoryQueryKeys.map((key) => [key, ""]))) : applyPriceFilters({})} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Réinitialiser les filtres</button>
            )}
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
                    {!ManagedPanel && !isPriceHistory && !loaded && <p role="status" className="p-6 text-sm text-slate-600">Chargement…</p>}
                    {isPriceHistory ? (
                        <ProductPriceHistoryPanel
                            key={productId}
                            details={loaded && !error ? details : null}
                            loading={!loaded}
                            pageLink={(nextPage) => tabLink(tab, nextPage)}
                            query={entryFilters}
                            onChangeQuery={updatePriceHistoryQuery}
                        />
                    ) : ManagedPanel ? (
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
                            priceFilters={entryFilters}
                            filterWarehouses={details.price_filter_warehouse_options ?? []}
                            onApplyPriceFilters={applyPriceFilters}
                        />
                    ) : loaded && !error && (
                        <ProductEntries tab={tab} entries={details.entries} pagination={details.pagination} pageLink={(nextPage) => tabLink(tab, nextPage)} />
                    )}
                </div>
            )}
        </section>
    );
}
