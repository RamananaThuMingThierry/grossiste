import React, { useEffect, useState } from "react";
import axios from "axios";
import { Link } from "react-router-dom";
import { requestErrorMessage } from "./requestErrorMessage";

const endpoint = "/api/admin/categories/products/reports";
const pageSizes = [10, 20, 50, 100];
const numberFormatter = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 2 });
const chartColors = { inbound: "#047857", outbound: "#e11d48" };
const statusOptions = [
    { key: "normal", label: "Normal", color: "bg-emerald-700", text: "text-emerald-800" },
    { key: "low_stock", label: "Sous le seuil", color: "bg-amber-500", text: "text-amber-800" },
    { key: "out_of_stock", label: "En rupture", color: "bg-rose-600", text: "text-rose-800" },
    { key: "overstock", label: "Au-dessus du maximum", color: "bg-blue-600", text: "text-blue-800" },
];

function localDate(date) {
    return new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
}

function formatMoney(value, currency = "MGA") {
    return new Intl.NumberFormat("fr-FR", { style: "currency", currency, maximumFractionDigits: 2 }).format(value ?? 0);
}

function initialPeriod() {
    const end = new Date();
    const start = new Date(end);
    start.setDate(start.getDate() - 29);
    return { from: localDate(start), to: localDate(end) };
}

function SummaryCard({ label, value, loading, color = "text-slate-950", format = (amount) => numberFormatter.format(amount ?? 0) }) {
    return <article className="rounded-xl border border-slate-200 bg-white p-5"><p className="text-sm font-medium text-slate-500">{label}</p><p className={`mt-2 flex min-h-8 items-center text-2xl font-semibold tabular-nums ${color}`}>{loading ? <span role="status" aria-label={`Chargement : ${label}`} className="inline-block size-6 animate-[spinner-grow_0.75s_linear_infinite] rounded-full bg-current opacity-0" /> : format(value)}</p></article>;
}

function Panel({ title, subtitle, children }) {
    return <section className="min-w-0 rounded-xl border border-slate-200 bg-white p-5"><div className="mb-4"><h2 className="font-semibold text-slate-950">{title}</h2>{subtitle && <p className="mt-1 text-sm text-slate-500">{subtitle}</p>}</div>{children}</section>;
}

function MovementTimelineChart({ points }) {
    const width = 760;
    const height = 250;
    const padding = { top: 16, right: 16, bottom: 34, left: 50 };
    const chartWidth = width - padding.left - padding.right;
    const chartHeight = height - padding.top - padding.bottom;
    const maximum = Math.max(1, ...points.flatMap((point) => [point.inbound_quantity, point.outbound_quantity]));
    const x = (index) => padding.left + (points.length <= 1 ? chartWidth / 2 : index * chartWidth / (points.length - 1));
    const y = (value) => padding.top + chartHeight - (value / maximum) * chartHeight;
    const pathFor = (key) => points.map((point, index) => `${index === 0 ? "M" : "L"} ${x(index)} ${y(point[key])}`).join(" ");
    const labelIndexes = points.length < 6 ? points.map((_, index) => index) : [0, Math.floor((points.length - 1) / 3), Math.floor(2 * (points.length - 1) / 3), points.length - 1];

    if (!points.length) return <p className="py-12 text-center text-sm text-slate-500">Aucun mouvement sur cette période.</p>;

    return <div className="overflow-x-auto"><svg viewBox={`0 0 ${width} ${height}`} role="img" aria-label="Graphique des entrées et sorties de stock par jour" className="min-w-[620px] w-full">
        {[0, 0.25, 0.5, 0.75, 1].map((ratio) => <g key={ratio}><line x1={padding.left} x2={width - padding.right} y1={y(maximum * ratio)} y2={y(maximum * ratio)} stroke="#e2e8f0" /><text x={padding.left - 8} y={y(maximum * ratio) + 4} textAnchor="end" fontSize="10" fill="#64748b">{numberFormatter.format(maximum * ratio)}</text></g>)}
        <path d={pathFor("inbound_quantity")} fill="none" stroke={chartColors.inbound} strokeWidth="3" strokeLinejoin="round" strokeLinecap="round" />
        <path d={pathFor("outbound_quantity")} fill="none" stroke={chartColors.outbound} strokeWidth="3" strokeLinejoin="round" strokeLinecap="round" />
        {points.map((point, index) => <g key={point.date}><circle cx={x(index)} cy={y(point.inbound_quantity)} r="3" fill={chartColors.inbound}><title>{point.date} · Entrées {numberFormatter.format(point.inbound_quantity)}</title></circle><circle cx={x(index)} cy={y(point.outbound_quantity)} r="3" fill={chartColors.outbound}><title>{point.date} · Sorties {numberFormatter.format(point.outbound_quantity)}</title></circle></g>)}
        {labelIndexes.map((index) => <text key={index} x={x(index)} y={height - 8} textAnchor="middle" fontSize="10" fill="#64748b">{new Date(`${points[index].date}T00:00:00Z`).toLocaleDateString("fr-FR", { day: "2-digit", month: "short", timeZone: "UTC" })}</text>)}
    </svg><div className="mt-3 flex flex-wrap gap-5 text-sm"><span className="flex items-center gap-2 text-slate-600"><i className="size-2.5 rounded-full bg-emerald-700" />Entrées</span><span className="flex items-center gap-2 text-slate-600"><i className="size-2.5 rounded-full bg-rose-600" />Sorties</span></div></div>;
}

function WarehouseChart({ warehouses, currency }) {
    const maximum = Math.max(1, ...warehouses.map((warehouse) => warehouse.available_quantity));
    return warehouses.length ? <div className="space-y-4">{warehouses.map((warehouse) => <div key={warehouse.warehouse.code}>
        <div className="mb-1.5 flex justify-between gap-3 text-sm"><span className="truncate font-medium text-slate-800">{warehouse.warehouse.name}</span><span className="shrink-0 tabular-nums text-slate-600">{numberFormatter.format(warehouse.available_quantity)}</span></div>
        <div className="h-2.5 overflow-hidden rounded-full bg-slate-100"><div className="h-full rounded-full bg-emerald-700" style={{ width: `${Math.max(1, (warehouse.available_quantity / maximum) * 100)}%` }} title={`${warehouse.warehouse.name} : ${numberFormatter.format(warehouse.available_quantity)}`} /></div>
        <p className="mt-1 text-xs text-slate-500">{warehouse.product_count} produit(s) · {formatMoney(warehouse.stock_value, currency)}</p>
    </div>)}</div> : <p className="py-12 text-center text-sm text-slate-500">Aucun stock à afficher.</p>;
}

function StockStatusChart({ summary }) {
    const counts = {
        normal: Math.max(0, summary.stock_entries - summary.low_stock - summary.out_of_stock - summary.overstock),
        low_stock: summary.low_stock,
        out_of_stock: summary.out_of_stock,
        overstock: summary.overstock,
    };
    const total = Object.values(counts).reduce((sum, count) => sum + count, 0);

    return <div className="space-y-5"><div className="flex h-5 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="Répartition des stocks par niveau"><span className="bg-emerald-700" style={{ width: `${total ? counts.normal / total * 100 : 0}%` }} /><span className="bg-amber-500" style={{ width: `${total ? counts.low_stock / total * 100 : 0}%` }} /><span className="bg-rose-600" style={{ width: `${total ? counts.out_of_stock / total * 100 : 0}%` }} /><span className="bg-blue-600" style={{ width: `${total ? counts.overstock / total * 100 : 0}%` }} /></div>
        <div className="grid gap-3 sm:grid-cols-2">{statusOptions.map((status) => <div key={status.key} className="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2"><span className="flex items-center gap-2 text-sm text-slate-600"><i className={`size-2.5 rounded-full ${status.color}`} />{status.label}</span><strong className={`tabular-nums ${status.text}`}>{numberFormatter.format(counts[status.key])}</strong></div>)}</div>
        <p className="text-xs text-slate-500">{numberFormatter.format(total)} lignes de stock dans le périmètre sélectionné.</p></div>;
}

function TopProductsChart({ products }) {
    const maximum = Math.max(1, ...products.map((product) => product.quantity));
    return products.length ? <div className="space-y-3">{products.map((item) => <div key={item.product.code} className="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1">
        <Link to={{ pathname: "/admin/products/manage", search: `?${new URLSearchParams({ product: item.product.encrypted_id, tab: "stock" })}` }} className="truncate text-sm font-medium text-emerald-800 hover:underline">{item.product.name}<span className="ml-2 text-xs font-normal text-slate-500">{item.product.code}</span></Link>
        <span className="text-sm tabular-nums text-slate-700">{numberFormatter.format(item.quantity)}</span>
        <div className="col-span-2 h-2 overflow-hidden rounded-full bg-slate-100"><div className="h-full rounded-full bg-violet-600" style={{ width: `${Math.max(1, item.quantity / maximum * 100)}%` }} /></div>
    </div>)}</div> : <p className="py-12 text-center text-sm text-slate-500">Aucun mouvement sur cette période.</p>;
}

function statusBadge(status) {
    const classes = {
        NORMAL: "bg-emerald-50 text-emerald-800",
        LOW_STOCK: "bg-amber-100 text-amber-800",
        OUT_OF_STOCK: "bg-rose-100 text-rose-800",
        OVERSTOCK: "bg-blue-50 text-blue-800",
    };
    const labels = { NORMAL: "Normal", LOW_STOCK: "Sous le seuil", OUT_OF_STOCK: "Rupture", OVERSTOCK: "Au-dessus du maximum" };
    return <span className={`whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium ${classes[status]}`}>{labels[status]}</span>;
}

export function StockReportsPage() {
    const [query, setQuery] = useState({ page: 1, perPage: 20, search: "", warehouse: "", ...initialPeriod() });
    const [periodDraft, setPeriodDraft] = useState({ from: query.from, to: query.to });
    const [response, setResponse] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const data = response?.query === query ? response.data : null;

    useEffect(() => {
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            setLoading(true);
            setError("");
            axios.get(endpoint, { params: {
                search: query.search.trim() || undefined,
                warehouse_encrypted_id: query.warehouse || undefined,
                date_from: query.from || undefined,
                date_to: query.to || undefined,
                page: query.page,
                per_page: query.perPage,
            }, signal: controller.signal }).then(({ data: result }) => {
                if (!controller.signal.aborted) setResponse({ query, data: result });
            }).catch((requestError) => {
                if (!controller.signal.aborted) setError(requestErrorMessage(requestError, "Impossible de charger le rapport de stock."));
            }).finally(() => { if (!controller.signal.aborted) setLoading(false); });
        }, 250);
        return () => { window.clearTimeout(timer); controller.abort(); };
    }, [query]);

    function update(changes) {
        setLoading(true);
        setQuery((current) => ({ ...current, ...changes, page: changes.page ?? 1 }));
    }
    function applyPeriod(event) {
        event.preventDefault();
        if (periodDraft.from && periodDraft.to && periodDraft.from > periodDraft.to) {
            setError("La date de début doit précéder ou être égale à la date de fin.");
            return;
        }
        update({ from: periodDraft.from, to: periodDraft.to });
    }
    function resetPeriod() {
        const period = initialPeriod();
        setPeriodDraft(period);
        update(period);
    }

    const summary = data?.summary ?? {};
    const rows = data?.data ?? [];
    const meta = data?.meta ?? { current_page: 1, last_page: 1, total: 0 };
    const warehouses = data?.warehouse_summary ?? [];
    const timeline = data?.timeline ?? [];
    const topProducts = data?.top_products ?? [];
    const currency = data?.currency ?? "MGA";

    return <section className="space-y-6">
        <header><h1 className="text-2xl font-semibold tracking-tight text-slate-950">Rapports de stock</h1><p className="mt-2 text-sm text-slate-600">Analysez les niveaux, les mouvements, la valeur et les résultats d’inventaire des produits suivis.</p></header>

        <div className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4">
            <div className="flex flex-col gap-3 xl:flex-row xl:items-center">
                <input type="search" maxLength={255} aria-label="Rechercher un produit ou un dépôt" placeholder="Produit, code ou dépôt…" value={query.search} onChange={(event) => update({ search: event.target.value })} className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                <select aria-label="Filtrer par dépôt" value={query.warehouse} onChange={(event) => update({ warehouse: event.target.value })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="">Tous les dépôts</option>{(data?.warehouses ?? response?.data?.warehouses ?? []).map((warehouse) => <option key={warehouse.encrypted_id} value={warehouse.encrypted_id}>{warehouse.name} ({warehouse.code})</option>)}</select>
                <select aria-label="Nombre de lignes par page" value={query.perPage} onChange={(event) => update({ perPage: Number(event.target.value) })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">{pageSizes.map((count) => <option key={count} value={count}>{count} lignes</option>)}</select>
            </div>
            <form onSubmit={applyPeriod} className="flex flex-col items-end gap-3 border-t border-slate-100 pt-3 sm:flex-row">
                <label className="w-full space-y-1 text-xs font-medium text-slate-600 sm:w-auto">Du<input type="date" value={periodDraft.from} onChange={(event) => setPeriodDraft((period) => ({ ...period, from: event.target.value }))} className="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal text-slate-700" /></label>
                <label className="w-full space-y-1 text-xs font-medium text-slate-600 sm:w-auto">Au<input type="date" value={periodDraft.to} onChange={(event) => setPeriodDraft((period) => ({ ...period, to: event.target.value }))} className="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal text-slate-700" /></label>
                <div className="flex gap-2 sm:ml-auto"><button type="button" onClick={resetPeriod} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">30 derniers jours</button><button type="submit" className="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900">Appliquer</button></div>
            </form>
        </div>

        {error && <div className="flex items-center gap-3 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"><p role="alert">{error}</p><button type="button" onClick={() => setQuery((current) => ({ ...current }))} className="font-semibold">Réessayer</button></div>}

        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <SummaryCard label="Produits suivis" value={summary.tracked_products} loading={loading} />
            <SummaryCard label="Lignes de stock" value={summary.stock_entries} loading={loading} />
            <SummaryCard label="Quantité disponible" value={summary.available_quantity} loading={loading} color="text-emerald-800" />
            <SummaryCard label="Valeur du stock disponible" value={summary.stock_value} loading={loading} color="text-indigo-800" format={(amount) => formatMoney(amount, currency)} />
            <SummaryCard label="Entrées sur la période" value={summary.inbound_quantity} loading={loading} color="text-emerald-800" />
            <SummaryCard label="Sorties sur la période" value={summary.outbound_quantity} loading={loading} color="text-rose-700" />
            <SummaryCard label="Quantité endommagée" value={summary.damaged_quantity} loading={loading} color="text-amber-800" />
            <SummaryCard label="Inventaires validés" value={summary.validated_inventories} loading={loading} color="text-violet-800" />
            <SummaryCard label="Écart absolu inventorié" value={summary.absolute_variance} loading={loading} color="text-amber-800" />
        </div>

        <div className="grid gap-5 xl:grid-cols-2">
            <Panel title="Entrées et sorties" subtitle="Quantités cumulées par jour pour la période sélectionnée."><MovementTimelineChart points={timeline} /></Panel>
            <Panel title="Quantité disponible par dépôt" subtitle="Niveau de stock courant et valeur au coût moyen."><WarehouseChart warehouses={warehouses} currency={currency} /></Panel>
            <Panel title="État des stocks" subtitle="Répartition des lignes par rapport aux seuils configurés."><StockStatusChart summary={summary} /></Panel>
            <Panel title="Produits les plus mouvementés" subtitle="Top 10 par quantité cumulée de mouvements sur la période."><TopProductsChart products={topProducts} /></Panel>
        </div>

        <section className="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div className="border-b border-slate-100 px-5 py-4"><h2 className="font-semibold text-slate-950">Détail par produit et dépôt</h2><p className="mt-1 text-sm text-slate-500">Stock courant, seuils et mouvements sur la période sélectionnée.</p></div>
            <div className="overflow-x-auto"><table aria-label="Rapport détaillé des stocks" className="w-full min-w-[1200px] text-left text-sm">
                <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr>{["Produit", "Dépôt", "Disponible", "Endommagé", "Seuil min / max", "Entrées", "Sorties", "Valeur", "État"].map((label) => <th key={label} className="px-4 py-3">{label}</th>)}</tr></thead>
                <tbody className="divide-y divide-slate-100 text-slate-700">{loading ? <tr><td colSpan={9} className="px-5 py-12 text-center text-slate-500"><span role="status">Chargement du rapport…</span></td></tr> : rows.length === 0 ? <tr><td colSpan={9} className="px-5 py-12 text-center text-slate-500">Aucune ligne de stock pour ces filtres.</td></tr> : rows.map((row) => <tr key={row.key} className="hover:bg-slate-50">
                    <td className="px-4 py-3"><Link to={{ pathname: "/admin/products/manage", search: `?${new URLSearchParams({ product: row.product.encrypted_id, tab: "stock" })}` }} className="font-medium text-emerald-800 hover:underline">{row.product.name}</Link><p className="mt-1 text-xs text-slate-500">{row.product.code}{row.product.base_unit ? ` · ${row.product.base_unit}` : ""}</p></td>
                    <td className="px-4 py-3">{row.warehouse.name}<p className="mt-1 text-xs text-slate-500">{row.warehouse.code}</p></td>
                    <td className="px-4 py-3 font-semibold tabular-nums">{numberFormatter.format(row.quantity)}</td>
                    <td className="px-4 py-3 tabular-nums">{numberFormatter.format(row.damaged_quantity)}</td>
                    <td className="px-4 py-3 tabular-nums">{numberFormatter.format(row.minimum_quantity)} / {row.maximum_quantity === null ? "—" : numberFormatter.format(row.maximum_quantity)}</td>
                    <td className="px-4 py-3 tabular-nums text-emerald-800">{numberFormatter.format(row.inbound_quantity)}</td>
                    <td className="px-4 py-3 tabular-nums text-rose-700">{numberFormatter.format(row.outbound_quantity)}</td>
                    <td className="px-4 py-3 tabular-nums">{formatMoney(row.stock_value, currency)}</td>
                    <td className="px-4 py-3">{statusBadge(row.status)}</td>
                </tr>)}</tbody>
            </table></div>
            <nav aria-label="Pagination du rapport de stock" className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600"><span>{new Intl.NumberFormat("fr-FR").format(meta.total)} ligne(s) · page {meta.current_page} sur {meta.last_page}</span><div className="flex gap-2"><button type="button" disabled={query.page <= 1 || loading} onClick={() => update({ page: query.page - 1 })} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><button type="button" disabled={query.page >= meta.last_page || loading} onClick={() => update({ page: query.page + 1 })} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div></nav>
        </section>
    </section>;
}
