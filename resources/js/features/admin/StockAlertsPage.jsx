import React, { useEffect, useState } from "react";
import axios from "axios";
import { Link } from "react-router-dom";
import { requestErrorMessage } from "./requestErrorMessage";

const endpoint = "/api/admin/categories/products/alerts";
const pageSizes = [10, 20, 50, 100];
const numberFormatter = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 6 });
const pageButtonClass = "rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:opacity-40";

function severityClass(severity) {
    return {
        CRITICAL: "bg-rose-100 text-rose-800",
        WARNING: "bg-amber-100 text-amber-800",
        INFO: "bg-blue-100 text-blue-800",
    }[severity] ?? "bg-slate-100 text-slate-700";
}

export function StockAlertsPage() {
    const [query, setQuery] = useState({ page: 1, perPage: 10, search: "", warehouse: "", type: "", severity: "" });
    const [response, setResponse] = useState(null);
    const [error, setError] = useState("");
    const [loading, setLoading] = useState(true);
    const data = response?.query === query ? response.data : null;

    useEffect(() => {
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            setLoading(true);
            setError("");
            axios.get(endpoint, {
                params: {
                    search: query.search.trim() || undefined,
                    warehouse_encrypted_id: query.warehouse || undefined,
                    type: query.type || undefined,
                    severity: query.severity || undefined,
                    per_page: query.perPage,
                    page: query.page,
                },
                signal: controller.signal,
            }).then(({ data: result }) => {
                if (!controller.signal.aborted) setResponse({ query, data: result });
            }).catch((requestError) => {
                if (!controller.signal.aborted) setError(requestErrorMessage(requestError, "Impossible de charger les alertes de stock."));
            }).finally(() => {
                if (!controller.signal.aborted) setLoading(false);
            });
        }, 250);

        return () => { window.clearTimeout(timer); controller.abort(); };
    }, [query]);

    function update(changes) {
        setQuery((current) => ({ ...current, ...changes, page: changes.page ?? 1 }));
    }

    const summary = data?.summary ?? { total: 0, critical: 0, warning: 0, info: 0 };
    const alerts = data?.data ?? [];
    const meta = data?.meta ?? { current_page: 1, last_page: 1, total: 0 };
    const cards = [
        { label: "Alertes actives", value: summary.total, color: "text-slate-950" },
        { label: "Critiques", value: summary.critical, color: "text-rose-700" },
        { label: "À surveiller", value: summary.warning, color: "text-amber-700" },
        { label: "Informations", value: summary.info, color: "text-blue-700" },
    ];

    return <section className="space-y-6">
        <div>
            <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Alertes de stock</h1>
            <p className="mt-2 text-sm text-slate-600">Surveillez les ruptures, les stocks sous ou au-dessus des seuils et les quantités endommagées pour tous les produits et entrepôts.</p>
        </div>

        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {cards.map((card) => <article key={card.label} className="rounded-xl border border-slate-200 bg-white p-5"><p className="text-sm font-medium text-slate-500">{card.label}</p><p className={`mt-2 text-3xl font-semibold tabular-nums ${card.color}`}>{new Intl.NumberFormat("fr-FR").format(card.value)}</p></article>)}
        </div>

        <div className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 xl:flex-row xl:items-center">
            <input type="search" maxLength={255} aria-label="Rechercher un produit ou un dépôt" placeholder="Produit, code ou dépôt…" value={query.search} onChange={(event) => update({ search: event.target.value })} className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" />
            <select aria-label="Filtrer par dépôt" value={query.warehouse} onChange={(event) => update({ warehouse: event.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="">Tous les dépôts</option>{(data?.warehouses ?? response?.data?.warehouses ?? []).map((warehouse) => <option key={warehouse.encrypted_id} value={warehouse.encrypted_id}>{warehouse.name}</option>)}</select>
            <select aria-label="Filtrer par type d’alerte" value={query.type} onChange={(event) => update({ type: event.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="">Tous les types</option>{(response?.data?.types ?? []).map((type) => <option key={type.value} value={type.value}>{type.label}</option>)}</select>
            <select aria-label="Filtrer par gravité" value={query.severity} onChange={(event) => update({ severity: event.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="">Toutes les gravités</option>{(response?.data?.severities ?? []).map((severity) => <option key={severity.value} value={severity.value}>{severity.label}</option>)}</select>
            <select aria-label="Nombre de lignes" value={query.perPage} onChange={(event) => update({ perPage: Number(event.target.value) })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">{pageSizes.map((size) => <option key={size} value={size}>{size} lignes</option>)}</select>
        </div>

        {error && <div className="flex flex-wrap items-center gap-3 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"><p role="alert">{error}</p><button type="button" onClick={() => setQuery((current) => ({ ...current }))} className="rounded-md px-2 py-1 font-semibold hover:bg-red-100">Réessayer</button></div>}

        <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div className="overflow-x-auto"><table aria-label="Alertes de stock pour tous les produits" className="w-full min-w-[1050px] text-left text-sm">
                <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-4 py-3">Gravité</th><th className="px-4 py-3">Alerte</th><th className="px-4 py-3">Produit</th><th className="px-4 py-3">Dépôt</th><th className="px-4 py-3 text-right">Disponible</th><th className="px-4 py-3 text-right">Endommagé</th><th className="px-4 py-3 text-right">Minimum</th><th className="px-4 py-3 text-right">Maximum</th></tr></thead>
                <tbody className="divide-y divide-slate-100 text-slate-700">{loading ? <tr><td colSpan={8} className="px-5 py-12 text-center text-slate-500"><span role="status">Chargement des alertes…</span></td></tr> : alerts.length === 0 ? <tr><td colSpan={8} className="px-5 py-12 text-center text-slate-500">Aucune alerte ne correspond à ces filtres.</td></tr> : alerts.map((alert) => <tr key={alert.key} className="hover:bg-slate-50">
                    <td className="px-4 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${severityClass(alert.severity)}`}>{alert.severity_label}</span></td>
                    <td className="px-4 py-4"><p className="font-semibold text-slate-900">{alert.type_label}</p><p className="mt-1 text-xs text-slate-500">{alert.description}</p></td>
                    <td className="px-4 py-4"><Link to={{ pathname: "/admin/products/manage", search: `?${new URLSearchParams({ product: alert.product.encrypted_id, tab: "stock" })}` }} className="font-medium text-emerald-800 hover:underline">{alert.product.name}</Link><p className="mt-1 text-xs text-slate-500">{alert.product.code}{alert.product.base_unit ? ` · ${alert.product.base_unit}` : ""}</p></td>
                    <td className="px-4 py-4"><p className="font-medium text-slate-900">{alert.warehouse.name}</p><p className="mt-1 text-xs text-slate-500">{alert.warehouse.code}</p></td>
                    {[alert.quantity, alert.damaged_quantity, alert.minimum_quantity, alert.maximum_quantity].map((quantity, index) => <td key={index} className="px-4 py-4 text-right tabular-nums">{quantity === null ? "—" : numberFormatter.format(quantity)}</td>)}
                </tr>)}</tbody>
            </table></div>
            <nav aria-label="Pagination des alertes" className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600"><span>{new Intl.NumberFormat("fr-FR").format(meta.total)} alerte(s) · page {meta.current_page} sur {meta.last_page}</span><div className="flex gap-2"><button type="button" disabled={query.page <= 1 || loading} onClick={() => update({ page: query.page - 1 })} className={pageButtonClass}>Précédent</button><button type="button" disabled={query.page >= meta.last_page || loading} onClick={() => update({ page: query.page + 1 })} className={pageButtonClass}>Suivant</button></div></nav>
        </div>
    </section>;
}
