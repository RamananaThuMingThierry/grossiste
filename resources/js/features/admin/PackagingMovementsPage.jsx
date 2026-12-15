import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";

const numberFormatter = new Intl.NumberFormat("fr-FR");
const dateTimeFormatter = new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeStyle: "short" });

function requestErrorMessage(error) {
    const validationErrors = error.response?.data?.errors;

    return validationErrors
        ? Object.values(validationErrors).flat().join(" ")
        : error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

function movementTypeClass(type) {
    if (["OPENING_BALANCE", "INVENTORY_GAIN"].includes(type)) {
        return "bg-emerald-50 text-emerald-800";
    }

    if (["INVENTORY_LOSS", "DAMAGE", "LOSS"].includes(type)) {
        return "bg-rose-50 text-rose-800";
    }

    return "bg-blue-50 text-blue-800";
}

export function PackagingMovementsPage() {
    const [movements, setMovements] = useState([]);
    const [warehouses, setWarehouses] = useState([]);
    const [types, setTypes] = useState([]);
    const [conditions, setConditions] = useState([]);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [warehouseEncryptedId, setWarehouseEncryptedId] = useState("");
    const [type, setType] = useState("");
    const [condition, setCondition] = useState("");
    const [dateFrom, setDateFrom] = useState("");
    const [dateTo, setDateTo] = useState("");
    const [filterOpen, setFilterOpen] = useState(false);
    const [filterDraft, setFilterDraft] = useState({ type: "", condition: "", dateFrom: "", dateTo: "" });
    const [perPage, setPerPage] = useState(10);
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    const loadMovements = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/packaging-movements", {
                params: {
                    search: search || undefined,
                    warehouse_encrypted_id: warehouseEncryptedId || undefined,
                    type: type || undefined,
                    condition: condition || undefined,
                    date_from: dateFrom || undefined,
                    date_to: dateTo || undefined,
                    per_page: perPage,
                    page,
                },
            });

            setMovements(data.data);
            setWarehouses(data.warehouses);
            setTypes(data.types);
            setConditions(data.conditions);
            setMeta(data.meta);
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [condition, dateFrom, dateTo, page, perPage, search, type, warehouseEncryptedId]);

    useEffect(() => {
        loadMovements();
    }, [loadMovements]);

    function resetPage(setFilter) {
        setFilter();
        setPage(1);
    }

    function openFilterModal() {
        setFilterDraft({ type, condition, dateFrom, dateTo });
        setFilterOpen(true);
    }

    function applyFilters(event) {
        event.preventDefault();
        setType(filterDraft.type);
        setCondition(filterDraft.condition);
        setDateFrom(filterDraft.dateFrom);
        setDateTo(filterDraft.dateTo);
        setPage(1);
        setFilterOpen(false);
    }

    function clearFilters() {
        const emptyFilters = { type: "", condition: "", dateFrom: "", dateTo: "" };

        setFilterDraft(emptyFilters);
        setType("");
        setCondition("");
        setDateFrom("");
        setDateTo("");
        setPage(1);
        setFilterOpen(false);
    }

    return (
        <section className="space-y-6">
            <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Mouvements des emballages</h1>
                    <p className="mt-2 text-sm text-slate-600">Consultez l’historique des entrées, pertes, casses et corrections par dépôt.</p>
                </div>
                <div className="flex items-center gap-3">
                    <p className="text-sm text-slate-500">{numberFormatter.format(meta.total)} mouvement(s)</p>
                    <button type="button" onClick={openFilterModal} className="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-700 focus:ring-offset-2">
                        <svg viewBox="0 0 20 20" fill="currentColor" className="h-4 w-4" aria-hidden="true"><path d="M3 4.75A.75.75 0 0 1 3.75 4h12.5a.75.75 0 0 1 .58 1.22L12 11.2v4.05a.75.75 0 0 1-1.08.67l-2-1A.75.75 0 0 1 8.5 14.25v-3.06L3.17 5.22A.75.75 0 0 1 3 4.75Z" /></svg>
                        Filtres
                    </button>
                </div>
            </div>

            <div className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center">
                <input
                    value={search}
                    onChange={(event) => { setSearch(event.target.value); setPage(1); }}
                    placeholder="Référence, emballage, dépôt…"
                    aria-label="Rechercher un mouvement"
                    className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15"
                />
                <select aria-label="Filtrer par dépôt" value={warehouseEncryptedId} onChange={(event) => resetPage(() => setWarehouseEncryptedId(event.target.value))} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                    <option value="">Tous les dépôts</option>
                    {warehouses.map((warehouse) => <option key={warehouse.encrypted_id} value={warehouse.encrypted_id}>{warehouse.name}</option>)}
                </select>
                <select aria-label="Nombre de lignes" value={perPage} onChange={(event) => resetPage(() => setPerPage(Number(event.target.value)))} className="self-end rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                    {[10, 20, 50, 100].map((count) => <option key={count} value={count}>{count} lignes</option>)}
                </select>
            </div>

            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[1100px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-5 py-3">Date / référence</th>
                                <th className="px-5 py-3">Dépôt</th>
                                <th className="px-5 py-3">Emballage</th>
                                <th className="px-5 py-3">Mouvement</th>
                                <th className="px-5 py-3">État</th>
                                <th className="px-5 py-3 text-right">Quantité</th>
                                <th className="px-5 py-3">Document</th>
                                <th className="px-5 py-3">Saisi par</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? (
                                <tr><td colSpan="8" className="px-5 py-12 text-center text-slate-500">Chargement des mouvements…</td></tr>
                            ) : movements.length === 0 ? (
                                <tr><td colSpan="8" className="px-5 py-12 text-center text-slate-500">Aucun mouvement trouvé pour ces filtres.</td></tr>
                            ) : movements.map((movement) => (
                                <tr key={movement.reference}>
                                    <td className="px-5 py-4"><p className="font-medium text-slate-900">{movement.occurred_at ? dateTimeFormatter.format(new Date(movement.occurred_at)) : "Date inconnue"}</p><p className="mt-1 text-xs text-slate-500">{movement.reference}</p></td>
                                    <td className="px-5 py-4"><p className="font-medium text-slate-900">{movement.warehouse.name}</p><p className="mt-1 text-xs text-slate-500">{movement.warehouse.code ?? "—"}</p></td>
                                    <td className="px-5 py-4"><p className="font-medium text-slate-900">{movement.packaging.name}</p><p className="mt-1 text-xs text-slate-500">{movement.packaging.code ?? "—"}{movement.packaging.size ? ` · ${movement.packaging.size}` : ""}</p></td>
                                    <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${movementTypeClass(movement.type)}`}>{movement.type_label}</span>{movement.reason && <p className="mt-2 max-w-xs truncate text-xs text-slate-500" title={movement.reason}>{movement.reason}</p>}</td>
                                    <td className="px-5 py-4 text-slate-700">{movement.condition_label}</td>
                                    <td className="px-5 py-4 text-right font-semibold tabular-nums text-slate-900">{numberFormatter.format(movement.quantity)}</td>
                                    <td className="px-5 py-4 text-slate-600">{movement.document_reference || "—"}</td>
                                    <td className="px-5 py-4 text-slate-600">{movement.created_by}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div className="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600">
                    <span>Page {meta.current_page} sur {meta.last_page}</span>
                    <div className="flex gap-2">
                        <button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button>
                        <button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button>
                    </div>
                </div>
            </div>

            {filterOpen && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setFilterOpen(false); }}>
                <section role="dialog" aria-modal="true" aria-labelledby="movement-filter-title" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                    <div>
                        <h2 id="movement-filter-title" className="text-xl font-semibold text-slate-950">Filtrer les mouvements</h2>
                        <p className="mt-1 text-sm text-slate-500">Choisissez un type, un état ou une période.</p>
                    </div>
                    <form onSubmit={applyFilters} className="mt-5 space-y-4">
                        <label className="block space-y-1.5 text-sm font-medium text-slate-700">Type de mouvement
                            <select value={filterDraft.type} onChange={(event) => setFilterDraft((current) => ({ ...current, type: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
                                <option value="">Tous les types</option>
                                {types.map((movementType) => <option key={movementType.value} value={movementType.value}>{movementType.label}</option>)}
                            </select>
                        </label>
                        <label className="block space-y-1.5 text-sm font-medium text-slate-700">État de l’emballage
                            <select value={filterDraft.condition} onChange={(event) => setFilterDraft((current) => ({ ...current, condition: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
                                <option value="">Tous les états</option>
                                {conditions.map((movementCondition) => <option key={movementCondition.value} value={movementCondition.value}>{movementCondition.label}</option>)}
                            </select>
                        </label>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <label className="block space-y-1.5 text-sm font-medium text-slate-700">Date de début<input type="date" value={filterDraft.dateFrom} onChange={(event) => setFilterDraft((current) => ({ ...current, dateFrom: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal" /></label>
                            <label className="block space-y-1.5 text-sm font-medium text-slate-700">Date de fin<input type="date" value={filterDraft.dateTo} onChange={(event) => setFilterDraft((current) => ({ ...current, dateTo: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal" /></label>
                        </div>
                        <div className="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4">
                            <button type="button" onClick={clearFilters} className="mr-auto rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Effacer</button>
                            <button type="button" onClick={() => setFilterOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button>
                            <button type="submit" className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">Appliquer</button>
                        </div>
                    </form>
                </section>
            </div>}
        </section>
    );
}
