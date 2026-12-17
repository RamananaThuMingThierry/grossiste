import React, { useEffect, useState } from "react";
import axios from "axios";
import { Link } from "react-router-dom";
import { requestErrorMessage } from "./requestErrorMessage";
import { StockMovementFilterDialog } from "./StockMovementFilterDialog";
import { StockQuantityVariation } from "./StockQuantityVariation";

const pageSizes = [10, 20, 50];
const columns = ["Date / Référence", "Produit", "Type", "Dépôt", "Quantité", "Utilisateur"];
const dateFormatter = new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeStyle: "short" });
const numberFormatter = new Intl.NumberFormat("fr-FR");
const pageButtonClass = "rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:opacity-40";

export function StockMovementsPage() {
    const [query, setQuery] = useState({ page: 1, perPage: 10, search: "", filters: {} });
    const [response, setResponse] = useState(null);
    const [isFilterOpen, setIsFilterOpen] = useState(false);
    const loaded = response?.query === query;
    const error = loaded ? response.error : "";
    const { data: movements = [], meta } = loaded && !error ? response.data ?? {} : {};
    const { warehouse_code, user_encrypted_id, type, date_from, date_to } = query.filters;
    const filterCount = [warehouse_code, user_encrypted_id, type, date_from || date_to].filter(Boolean).length;

    useEffect(() => {
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            axios.get("/api/admin/categories/products/movements", {
                params: { ...query.filters, page: query.page, per_page: query.perPage, search: query.search.trim() || undefined },
                signal: controller.signal,
            }).then(({ data }) => {
                if (!controller.signal.aborted) setResponse({ query, data });
            }).catch((requestError) => {
                if (!controller.signal.aborted) {
                    setResponse((previous) => ({
                        query,
                        data: previous?.data,
                        error: requestErrorMessage(requestError, "Impossible de charger les mouvements de stock."),
                    }));
                }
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

    function applyFilters(filters) {
        updateFilters({ filters: Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== "")) });
        setIsFilterOpen(false);
    }

    return (
        <section className="space-y-6">
            <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Mouvements</h1>

            <div className="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4">
                <input
                    type="search"
                    maxLength={255}
                    aria-label="Rechercher un mouvement de stock"
                    placeholder="Rechercher par référence, produit ou code…"
                    value={query.search}
                    onChange={(event) => updateFilters({ search: event.target.value })}
                    className="min-w-0 flex-1 basis-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 sm:basis-64"
                />
                <select aria-label="Nombre de mouvements par page" value={query.perPage} onChange={(event) => updateFilters({ perPage: Number(event.target.value) })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                    {pageSizes.map((size) => <option key={size} value={size}>{size} lignes</option>)}
                </select>
                <button type="button" aria-haspopup="dialog" onClick={() => setIsFilterOpen(true)} className={`rounded-lg border px-4 py-2 text-sm font-semibold ${filterCount ? "border-emerald-300 bg-emerald-50 text-emerald-900 hover:bg-emerald-100" : "border-slate-300 text-slate-700 hover:bg-slate-50"}`}>
                    Filtre{filterCount > 0 && ` (${filterCount})`}
                </button>
            </div>

            {error && (
                <div className="flex flex-wrap items-center gap-3 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                    <p role="alert">{error}</p>
                    <button type="button" onClick={() => setQuery((current) => ({ ...current }))} className="rounded-md px-2 py-1 font-semibold hover:bg-red-100">Réessayer</button>
                </div>
            )}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table aria-label="Mouvements de stock" className="w-full min-w-[760px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>{columns.map((column) => <th key={column} scope="col" className="px-4 py-3 sm:px-5">{column}</th>)}</tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 text-slate-700">
                            {movements.length === 0 ? (
                                <tr><td colSpan={columns.length} className="px-5 py-10 text-center text-slate-500">
                                    {loaded ? (error ? "Liste indisponible." : "Aucun mouvement trouvé.") : <span role="status">Chargement des mouvements…</span>}
                                </td></tr>
                            ) : movements.map((movement) => (
                                <tr key={movement.reference} className="hover:bg-slate-50">
                                    <td className="px-4 py-3 sm:px-5">
                                        <div className="whitespace-nowrap font-medium text-slate-950">
                                            {movement.occurred_at ? <time dateTime={movement.occurred_at}>{dateFormatter.format(new Date(movement.occurred_at))}</time> : "—"}
                                        </div>
                                        <div className="mt-1 font-mono text-xs text-slate-500">{movement.reference}</div>
                                    </td>
                                    <td className="max-w-64 wrap-break-word px-4 py-3 sm:px-5">
                                        {movement.product?.encrypted_id ? (
                                            <Link to={{ pathname: "/admin/products/manage", search: `?${new URLSearchParams({ product: movement.product.encrypted_id, tab: "stock" })}` }} className="font-semibold text-emerald-800 hover:underline">
                                                {movement.product.name}
                                            </Link>
                                        ) : <div className="font-semibold text-slate-950">{movement.product?.name ?? "—"}</div>}
                                        {movement.product && <div className="mt-1 font-mono text-xs text-slate-500">{movement.product.code}</div>}
                                    </td>
                                    <td className="px-4 py-3 sm:px-5">{movement.type_label}</td>
                                    <td className="max-w-56 wrap-break-word px-4 py-3 sm:px-5">
                                        <div className="font-semibold text-slate-950">{movement.warehouse?.name ?? "—"}</div>
                                        {movement.warehouse && <div className="mt-1 font-mono text-xs text-slate-500">{movement.warehouse.code}</div>}
                                    </td>
                                    <td className="px-4 py-3 sm:px-5"><StockQuantityVariation quantity={movement.quantity_delta} /></td>
                                    <td className="px-4 py-3 sm:px-5">{movement.created_by ?? "—"}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                {meta && (
                    <nav aria-label="Pagination des mouvements" className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600">
                        <span>{numberFormatter.format(meta.total)} mouvement{meta.total > 1 ? "s" : ""} · Page {meta.current_page} sur {meta.last_page}</span>
                        <div className="flex gap-2">
                            <button type="button" disabled={meta.current_page <= 1} onClick={() => setQuery((current) => ({ ...current, page: meta.current_page - 1 }))} className={pageButtonClass}>Précédent</button>
                            <button type="button" disabled={meta.current_page >= meta.last_page} onClick={() => setQuery((current) => ({ ...current, page: meta.current_page + 1 }))} className={pageButtonClass}>Suivant</button>
                        </div>
                    </nav>
                )}
            </div>
            {isFilterOpen && <StockMovementFilterDialog
                filters={query.filters}
                options={response?.data?.filter_options}
                onApply={applyFilters}
                onClose={() => setIsFilterOpen(false)}
            />}
        </section>
    );
}
