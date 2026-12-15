import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";
import { NavLink } from "react-router-dom";

const numberFormatter = new Intl.NumberFormat("fr-FR");
const dateFormatter = new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeStyle: "short" });

function errorMessage(error) {
    const errors = error.response?.data?.errors;

    return errors ? Object.values(errors).flat().join(" ") : error.response?.data?.message || "Impossible de charger le tableau de bord.";
}

function movementTypeLabel(type) {
    return {
        OPENING_BALANCE: "Stock initial",
        INVENTORY_GAIN: "Excédent inventaire",
        INVENTORY_LOSS: "Manquant inventaire",
        DAMAGE: "Casse",
        LOSS: "Perte",
        CONDITION_CHANGE: "Changement d’état",
        CORRECTION: "Correction",
    }[type] ?? type;
}

export function PackagingDashboardPage() {
    const [dashboard, setDashboard] = useState({
        summary: { packagings: 0, full: 0, empty: 0, damaged: 0, low_stock: 0 },
        alerts: { total: 0, critical: 0, warning: 0, info: 0 },
        warehouses: [],
        warehouse_summaries: [],
        movement_trend: [],
        recent_movements: [],
    });
    const [warehouseEncryptedId, setWarehouseEncryptedId] = useState("");
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    const loadDashboard = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/packaging-dashboard", {
                params: { warehouse_encrypted_id: warehouseEncryptedId || undefined },
            });

            setDashboard(data);
        } catch (requestError) {
            setError(errorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [warehouseEncryptedId]);

    useEffect(() => {
        loadDashboard();
    }, [loadDashboard]);

    const cards = [
        { label: "Références suivies", value: dashboard.summary.packagings, color: "text-slate-950", accent: "bg-slate-100" },
        { label: "Emballages pleins", value: dashboard.summary.full, color: "text-emerald-800", accent: "bg-emerald-50" },
        { label: "Emballages vides", value: dashboard.summary.empty, color: "text-blue-800", accent: "bg-blue-50" },
        { label: "Emballages endommagés", value: dashboard.summary.damaged, color: "text-rose-800", accent: "bg-rose-50" },
        { label: "Références sous le seuil", value: dashboard.summary.low_stock, color: "text-amber-800", accent: "bg-amber-50" },
        { label: "Alertes à traiter", value: dashboard.alerts.total, color: "text-violet-800", accent: "bg-violet-50" },
    ];
    const maximumDailyMovements = Math.max(1, ...dashboard.movement_trend.map((day) => day.inbound + day.losses + day.damages));
    const maximumWarehouseStock = Math.max(1, ...dashboard.warehouse_summaries.map((warehouse) => Number(warehouse.full) + Number(warehouse.empty) + Number(warehouse.damaged)));

    return (
        <section className="space-y-6">
            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <p className="text-sm font-medium text-emerald-800">Gestion des emballages</p>
                    <h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Tableau de bord</h1>
                    <p className="mt-2 text-sm text-slate-600">Suivez les stocks, les mouvements récents et les points à surveiller.</p>
                </div>
                <select
                    aria-label="Filtrer le tableau de bord par dépôt"
                    value={warehouseEncryptedId}
                    onChange={(event) => setWarehouseEncryptedId(event.target.value)}
                    className="rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15"
                >
                    <option value="">Tous les dépôts</option>
                    {dashboard.warehouses.map((warehouse) => <option key={warehouse.encrypted_id} value={warehouse.encrypted_id}>{warehouse.name}</option>)}
                </select>
            </div>

            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                {cards.map((card) => (
                    <article key={card.label} className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div className={`inline-flex rounded-lg p-2 ${card.accent}`}><span className={`h-2 w-2 rounded-full ${card.color.replace("text-", "bg-")}`} /></div>
                        <p className="mt-3 text-sm font-medium text-slate-500">{card.label}</p>
                        <p className={`mt-1 text-3xl font-semibold tabular-nums ${card.color}`}>{loading ? "—" : numberFormatter.format(card.value)}</p>
                    </article>
                ))}
            </div>

            <div className="grid gap-6 xl:grid-cols-2">
                <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div className="flex items-start justify-between gap-3">
                        <div>
                            <h2 className="font-semibold text-slate-950">Mouvements des 7 derniers jours</h2>
                            <p className="mt-1 text-sm text-slate-500">Quantités entrées, perdues ou cassées.</p>
                        </div>
                        <NavLink to="/admin/packaging/movements" className="text-sm font-semibold text-emerald-800 hover:text-emerald-950">Voir les mouvements</NavLink>
                    </div>
                    {loading ? <p className="py-12 text-center text-sm text-slate-500">Chargement…</p> : dashboard.movement_trend.length === 0 ? <p className="py-12 text-center text-sm text-slate-500">Aucun mouvement sur cette période.</p> : (
                        <div className="mt-7 grid grid-cols-7 gap-2 sm:gap-4">
                            {dashboard.movement_trend.map((day) => {
                                const inboundHeight = (day.inbound / maximumDailyMovements) * 100;
                                const lossesHeight = (day.losses / maximumDailyMovements) * 100;
                                const damagesHeight = (day.damages / maximumDailyMovements) * 100;

                                return (
                                    <div key={day.date} className="flex min-w-0 flex-col items-center gap-2">
                                        <div className="flex h-36 w-full items-end justify-center gap-0.5 rounded-t-md bg-slate-50 px-1 pt-2" title={`${day.inbound} entrées, ${day.losses} pertes, ${day.damages} casses`}>
                                            <span className="w-1/3 rounded-t bg-emerald-600" style={{ height: `${Math.max(inboundHeight, day.inbound ? 3 : 0)}%` }} />
                                            <span className="w-1/3 rounded-t bg-rose-500" style={{ height: `${Math.max(lossesHeight, day.losses ? 3 : 0)}%` }} />
                                            <span className="w-1/3 rounded-t bg-amber-500" style={{ height: `${Math.max(damagesHeight, day.damages ? 3 : 0)}%` }} />
                                        </div>
                                        <span className="truncate text-[11px] text-slate-500">{day.label}</span>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                    <div className="mt-5 flex flex-wrap gap-4 text-xs text-slate-600">
                        <span className="flex items-center gap-2"><i className="h-2.5 w-2.5 rounded-sm bg-emerald-600" />Entrées</span>
                        <span className="flex items-center gap-2"><i className="h-2.5 w-2.5 rounded-sm bg-rose-500" />Pertes</span>
                        <span className="flex items-center gap-2"><i className="h-2.5 w-2.5 rounded-sm bg-amber-500" />Casses</span>
                    </div>
                </section>

                <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div className="flex items-start justify-between gap-3">
                        <div>
                            <h2 className="font-semibold text-slate-950">Stock par dépôt</h2>
                            <p className="mt-1 text-sm text-slate-500">Volumes disponibles et références à surveiller.</p>
                        </div>
                        <NavLink to="/admin/packaging/stock" className="text-sm font-semibold text-emerald-800 hover:text-emerald-950">Voir le stock</NavLink>
                    </div>
                    {loading ? <p className="py-12 text-center text-sm text-slate-500">Chargement…</p> : dashboard.warehouse_summaries.length === 0 ? <p className="py-12 text-center text-sm text-slate-500">Aucun stock à afficher.</p> : (
                        <div className="mt-5 space-y-5">
                            {dashboard.warehouse_summaries.map((warehouse) => {
                                const total = Number(warehouse.full) + Number(warehouse.empty) + Number(warehouse.damaged);

                                return (
                                    <article key={warehouse.id}>
                                        <div className="flex items-center justify-between gap-3">
                                            <div className="min-w-0"><p className="truncate text-sm font-semibold text-slate-800">{warehouse.name}</p><p className="mt-0.5 text-xs text-slate-500">{warehouse.references_count} références · {numberFormatter.format(total)} emballages</p></div>
                                            <span className={`shrink-0 rounded-full px-2.5 py-1 text-xs font-medium ${Number(warehouse.low_stock) > 0 ? "bg-amber-50 text-amber-800" : "bg-emerald-50 text-emerald-800"}`}>{warehouse.low_stock} stock(s) bas</span>
                                        </div>
                                        <div className="mt-2 h-2 overflow-hidden rounded-full bg-slate-100"><div className="h-full rounded-full bg-emerald-600" style={{ width: `${Math.max((total / maximumWarehouseStock) * 100, total ? 2 : 0)}%` }} /></div>
                                    </article>
                                );
                            })}
                        </div>
                    )}
                </section>
            </div>

            <section className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div><h2 className="font-semibold text-slate-950">Derniers mouvements</h2><p className="mt-1 text-sm text-slate-500">Les huit opérations les plus récentes.</p></div>
                    <NavLink to="/admin/packaging/movements" className="text-sm font-semibold text-emerald-800 hover:text-emerald-950">Tout l’historique</NavLink>
                </div>
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[700px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Référence</th><th className="px-5 py-3">Emballage</th><th className="px-5 py-3">Dépôt</th><th className="px-5 py-3">Type</th><th className="px-5 py-3 text-right">Quantité</th><th className="px-5 py-3">Date</th></tr></thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Chargement des mouvements…</td></tr>
                                : dashboard.recent_movements.length === 0 ? <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Aucun mouvement enregistré.</td></tr>
                                    : dashboard.recent_movements.map((movement) => <tr key={movement.reference}>
                                        <td className="px-5 py-4 font-medium text-slate-900">{movement.reference}</td>
                                        <td className="px-5 py-4 text-slate-700">{movement.packaging_name}</td>
                                        <td className="px-5 py-4 text-slate-700">{movement.warehouse_name}</td>
                                        <td className="px-5 py-4 text-slate-700">{movementTypeLabel(movement.type)}</td>
                                        <td className="px-5 py-4 text-right font-semibold tabular-nums text-slate-900">{numberFormatter.format(movement.quantity)}</td>
                                        <td className="px-5 py-4 text-slate-600">{dateFormatter.format(new Date(movement.occurred_at))}</td>
                                    </tr>)}
                        </tbody>
                    </table>
                </div>
            </section>
        </section>
    );
}
