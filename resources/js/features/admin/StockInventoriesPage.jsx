import React, { useEffect, useState } from "react";
import axios from "axios";
import { FullStockInventoryDialog } from "./FullStockInventoryDialog";
import { ProductDateFilterDialog } from "./ProductDateFilterDialog";
import { formatStockDate, StockOperationStatus } from "./ProductStockInventoryDialog";
import { requestErrorMessage } from "./requestErrorMessage";
import { StockInventoryDetailsDialog } from "./StockInventoryDetailsDialog";

const columns = ["Inventaire", "Entrepôt", "Date", "Statut", "Actions"];
const pageSizes = [10, 20, 50];
const numberFormatter = new Intl.NumberFormat("fr-FR");
const fieldClass = "block w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-slate-900";
const pageButtonClass = "rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:opacity-40";

export function StockInventoriesPage() {
    const [query, setQuery] = useState({ page: 1, perPage: 10, search: "", filters: {} });
    const [response, setResponse] = useState(null);
    const [isFilterOpen, setIsFilterOpen] = useState(false);
    const [openedInventoryId, setOpenedInventoryId] = useState(null);
    const [isCreateOpen, setIsCreateOpen] = useState(false);
    const loaded = response?.query === query;
    const error = loaded ? response.error : "";
    const { data: inventories = [], meta } = loaded && !error ? response.data ?? {} : {};
    const filterOptions = response?.data?.filter_options;
    const { warehouse_code, status, date_from, date_to } = query.filters;
    const filterCount = [warehouse_code, status, date_from || date_to].filter(Boolean).length;

    useEffect(() => {
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            axios.get("/api/admin/categories/products/inventories", {
                params: { ...query.filters, page: query.page, per_page: query.perPage, search: query.search.trim() || undefined },
                signal: controller.signal,
            }).then(({ data }) => {
                if (controller.signal.aborted) return;

                if (query.page > data.meta.last_page) {
                    setQuery((current) => current === query ? { ...current, page: data.meta.last_page } : current);
                    return;
                }

                setResponse({ query, data });
            }).catch((requestError) => {
                if (!controller.signal.aborted) {
                    setResponse((previous) => ({
                        query,
                        data: previous?.data,
                        error: requestErrorMessage(requestError, "Impossible de charger les inventaires."),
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

    function refreshInventories() {
        setQuery((current) => ({ ...current }));
    }

    return (
        <section className="space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Inventaires</h1>
                {response?.data && <button type="button" aria-haspopup="dialog" onClick={() => setIsCreateOpen(true)} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">Nouvel inventaire</button>}
            </div>

            <div className="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4">
                <input
                    type="search"
                    maxLength={255}
                    aria-label="Rechercher un inventaire"
                    placeholder="Rechercher par référence, produit ou code…"
                    value={query.search}
                    onChange={(event) => updateFilters({ search: event.target.value })}
                    className="min-w-0 flex-1 basis-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 sm:basis-64"
                />
                <select aria-label="Nombre de lignes par page" value={query.perPage} onChange={(event) => updateFilters({ perPage: Number(event.target.value) })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                    {pageSizes.map((size) => <option key={size} value={size}>{size} lignes</option>)}
                </select>
                <button type="button" aria-haspopup="dialog" onClick={() => setIsFilterOpen(true)} className={`rounded-lg border px-4 py-2 text-sm font-semibold ${filterCount ? "border-emerald-300 bg-emerald-50 text-emerald-900 hover:bg-emerald-100" : "border-slate-300 text-slate-700 hover:bg-slate-50"}`}>
                    Filtre{filterCount > 0 && ` (${filterCount})`}
                </button>
            </div>

            {error && (
                <div className="flex flex-wrap items-center gap-3 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                    <p role="alert">{error}</p>
                    <button type="button" onClick={refreshInventories} className="rounded-md px-2 py-1 font-semibold hover:bg-red-100">Réessayer</button>
                </div>
            )}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table aria-label="Inventaires de stock" className="w-full min-w-[580px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>{columns.map((column) => <th key={column} scope="col" className="px-4 py-3">{column}</th>)}</tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 text-slate-700">
                            {inventories.length === 0 ? (
                                <tr><td colSpan={columns.length} className="px-5 py-10 text-center text-slate-500">
                                    {loaded ? (error ? "Liste indisponible." : "Aucun inventaire trouvé.") : <span role="status">Chargement des inventaires…</span>}
                                </td></tr>
                            ) : inventories.map((item) => (
                                <tr key={item.reference} className="hover:bg-slate-50">
                                    <td className="max-w-56 wrap-break-word px-4 py-3">
                                        <div className="font-semibold text-slate-950">{item.name || item.reference}</div>
                                        {item.name && <div className="mt-1 font-mono text-xs text-slate-500">{item.reference}</div>}
                                    </td>
                                    <td className="max-w-48 wrap-break-word px-4 py-3">
                                        <div className="font-semibold text-slate-950">{item.warehouse?.name ?? "—"}</div>
                                        {item.warehouse && <div className="mt-1 font-mono text-xs text-slate-500">{item.warehouse.code}</div>}
                                    </td>
                                    <td className="px-4 py-3 whitespace-nowrap"><time dateTime={item.inventory_date}>{formatStockDate(item.inventory_date)}</time></td>
                                    <td className="px-4 py-3"><StockOperationStatus status={item.status} label={item.status_label} /></td>
                                    <td className="px-4 py-3">
                                        <button type="button" aria-haspopup="dialog" aria-label={`Ouvrir l’inventaire ${item.reference}`} onClick={() => setOpenedInventoryId(item.inventory_encrypted_id)} className="rounded-md px-2 py-1 font-semibold text-emerald-800 hover:bg-emerald-50">Ouvrir</button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                {meta && (
                    <nav aria-label="Pagination des inventaires" className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600">
                        <span>{numberFormatter.format(meta.total)} inventaire{meta.total > 1 ? "s" : ""} · Page {meta.current_page} sur {meta.last_page}</span>
                        <div className="flex gap-2">
                            <button type="button" disabled={meta.current_page <= 1} onClick={() => setQuery((current) => ({ ...current, page: meta.current_page - 1 }))} className={pageButtonClass}>Précédent</button>
                            <button type="button" disabled={meta.current_page >= meta.last_page} onClick={() => setQuery((current) => ({ ...current, page: meta.current_page + 1 }))} className={pageButtonClass}>Suivant</button>
                        </div>
                    </nav>
                )}
            </div>

            {isFilterOpen && (
                <ProductDateFilterDialog title="Filtrer les inventaires" dateLabel="Date de l’inventaire" filters={query.filters} onApply={applyFilters} onClose={() => setIsFilterOpen(false)}>
                    <div className="grid grid-cols-1 gap-3">
                        <label className="grid min-w-0 gap-1.5 text-sm text-slate-700">
                            Entrepôt
                            <select name="warehouse_code" defaultValue={warehouse_code ?? ""} className={fieldClass}>
                                <option value="">Tous les entrepôts</option>
                                {filterOptions?.warehouses.map(({ code, name }) => <option key={code} value={code}>{name} ({code})</option>)}
                            </select>
                        </label>
                        <label className="grid min-w-0 gap-1.5 text-sm text-slate-700">
                            Statut
                            <select name="status" defaultValue={status ?? ""} className={fieldClass}>
                                <option value="">Tous les statuts</option>
                                {filterOptions?.statuses.map(({ value, label }) => <option key={value} value={value}>{label}</option>)}
                            </select>
                        </label>
                    </div>
                </ProductDateFilterDialog>
            )}

            {openedInventoryId && (
                <StockInventoryDetailsDialog
                    key={openedInventoryId}
                    inventoryId={openedInventoryId}
                    onClose={() => setOpenedInventoryId(null)}
                    onSaved={refreshInventories}
                />
            )}
            {isCreateOpen && (
                <FullStockInventoryDialog
                    warehouses={response?.data?.creation_warehouses ?? []}
                    onClose={() => setIsCreateOpen(false)}
                    onSaved={refreshInventories}
                />
            )}
        </section>
    );
}
