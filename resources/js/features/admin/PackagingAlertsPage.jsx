import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";

const numberFormatter = new Intl.NumberFormat("fr-FR");

function errorMessage(error) {
    const errors = error.response?.data?.errors;

    return errors ? Object.values(errors).flat().join(" ") : error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

function severityClass(severity) {
    return {
        CRITICAL: "bg-rose-100 text-rose-800",
        WARNING: "bg-amber-100 text-amber-800",
        INFO: "bg-blue-100 text-blue-800",
    }[severity] ?? "bg-slate-100 text-slate-700";
}

export function PackagingAlertsPage() {
    const [alerts, setAlerts] = useState([]);
    const [warehouses, setWarehouses] = useState([]);
    const [types, setTypes] = useState([]);
    const [severities, setSeverities] = useState([]);
    const [summary, setSummary] = useState({ total: 0, critical: 0, warning: 0, info: 0 });
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [warehouseEncryptedId, setWarehouseEncryptedId] = useState("");
    const [type, setType] = useState("");
    const [severity, setSeverity] = useState("");
    const [perPage, setPerPage] = useState(10);
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    const loadAlerts = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/packaging-alerts", {
                params: {
                    search: search || undefined,
                    warehouse_encrypted_id: warehouseEncryptedId || undefined,
                    type: type || undefined,
                    severity: severity || undefined,
                    per_page: perPage,
                    page,
                },
            });

            setAlerts(data.data);
            setWarehouses(data.warehouses);
            setTypes(data.types);
            setSeverities(data.severities);
            setSummary(data.summary);
            setMeta(data.meta);
        } catch (requestError) {
            setError(errorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [page, perPage, search, severity, type, warehouseEncryptedId]);

    useEffect(() => {
        loadAlerts();
    }, [loadAlerts]);

    const summaryCards = [
        { label: "Alertes actives", value: summary.total, color: "text-slate-950" },
        { label: "Critiques", value: summary.critical, color: "text-rose-700" },
        { label: "À surveiller", value: summary.warning, color: "text-amber-700" },
        { label: "Informations", value: summary.info, color: "text-blue-700" },
    ];

    return (
        <section className="space-y-6">
            <div>
                <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Alertes et anomalies</h1>
                <p className="mt-2 text-sm text-slate-600">Surveillez les stocks bas, les emballages endommagés et les incohérences de consigne.</p>
            </div>

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {summaryCards.map((card) => <article key={card.label} className="rounded-xl border border-slate-200 bg-white p-5">
                    <p className="text-sm font-medium text-slate-500">{card.label}</p>
                    <p className={`mt-2 text-3xl font-semibold tabular-nums ${card.color}`}>{numberFormatter.format(card.value)}</p>
                </article>)}
            </div>

            <div className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center">
                <input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Emballage ou dépôt…" aria-label="Rechercher une alerte" className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" />
                <select aria-label="Filtrer par dépôt" value={warehouseEncryptedId} onChange={(event) => { setWarehouseEncryptedId(event.target.value); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                    <option value="">Tous les dépôts</option>
                    {warehouses.map((warehouse) => <option key={warehouse.encrypted_id} value={warehouse.encrypted_id}>{warehouse.name}</option>)}
                </select>
                <select aria-label="Filtrer par anomalie" value={type} onChange={(event) => { setType(event.target.value); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                    <option value="">Toutes les alertes</option>
                    {types.map((alertType) => <option key={alertType.value} value={alertType.value}>{alertType.label}</option>)}
                </select>
                <select aria-label="Filtrer par gravité" value={severity} onChange={(event) => { setSeverity(event.target.value); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                    <option value="">Toutes les gravités</option>
                    {severities.map((alertSeverity) => <option key={alertSeverity.value} value={alertSeverity.value}>{alertSeverity.label}</option>)}
                </select>
                <select aria-label="Nombre de lignes" value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                    {[10, 20, 50, 100].map((count) => <option key={count} value={count}>{count} lignes</option>)}
                </select>
            </div>

            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[950px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr><th className="px-5 py-3">Gravité</th><th className="px-5 py-3">Alerte</th><th className="px-5 py-3">Emballage</th><th className="px-5 py-3">Dépôt</th><th className="px-5 py-3 text-right">Plein</th><th className="px-5 py-3 text-right">Vide</th><th className="px-5 py-3 text-right">Endommagé</th><th className="px-5 py-3 text-right">Minimum</th></tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? <tr><td colSpan="8" className="px-5 py-12 text-center text-slate-500">Chargement des alertes…</td></tr>
                                : alerts.length === 0 ? <tr><td colSpan="8" className="px-5 py-12 text-center text-slate-500">Aucune alerte ne correspond à ces filtres.</td></tr>
                                    : alerts.map((alert) => <tr key={alert.key}>
                                        <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${severityClass(alert.severity)}`}>{alert.severity_label}</span></td>
                                        <td className="px-5 py-4"><p className="font-semibold text-slate-900">{alert.type_label}</p><p className="mt-1 text-xs text-slate-500">{alert.description}</p></td>
                                        <td className="px-5 py-4"><p className="font-medium text-slate-900">{alert.packaging.name}</p><p className="mt-1 text-xs text-slate-500">{alert.packaging.code}{alert.packaging.size ? ` · ${alert.packaging.size}` : ""}</p></td>
                                        <td className="px-5 py-4 text-slate-700">{alert.warehouse?.name ?? "Tous les dépôts"}</td>
                                        {[alert.full_quantity, alert.empty_quantity, alert.damaged_quantity, alert.minimum_quantity].map((quantity, index) => <td key={index} className="px-5 py-4 text-right tabular-nums text-slate-700">{quantity === null ? "—" : numberFormatter.format(quantity)}</td>)}
                                    </tr>)}
                        </tbody>
                    </table>
                </div>
                <div className="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600">
                    <span>{meta.total} alerte(s) · page {meta.current_page} sur {meta.last_page}</span>
                    <div className="flex gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div>
                </div>
            </div>
        </section>
    );
}
