import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";

const numberFormatter = new Intl.NumberFormat("fr-FR");
const dateFormatter = new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium" });

function requestErrorMessage(error) {
    const validationErrors = error.response?.data?.errors;

    return validationErrors
        ? Object.values(validationErrors).flat().join(" ")
        : error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

export function PackagingStockPage() {
    const [stocks, setStocks] = useState([]);
    const [warehouses, setWarehouses] = useState([]);
    const [summary, setSummary] = useState({ full: 0, empty: 0, damaged: 0, low_stock: 0 });
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [warehouseEncryptedId, setWarehouseEncryptedId] = useState("");
    const [perPage, setPerPage] = useState(10);
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    const loadStocks = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/packaging-stocks", {
                params: {
                    search: search || undefined,
                    warehouse_encrypted_id: warehouseEncryptedId || undefined,
                    per_page: perPage,
                    page,
                },
            });

            setStocks(data.data);
            setWarehouses(data.warehouses);
            setSummary(data.summary);
            setMeta(data.meta);
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [page, perPage, search, warehouseEncryptedId]);

    useEffect(() => {
        loadStocks();
    }, [loadStocks]);

    const summaryCards = [
        { label: "Emballages pleins", value: summary.full, valueClass: "text-emerald-800" },
        { label: "Emballages vides", value: summary.empty, valueClass: "text-blue-800" },
        { label: "Emballages endommagés", value: summary.damaged, valueClass: "text-rose-800" },
        { label: "Références sous le seuil", value: summary.low_stock, valueClass: "text-amber-800" },
    ];

    return (
        <section className="space-y-6">
            <div>
                <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Stock par dépôt</h1>
                <p className="mt-2 text-sm text-slate-600">Consultez les quantités d’emballages disponibles et les niveaux à réapprovisionner.</p>
            </div>

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {summaryCards.map((card) => (
                    <article key={card.label} className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p className="text-sm font-medium text-slate-500">{card.label}</p>
                        <p className={`mt-3 text-3xl font-semibold tracking-tight ${card.valueClass}`}>
                            {numberFormatter.format(card.value)}
                        </p>
                    </article>
                ))}
            </div>

            <div className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row">
                <input
                    value={search}
                    onChange={(event) => { setSearch(event.target.value); setPage(1); }}
                    placeholder="Rechercher un emballage ou un dépôt…"
                    aria-label="Rechercher un emballage ou un dépôt"
                    className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15"
                />
                <select
                    aria-label="Filtrer par dépôt"
                    value={warehouseEncryptedId}
                    onChange={(event) => { setWarehouseEncryptedId(event.target.value); setPage(1); }}
                    className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"
                >
                    <option value="">Tous les dépôts</option>
                    {warehouses.map((warehouse) => (
                        <option key={warehouse.encrypted_id} value={warehouse.encrypted_id}>{warehouse.name}</option>
                    ))}
                </select>
                <select
                    aria-label="Nombre de lignes"
                    value={perPage}
                    onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }}
                    className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"
                >
                    {[10, 20, 50, 100].map((count) => <option key={count} value={count}>{count} lignes</option>)}
                </select>
            </div>

            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[900px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-5 py-3">Dépôt</th>
                                <th className="px-5 py-3">Emballage</th>
                                <th className="px-5 py-3 text-right">Pleins</th>
                                <th className="px-5 py-3 text-right">Vides</th>
                                <th className="px-5 py-3 text-right">Endommagés</th>
                                <th className="px-5 py-3 text-right">Disponibles</th>
                                <th className="px-5 py-3 text-right">Seuil minimum</th>
                                <th className="px-5 py-3">Dernier inventaire</th>
                                <th className="px-5 py-3">État</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? (
                                <tr><td colSpan="9" className="px-5 py-12 text-center text-slate-500">Chargement du stock…</td></tr>
                            ) : stocks.length === 0 ? (
                                <tr><td colSpan="9" className="px-5 py-12 text-center text-slate-500">Aucun stock trouvé pour ces filtres.</td></tr>
                            ) : stocks.map((stock) => (
                                <tr key={`${stock.warehouse.code}-${stock.packaging.code}`}>
                                    <td className="px-5 py-4"><p className="font-medium text-slate-900">{stock.warehouse.name}</p><p className="mt-1 text-xs text-slate-500">{stock.warehouse.code}</p></td>
                                    <td className="px-5 py-4"><p className="font-medium text-slate-900">{stock.packaging.name}</p><p className="mt-1 text-xs text-slate-500">{stock.packaging.code}{stock.packaging.size ? ` · ${stock.packaging.size}` : ""}</p></td>
                                    <td className="px-5 py-4 text-right tabular-nums">{numberFormatter.format(stock.full_quantity)}</td>
                                    <td className="px-5 py-4 text-right tabular-nums">{numberFormatter.format(stock.empty_quantity)}</td>
                                    <td className="px-5 py-4 text-right tabular-nums">{numberFormatter.format(stock.damaged_quantity)}</td>
                                    <td className="px-5 py-4 text-right font-semibold tabular-nums text-slate-900">{numberFormatter.format(stock.available_quantity)}</td>
                                    <td className="px-5 py-4 text-right tabular-nums">{numberFormatter.format(stock.minimum_quantity)}</td>
                                    <td className="px-5 py-4 text-slate-600">{stock.last_counted_at ? dateFormatter.format(new Date(stock.last_counted_at)) : "Jamais"}</td>
                                    <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${stock.is_low_stock ? "bg-amber-50 text-amber-800" : "bg-emerald-50 text-emerald-800"}`}>{stock.is_low_stock ? "Stock bas" : "Normal"}</span></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div className="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600">
                    <span>{meta.total} référence(s) · page {meta.current_page} sur {meta.last_page}</span>
                    <div className="flex gap-2">
                        <button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button>
                        <button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button>
                    </div>
                </div>
            </div>
        </section>
    );
}
