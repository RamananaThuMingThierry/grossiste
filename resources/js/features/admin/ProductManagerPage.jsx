import React, { useEffect, useState } from "react";
import axios from "axios";
import { Link, useSearchParams } from "react-router-dom";
import { ProductPriceFields } from "./ProductPriceFields";

const tabs = [
    { id: "prices", label: "Prix" },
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

function requestErrorMessage(error, fallback) {
    const validationErrors = error.response?.data?.errors;

    return validationErrors
        ? Object.values(validationErrors).flat().join(" ")
        : error.response?.data?.message || fallback;
}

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

const tabTables = {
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

function ProductEntries({ tab, entries, pagination, pageLink }) {
    const { columns, emptyMessage } = tabTables[tab];

    return (
        <>
            {entries.length === 0 ? <p className="p-6 text-sm text-slate-600">{emptyMessage}</p> : (
                <div className="overflow-x-auto">
                    <table className="w-full min-w-max text-left text-sm">
                        <thead className="bg-slate-50 text-xs font-semibold text-slate-600">
                            <tr>{columns.map(([label]) => <th key={label} scope="col" className="px-4 py-3">{label}</th>)}</tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 text-slate-700">
                            {entries.map((entry) => (
                                <tr key={entry.id}>
                                    {columns.map(([label, render]) => <td key={label} className="max-w-64 break-words px-4 py-3">{render(entry)}</td>)}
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

export function ProductManagerPage() {
    const [searchParams] = useSearchParams();
    const productId = searchParams.get("product");
    const requestedTab = searchParams.get("tab");
    const tab = tabs.some((item) => item.id === requestedTab) ? requestedTab : "prices";
    const requestedPage = Number(searchParams.get("page"));
    const page = Number.isSafeInteger(requestedPage) && requestedPage > 0 ? requestedPage : 1;
    const [response, setResponse] = useState(null);
    const [notification, setNotification] = useState(null);
    const [revision, setRevision] = useState(0);
    const requestKey = `${productId}:${tab}:${page}:${revision}`;
    const details = response?.productId === productId ? response.data : null;
    const loaded = response?.requestKey === requestKey;
    const error = productId ? (loaded ? response.error : "") : "Aucun produit sélectionné.";
    const productCategory = details?.product.category;

    useEffect(() => {
        if (!productId) return;

        const controller = new AbortController();
        axios.get("/api/admin/categories/products/manage", {
            params: { product_encrypted_id: productId, tab, page },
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
    }, [productId, tab, page, requestKey]);

    function tabLink(nextTab, nextPage = 1) {
        const params = new URLSearchParams(searchParams);
        params.set("tab", nextTab);
        if (nextPage > 1) params.set("page", String(nextPage));
        else params.delete("page");

        return { search: `?${params}` };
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
                    {tab === "prices" && notification?.productId === productId && <p role="status" className="mx-4 mt-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800 sm:mx-6">{notification.message}</p>}
                    {!loaded && <p role="status" className="p-6 text-sm text-slate-600">Chargement…</p>}
                    {loaded && !error && (tab === "prices" ? (
                        <ProductPricesForm product={details.product} productId={productId} currency={details.currency} onSaved={(message) => {
                            setNotification({ productId, message });
                            setRevision((current) => current + 1);
                        }} />
                    ) : (
                        <ProductEntries tab={tab} entries={details.entries} pagination={details.pagination} pageLink={(nextPage) => tabLink(tab, nextPage)} />
                    ))}
                </div>
            )}
        </section>
    );
}
