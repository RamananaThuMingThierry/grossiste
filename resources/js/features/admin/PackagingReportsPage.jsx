import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";

const numberFormatter = new Intl.NumberFormat("fr-FR");

function errorMessage(error) {
    const errors = error.response?.data?.errors;

    return errors ? Object.values(errors).flat().join(" ") : error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

export function PackagingReportsPage() {
    const [rows, setRows] = useState([]);
    const [warehouses, setWarehouses] = useState([]);
    const [summary, setSummary] = useState({ packagings: 0, current_stock: 0, inbound: 0, losses: 0, damaged: 0, corrections: 0 });
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [abilities, setAbilities] = useState({ export: false });
    const [search, setSearch] = useState("");
    const [warehouseEncryptedId, setWarehouseEncryptedId] = useState("");
    const [dateFrom, setDateFrom] = useState("");
    const [dateTo, setDateTo] = useState("");
    const [periodDraft, setPeriodDraft] = useState({ dateFrom: "", dateTo: "" });
    const [perPage, setPerPage] = useState(10);
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [exporting, setExporting] = useState(false);
    const [error, setError] = useState("");

    const reportParams = {
        search: search || undefined,
        warehouse_encrypted_id: warehouseEncryptedId || undefined,
        date_from: dateFrom || undefined,
        date_to: dateTo || undefined,
        per_page: perPage,
        page,
    };

    const loadReport = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/packaging-reports", { params: reportParams });

            setRows(data.data);
            setWarehouses(data.warehouses);
            setSummary(data.summary);
            setMeta(data.meta);
            setAbilities(data.abilities);
        } catch (requestError) {
            setError(errorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [search, warehouseEncryptedId, dateFrom, dateTo, perPage, page]);

    useEffect(() => {
        loadReport();
    }, [loadReport]);

    function applyPeriod(event) {
        event.preventDefault();
        setDateFrom(periodDraft.dateFrom);
        setDateTo(periodDraft.dateTo);
        setPage(1);
    }

    function clearPeriod() {
        setPeriodDraft({ dateFrom: "", dateTo: "" });
        setDateFrom("");
        setDateTo("");
        setPage(1);
    }

    async function downloadReport() {
        setExporting(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/packaging-reports/export", {
                params: { ...reportParams, page: undefined, per_page: undefined },
                responseType: "blob",
            });
            const blobUrl = window.URL.createObjectURL(data);
            const link = document.createElement("a");
            const startDate = dateFrom || "toutes-dates";
            const endDate = dateTo || "toutes-dates";

            link.href = blobUrl;
            link.download = `rapport-emballages-${startDate}-${endDate}.csv`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(blobUrl);
        } catch (requestError) {
            setError(errorMessage(requestError));
        } finally {
            setExporting(false);
        }
    }

    const summaryCards = [
        { label: "Références affichées", value: summary.packagings, color: "text-slate-950" },
        { label: "Stock courant total", value: summary.current_stock, color: "text-emerald-800" },
        { label: "Entrées sur la période", value: summary.inbound, color: "text-blue-800" },
        { label: "Pertes sur la période", value: summary.losses, color: "text-rose-700" },
        { label: "Casses sur la période", value: summary.damaged, color: "text-amber-700" },
        { label: "Corrections sur la période", value: summary.corrections, color: "text-violet-700" },
    ];

    return (
        <section className="space-y-6">
            <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Rapports sur les emballages</h1>
                    <p className="mt-2 text-sm text-slate-600">Comparez le stock courant et les mouvements par dépôt et emballage.</p>
                </div>
                {abilities.export && <button type="button" disabled={exporting} onClick={downloadReport} className="rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60">{exporting ? "Préparation…" : "Exporter en CSV"}</button>}
            </div>

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                {summaryCards.map((card) => <article key={card.label} className="rounded-xl border border-slate-200 bg-white p-5">
                    <p className="text-sm font-medium text-slate-500">{card.label}</p>
                    <p className={`mt-2 text-3xl font-semibold tabular-nums ${card.color}`}>{numberFormatter.format(card.value)}</p>
                </article>)}
            </div>

            <div className="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Emballage ou dépôt…" aria-label="Rechercher dans le rapport" className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" />
                    <select aria-label="Filtrer par dépôt" value={warehouseEncryptedId} onChange={(event) => { setWarehouseEncryptedId(event.target.value); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                        <option value="">Tous les dépôts</option>
                        {warehouses.map((warehouse) => <option key={warehouse.encrypted_id} value={warehouse.encrypted_id}>{warehouse.name}</option>)}
                    </select>
                    <select aria-label="Nombre de lignes" value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                        {[10, 20, 50, 100].map((count) => <option key={count} value={count}>{count} lignes</option>)}
                    </select>
                </div>
                <form onSubmit={applyPeriod} className="flex flex-col items-end gap-3 border-t border-slate-100 pt-3 sm:flex-row">
                    <label className="w-full space-y-1 text-xs font-medium text-slate-600 sm:w-auto">Du<input type="date" value={periodDraft.dateFrom} onChange={(event) => setPeriodDraft((current) => ({ ...current, dateFrom: event.target.value }))} className="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal text-slate-700" /></label>
                    <label className="w-full space-y-1 text-xs font-medium text-slate-600 sm:w-auto">Au<input type="date" value={periodDraft.dateTo} onChange={(event) => setPeriodDraft((current) => ({ ...current, dateTo: event.target.value }))} className="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal text-slate-700" /></label>
                    <div className="flex gap-2 sm:ml-auto">
                        <button type="button" onClick={clearPeriod} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Effacer la période</button>
                        <button type="submit" className="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900">Appliquer</button>
                    </div>
                </form>
            </div>

            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[1250px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr><th className="px-4 py-3">Dépôt</th><th className="px-4 py-3">Emballage</th><th className="px-4 py-3 text-right">Pleins</th><th className="px-4 py-3 text-right">Vides</th><th className="px-4 py-3 text-right">Endommagés</th><th className="px-4 py-3 text-right">Minimum</th><th className="px-4 py-3 text-right">Entrées</th><th className="px-4 py-3 text-right">Pertes</th><th className="px-4 py-3 text-right">Casses</th><th className="px-4 py-3 text-right">Corrections</th><th className="px-4 py-3">Niveau</th></tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? <tr><td colSpan="11" className="px-5 py-12 text-center text-slate-500">Chargement du rapport…</td></tr>
                                : rows.length === 0 ? <tr><td colSpan="11" className="px-5 py-12 text-center text-slate-500">Aucune donnée pour ces filtres.</td></tr>
                                    : rows.map((row) => <tr key={row.key}>
                                        <td className="px-4 py-4"><p className="font-medium text-slate-900">{row.warehouse.name}</p><p className="mt-1 text-xs text-slate-500">{row.warehouse.code}</p></td>
                                        <td className="px-4 py-4"><p className="font-medium text-slate-900">{row.packaging.name}</p><p className="mt-1 text-xs text-slate-500">{row.packaging.code}{row.packaging.size ? ` · ${row.packaging.size}` : ""}</p></td>
                                        <td className="px-4 py-4 text-right tabular-nums">{numberFormatter.format(row.full_quantity)}</td>
                                        <td className="px-4 py-4 text-right tabular-nums">{numberFormatter.format(row.empty_quantity)}</td>
                                        <td className="px-4 py-4 text-right tabular-nums">{numberFormatter.format(row.damaged_quantity)}</td>
                                        <td className="px-4 py-4 text-right tabular-nums">{numberFormatter.format(row.minimum_quantity)}</td>
                                        <td className="px-4 py-4 text-right tabular-nums text-blue-800">{numberFormatter.format(row.inbound_quantity)}</td>
                                        <td className="px-4 py-4 text-right tabular-nums text-rose-700">{numberFormatter.format(row.loss_quantity)}</td>
                                        <td className="px-4 py-4 text-right tabular-nums text-amber-700">{numberFormatter.format(row.damage_movement_quantity)}</td>
                                        <td className="px-4 py-4 text-right tabular-nums">{numberFormatter.format(row.correction_quantity)}</td>
                                        <td className="px-4 py-4">{row.low_stock ? <span className="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-800">Sous le seuil</span> : <span className="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800">Normal</span>}</td>
                                    </tr>)}
                        </tbody>
                    </table>
                </div>
                <div className="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600">
                    <span>{meta.total} ligne(s) · page {meta.current_page} sur {meta.last_page}</span>
                    <div className="flex gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div>
                </div>
            </div>
        </section>
    );
}
