import React, { useEffect, useState } from "react";
import axios from "axios";
import { Link } from "react-router-dom";
import { ProductDateFilterDialog } from "./ProductDateFilterDialog";
import { ProductPreviewImage } from "./ProductPreviewImage";
import { StockCategorySelect } from "./StockCategorySelect";
import { requestErrorMessage } from "./requestErrorMessage";

const numberFormatter = new Intl.NumberFormat("fr-FR");
const stockFormatter = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 6 });
const creationDateFormatter = new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeZone: "UTC" });
const pageSizes = [10, 20, 50, 100];
const productColumns = ["Image", "Code", "Produit", "Catégorie"];
const stockProductColumns = ["Image", "Produit", "Catégorie"];
const stockColumns = ["Unité de base", "Stock", "Dépôt"];
const detailColumns = ["Statut", "Date de création", "Actions"];
const summaryCards = [
    ["total", "Total produits", "text-slate-950"],
    ["active", "Produits actifs", "text-emerald-800"],
    ["inactive", "Produits inactifs", "text-rose-800"],
    ["categories", "Catégories", "text-blue-800"],
];
const selectClass = "rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700";
const pageButtonClass = "rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:opacity-40";

export function ProductsPage({ title = "Produits", managementTab, instructions, showWarehouseStock = false }) {
    const [query, setQuery] = useState({ page: 1, perPage: 10, search: "", status: "", dateFrom: "", dateTo: "", warehouseCode: "", categoryCode: "" });
    const [response, setResponse] = useState(null);
    const [dateFiltersOpen, setDateFiltersOpen] = useState(false);
    const loaded = response?.query === query;
    const error = loaded ? response.error : "";
    const { data: products = [], meta, summary, abilities, filter_options: filterOptions } = response?.data ?? {};
    const filterCount = [query.dateFrom || query.dateTo, query.warehouseCode, query.categoryCode].filter(Boolean).length;
    const columns = showWarehouseStock
        ? [...stockProductColumns, ...stockColumns, ...detailColumns]
        : [...productColumns, ...detailColumns];
    const rowLabel = showWarehouseStock ? "ligne" : "produit";

    useEffect(() => {
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            axios.get(showWarehouseStock ? "/api/admin/categories/products/stocks" : "/api/admin/categories/products", {
                params: {
                    search: query.search.trim() || undefined,
                    status: query.status || undefined,
                    date_from: query.dateFrom || undefined,
                    date_to: query.dateTo || undefined,
                    warehouse_code: query.warehouseCode || undefined,
                    category_code: query.categoryCode || undefined,
                    per_page: query.perPage,
                    page: query.page,
                },
                signal: controller.signal,
            }).then(({ data }) => {
                if (!controller.signal.aborted) setResponse({ query, data });
            }).catch((requestError) => {
                if (!controller.signal.aborted) setResponse((previous) => ({
                    query,
                    data: previous?.data,
                    error: requestErrorMessage(requestError, showWarehouseStock ? "Impossible de charger les stocks par dépôt." : "Impossible de charger le catalogue des produits."),
                }));
            });
        }, 250);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [query, showWarehouseStock]);

    function updateFilters(changes) {
        setQuery((current) => ({ ...current, ...changes, page: 1 }));
    }

    function changePage(page) {
        setQuery((current) => ({ ...current, page }));
    }

    function applyFilters({ date_from: dateFrom = "", date_to: dateTo = "", warehouse_code: warehouseCode = "", category_code: categoryCode = "" }) {
        updateFilters({ dateFrom, dateTo, warehouseCode, categoryCode });
        setDateFiltersOpen(false);
    }

    return (
        <section className="space-y-6">
            <div>
                <h1 className="text-2xl font-semibold tracking-tight text-slate-950">{title}</h1>
                {instructions && <p className="mt-2 text-sm text-slate-600">{instructions}</p>}
            </div>

            <dl className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                {summaryCards.map(([key, label, valueClass]) => (
                    <div key={key} className="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                        <dt className="text-sm font-medium text-slate-500">{label}</dt>
                        <dd className={`mt-2 text-3xl font-semibold tracking-tight tabular-nums ${valueClass}`}>{summary ? numberFormatter.format(summary[key]) : "—"}</dd>
                    </div>
                ))}
            </dl>

            <div className="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4">
                <input
                    type="search"
                    maxLength={255}
                    aria-label="Rechercher dans les produits"
                    placeholder="Rechercher par code, produit ou catégorie…"
                    value={query.search}
                    onChange={(event) => updateFilters({ search: event.target.value })}
                    className="min-w-0 flex-1 basis-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 sm:basis-64"
                />
                <select aria-label="Filtrer par statut" value={query.status} onChange={(event) => updateFilters({ status: event.target.value })} className={selectClass}>
                    <option value="">Tous les statuts</option>
                    <option value="active">Actifs</option>
                    <option value="inactive">Inactifs</option>
                </select>
                <select aria-label="Nombre de produits par page" value={query.perPage} onChange={(event) => updateFilters({ perPage: Number(event.target.value) })} className={selectClass}>
                    {pageSizes.map((size) => <option key={size} value={size}>{size} lignes</option>)}
                </select>
                <button type="button" aria-haspopup="dialog" onClick={() => setDateFiltersOpen(true)} className={`rounded-lg border px-4 py-2 text-sm font-semibold ${filterCount ? "border-emerald-300 bg-emerald-50 text-emerald-900 hover:bg-emerald-100" : "border-slate-300 text-slate-700 hover:bg-slate-50"}`}>
                    {showWarehouseStock ? "Filtres" : "Filtre"}{filterCount > 0 && ` (${filterCount})`}
                </button>
            </div>

            {error && <div className="flex flex-wrap items-center gap-3 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                <p role="alert">{error}</p>
                <button type="button" onClick={() => setQuery((current) => ({ ...current }))} className="rounded-md px-2 py-1 font-semibold hover:bg-red-100">Réessayer</button>
            </div>}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table aria-label={showWarehouseStock ? "Stock par dépôt" : "Liste des produits"} className={`w-full text-left text-sm ${showWarehouseStock ? "min-w-[960px]" : "min-w-[640px]"}`}>
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>{columns.map((column) => <th key={column} scope="col" className="px-4 py-3 sm:px-5">{column}</th>)}</tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 text-slate-700">
                            {!loaded || error || products.length === 0 ? (
                                <tr><td colSpan={columns.length} className="px-5 py-10 text-center text-slate-500">
                                    {loaded ? (error ? "Liste indisponible." : "Aucun produit trouvé.") : <span role="status">Chargement des produits…</span>}
                                </td></tr>
                            ) : products.map((product) => (
                                <tr key={JSON.stringify([product.code, product.warehouse?.code])} className="hover:bg-slate-50">
                                    <td className="px-4 py-3 sm:px-5"><ProductPreviewImage image={product.image} name={product.name} /></td>
                                    {!showWarehouseStock && <td className="max-w-48 break-words px-4 py-3 font-mono text-xs sm:px-5">{product.code}</td>}
                                    <td className="max-w-72 break-words px-4 py-3 sm:px-5">
                                        <div className="font-semibold text-slate-950">{product.name}</div>
                                        {showWarehouseStock && <div className="mt-1 font-mono text-xs text-slate-500">{product.code}</div>}
                                    </td>
                                    <td className="max-w-56 break-words px-4 py-3 sm:px-5">
                                        {product.category ? (
                                            <Link to={{ pathname: "/admin/categories/details", search: `?${new URLSearchParams({ category: product.category.encrypted_id })}` }} className="font-medium text-emerald-800 hover:underline">
                                                {product.category.parent_name && `${product.category.parent_name} > `}{product.category.name}
                                            </Link>
                                        ) : "—"}
                                    </td>
                                    {showWarehouseStock && (
                                        <>
                                            <td className="px-4 py-3 sm:px-5">
                                                {product.base_unit?.name ?? "—"}{product.base_unit?.symbol && ` (${product.base_unit.symbol})`}
                                            </td>
                                            <td className="px-4 py-3 font-medium whitespace-nowrap tabular-nums sm:px-5">
                                                {product.stock_quantity == null ? "—" : stockFormatter.format(product.stock_quantity)}
                                            </td>
                                            <td className="max-w-56 break-words px-4 py-3 sm:px-5">
                                                {product.warehouse ? (
                                                    <>
                                                        <div className="font-semibold text-slate-950">{product.warehouse.name}</div>
                                                        <div className="mt-1 font-mono text-xs text-slate-500">{product.warehouse.code}</div>
                                                    </>
                                                ) : "—"}
                                            </td>
                                        </>
                                    )}
                                    <td className="px-4 py-3 sm:px-5">
                                        <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${product.is_active ? "bg-emerald-50 text-emerald-800" : "bg-red-50 text-red-800"}`}>{product.is_active ? "Actif" : "Inactif"}</span>
                                    </td>
                                    <td className="px-4 py-3 whitespace-nowrap sm:px-5">
                                        {product.created_at ? <time dateTime={product.created_at}>{creationDateFormatter.format(new Date(product.created_at))}</time> : "—"}
                                    </td>
                                    <td className="px-4 py-3 sm:px-5">
                                        {abilities?.update ? (
                                            <Link
                                                to={{ pathname: "/admin/products/manage", search: `?${new URLSearchParams({ product: product.encrypted_id, ...(managementTab && { tab: managementTab }) })}` }}
                                                aria-label={`Gérer ${product.name}`}
                                                className="inline-block rounded-md bg-emerald-800 px-3 py-1.5 font-semibold text-white hover:bg-emerald-900"
                                            >Gérer</Link>
                                        ) : "—"}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                {loaded && !error && meta && (
                    <nav aria-label={showWarehouseStock ? "Pagination du stock par dépôt" : "Pagination des produits"} className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600">
                        <span>{numberFormatter.format(meta.total)} {rowLabel}{meta.total > 1 ? "s" : ""} · Page {meta.current_page} sur {meta.last_page}</span>
                        <div className="flex gap-2">
                            <button type="button" disabled={meta.current_page <= 1} onClick={() => changePage(Math.min(meta.current_page - 1, meta.last_page))} className={pageButtonClass}>Précédent</button>
                            <button type="button" disabled={meta.current_page >= meta.last_page} onClick={() => changePage(meta.current_page + 1)} className={pageButtonClass}>Suivant</button>
                        </div>
                    </nav>
                )}
            </div>
            {dateFiltersOpen && <ProductDateFilterDialog
                title={showWarehouseStock ? "Filtrer le stock par dépôt" : "Filtrer les produits"}
                dateLabel="Date de création"
                filters={{ date_from: query.dateFrom, date_to: query.dateTo }}
                onApply={applyFilters}
                onClose={() => setDateFiltersOpen(false)}
            >
                {showWarehouseStock && (
                    <div className="grid grid-cols-1 gap-3">
                        <label className="grid min-w-0 gap-1.5 text-sm text-slate-700">
                            Dépôt
                            <select name="warehouse_code" defaultValue={query.warehouseCode} className={`w-full min-w-0 ${selectClass}`}>
                                <option value="">Tous les dépôts</option>
                                {filterOptions?.warehouses.map(({ code, name }) => <option key={code} value={code}>{name} ({code})</option>)}
                            </select>
                        </label>
                        <StockCategorySelect options={filterOptions?.categories ?? []} value={query.categoryCode} />
                    </div>
                )}
            </ProductDateFilterDialog>}
        </section>
    );
}
