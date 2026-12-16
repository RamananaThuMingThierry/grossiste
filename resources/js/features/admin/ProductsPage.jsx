import React, { useEffect, useState } from "react";
import axios from "axios";
import { Link } from "react-router-dom";
import { ProductDateFilterDialog } from "./ProductDateFilterDialog";
import { ProductPreviewImage } from "./ProductPreviewImage";
import { requestErrorMessage } from "./requestErrorMessage";

const numberFormatter = new Intl.NumberFormat("fr-FR");
const creationDateFormatter = new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeZone: "UTC" });
const pageSizes = [10, 20, 50, 100];
const columns = ["Image", "Code", "Produit", "Catégorie", "Statut", "Date de création", "Actions"];
const summaryCards = [
    ["total", "Total produits", "text-slate-950"],
    ["active", "Produits actifs", "text-emerald-800"],
    ["inactive", "Produits inactifs", "text-rose-800"],
    ["categories", "Catégories", "text-blue-800"],
];
const selectClass = "rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700";
const pageButtonClass = "rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:opacity-40";

export function ProductsPage() {
    const [query, setQuery] = useState({ page: 1, perPage: 10, search: "", status: "", dateFrom: "", dateTo: "" });
    const [response, setResponse] = useState(null);
    const [dateFiltersOpen, setDateFiltersOpen] = useState(false);
    const loaded = response?.query === query;
    const error = loaded ? response.error : "";
    const { data: products = [], meta, summary, abilities } = response?.data ?? {};
    const hasDateFilter = Boolean(query.dateFrom || query.dateTo);

    useEffect(() => {
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            axios.get("/api/admin/categories/products", {
                params: {
                    search: query.search.trim() || undefined,
                    status: query.status || undefined,
                    date_from: query.dateFrom || undefined,
                    date_to: query.dateTo || undefined,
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
                    error: requestErrorMessage(requestError, "Impossible de charger le catalogue des produits."),
                }));
            });
        }, 250);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [query]);

    function updateFilters(changes) {
        setQuery((current) => ({ ...current, ...changes, page: 1 }));
    }

    function changePage(page) {
        setQuery((current) => ({ ...current, page }));
    }

    function applyDateFilters({ date_from: dateFrom = "", date_to: dateTo = "" }) {
        updateFilters({ dateFrom, dateTo });
        setDateFiltersOpen(false);
    }

    return (
        <section className="space-y-6">
            <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Produits</h1>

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
                <button type="button" aria-haspopup="dialog" onClick={() => setDateFiltersOpen(true)} className={`rounded-lg border px-4 py-2 text-sm font-semibold ${hasDateFilter ? "border-emerald-300 bg-emerald-50 text-emerald-900 hover:bg-emerald-100" : "border-slate-300 text-slate-700 hover:bg-slate-50"}`}>
                    Filtre{hasDateFilter && " (1)"}
                </button>
            </div>

            {error && <div className="flex flex-wrap items-center gap-3 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                <p role="alert">{error}</p>
                <button type="button" onClick={() => setQuery((current) => ({ ...current }))} className="rounded-md px-2 py-1 font-semibold hover:bg-red-100">Réessayer</button>
            </div>}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table aria-label="Liste des produits" className="w-full min-w-[640px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>{columns.map((column) => <th key={column} scope="col" className="px-4 py-3 sm:px-5">{column}</th>)}</tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 text-slate-700">
                            {!loaded || error || products.length === 0 ? (
                                <tr><td colSpan={columns.length} className="px-5 py-10 text-center text-slate-500">
                                    {loaded ? (error ? "Liste indisponible." : "Aucun produit trouvé.") : <span role="status">Chargement des produits…</span>}
                                </td></tr>
                            ) : products.map((product) => (
                                <tr key={product.code} className="hover:bg-slate-50">
                                    <td className="px-4 py-3 sm:px-5"><ProductPreviewImage image={product.image} name={product.name} /></td>
                                    <td className="max-w-48 break-words px-4 py-3 font-mono text-xs sm:px-5">{product.code}</td>
                                    <td className="max-w-72 break-words px-4 py-3 font-semibold text-slate-950 sm:px-5">{product.name}</td>
                                    <td className="max-w-56 break-words px-4 py-3 sm:px-5">
                                        {product.category ? (
                                            <Link to={{ pathname: "/admin/categories/details", search: `?${new URLSearchParams({ category: product.category.encrypted_id })}` }} className="font-medium text-emerald-800 hover:underline">
                                                {product.category.parent_name && `${product.category.parent_name} > `}{product.category.name}
                                            </Link>
                                        ) : "—"}
                                    </td>
                                    <td className="px-4 py-3 sm:px-5">
                                        <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${product.is_active ? "bg-emerald-50 text-emerald-800" : "bg-red-50 text-red-800"}`}>{product.is_active ? "Actif" : "Inactif"}</span>
                                    </td>
                                    <td className="px-4 py-3 whitespace-nowrap sm:px-5">
                                        {product.created_at ? <time dateTime={product.created_at}>{creationDateFormatter.format(new Date(product.created_at))}</time> : "—"}
                                    </td>
                                    <td className="px-4 py-3 sm:px-5">
                                        {abilities?.update ? (
                                            <Link
                                                to={{ pathname: "/admin/products/manage", search: `?${new URLSearchParams({ product: product.encrypted_id })}` }}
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
                    <nav aria-label="Pagination des produits" className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600">
                        <span>{numberFormatter.format(meta.total)} produit{meta.total > 1 ? "s" : ""} · Page {meta.current_page} sur {meta.last_page}</span>
                        <div className="flex gap-2">
                            <button type="button" disabled={meta.current_page <= 1} onClick={() => changePage(Math.min(meta.current_page - 1, meta.last_page))} className={pageButtonClass}>Précédent</button>
                            <button type="button" disabled={meta.current_page >= meta.last_page} onClick={() => changePage(meta.current_page + 1)} className={pageButtonClass}>Suivant</button>
                        </div>
                    </nav>
                )}
            </div>
            {dateFiltersOpen && <ProductDateFilterDialog
                title="Filtrer les produits"
                dateLabel="Date de création"
                filters={{ date_from: query.dateFrom, date_to: query.dateTo }}
                onApply={applyDateFilters}
                onClose={() => setDateFiltersOpen(false)}
            />}
        </section>
    );
}
