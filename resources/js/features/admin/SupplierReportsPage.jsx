import React, { useCallback, useEffect, useMemo, useState } from "react";
import axios from "axios";

const pageSizes = [10, 20, 50, 100];
const series = [
    { key: "orders_total", label: "Commandes", color: "#0284c7" },
    { key: "invoices_total", label: "Factures", color: "#047857" },
    { key: "payments_total", label: "Règlements", color: "#7c3aed" },
    { key: "credits_total", label: "Avoirs", color: "#e11d48" },
];

function localDate(date) {
    return new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
}

function initialPeriod() {
    const end = new Date();
    const start = new Date(end.getFullYear(), end.getMonth() - 11, 1);

    return { from: localDate(start), to: localDate(end) };
}

function formatNumber(value) {
    return new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 2 }).format(Number(value || 0));
}

function formatMoney(value, currency) {
    return new Intl.NumberFormat("fr-FR", { style: "currency", currency: currency || "MGA", maximumFractionDigits: 2 }).format(Number(value || 0));
}

function errorMessage(error) {
    const errors = error.response?.data?.errors;

    return errors ? Object.values(errors).flat().join(" ") : error.response?.data?.message || "Impossible de charger les rapports fournisseurs.";
}

function TrendChart({ points, currency }) {
    const width = 820;
    const height = 270;
    const padding = { top: 20, right: 24, bottom: 38, left: 88 };
    const chartWidth = width - padding.left - padding.right;
    const chartHeight = height - padding.top - padding.bottom;
    const maximum = Math.max(1, ...points.flatMap((point) => series.map((item) => Number(point[item.key] || 0))));
    const x = (index) => padding.left + (points.length < 2 ? chartWidth / 2 : index * chartWidth / (points.length - 1));
    const y = (value) => padding.top + chartHeight - (Number(value || 0) / maximum) * chartHeight;

    if (!points.length) {
        return <p className="py-12 text-center text-sm text-slate-500">Aucune opération sur cette période pour cette devise.</p>;
    }

    return <div className="overflow-x-auto">
        <svg viewBox={`0 0 ${width} ${height}`} role="img" aria-label={`Évolution des achats et règlements en ${currency}`} className="min-w-[620px] w-full">
            {[0, 0.25, 0.5, 0.75, 1].map((ratio) => <g key={ratio}>
                <line x1={padding.left} x2={width - padding.right} y1={y(maximum * ratio)} y2={y(maximum * ratio)} stroke="#e2e8f0" />
                <text x={padding.left - 10} y={y(maximum * ratio) + 4} textAnchor="end" fontSize="10" fill="#64748b">{formatNumber(maximum * ratio)}</text>
            </g>)}
            {series.map((item) => <g key={item.key}>
                <path d={points.map((point, index) => `${index === 0 ? "M" : "L"} ${x(index)} ${y(point[item.key])}`).join(" ")} fill="none" stroke={item.color} strokeWidth="2.5" strokeLinejoin="round" strokeLinecap="round" />
                {points.map((point, index) => <circle key={`${item.key}-${point.period}`} cx={x(index)} cy={y(point[item.key])} r="3" fill={item.color}><title>{point.period} · {item.label} {formatMoney(point[item.key], currency)}</title></circle>)}
            </g>)}
            {points.map((point, index) => <text key={point.period} x={x(index)} y={height - 9} textAnchor="middle" fontSize="10" fill="#64748b">{new Date(`${point.period}-01T00:00:00Z`).toLocaleDateString("fr-FR", { month: "short", year: "2-digit", timeZone: "UTC" })}</text>)}
        </svg>
        <div className="mt-3 flex flex-wrap gap-x-5 gap-y-2">{series.map((item) => <span key={item.key} className="flex items-center gap-2 text-xs text-slate-600"><i className="size-2.5 rounded-full" style={{ backgroundColor: item.color }} />{item.label}</span>)}</div>
    </div>;
}

function SummaryCard({ title, count, amount, currency, color }) {
    return <article className="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
        <p className="text-sm font-medium text-slate-500">{title}</p>
        <p className={`mt-3 text-2xl font-semibold tabular-nums ${color}`}>{formatMoney(amount, currency)}</p>
        <p className="mt-1 text-xs text-slate-500">{formatNumber(count)} document(s) validé(s) · {currency}</p>
    </article>;
}

export function SupplierReportsPage() {
    const initial = useMemo(initialPeriod, []);
    const [dateFrom, setDateFrom] = useState(initial.from);
    const [dateTo, setDateTo] = useState(initial.to);
    const [periodDraft, setPeriodDraft] = useState(initial);
    const [supplierId, setSupplierId] = useState("");
    const [search, setSearch] = useState("");
    const [perPage, setPerPage] = useState(10);
    const [page, setPage] = useState(1);
    const [chartCurrency, setChartCurrency] = useState("");
    const [report, setReport] = useState({ data: [], meta: { current_page: 1, last_page: 1, total: 0 }, summary: {}, monthly: [], suppliers: [], abilities: { export: false } });
    const [loading, setLoading] = useState(true);
    const [exporting, setExporting] = useState(false);
    const [error, setError] = useState("");

    const loadReport = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/supplier-reports", {
                params: {
                    date_from: dateFrom || undefined,
                    date_to: dateTo || undefined,
                    supplier_encrypted_id: supplierId || undefined,
                    search: search || undefined,
                    per_page: perPage,
                    page,
                },
            });
            setReport(data);
        } catch (requestError) {
            setError(errorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [dateFrom, dateTo, supplierId, search, perPage, page]);

    useEffect(() => {
        loadReport();
    }, [loadReport]);

    const summaries = Object.values(report.summary);
    const currencies = summaries.map((summary) => summary.currency);
    const selectedCurrency = currencies.includes(chartCurrency) ? chartCurrency : currencies[0] || "MGA";
    const monthlyPoints = report.monthly.filter((point) => point.currency === selectedCurrency);

    async function downloadReport() {
        setExporting(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/supplier-reports/export", {
                params: {
                    date_from: dateFrom || undefined,
                    date_to: dateTo || undefined,
                    supplier_encrypted_id: supplierId || undefined,
                    search: search || undefined,
                },
                responseType: "blob",
            });
            const blobUrl = window.URL.createObjectURL(data);
            const link = document.createElement("a");
            link.href = blobUrl;
            link.download = `rapport-fournisseurs-${dateFrom || "toutes-dates"}-${dateTo || "toutes-dates"}.csv`;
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

    function applyPeriod(event) {
        event.preventDefault();
        setDateFrom(periodDraft.from);
        setDateTo(periodDraft.to);
        setPage(1);
    }

    function clearPeriod() {
        setPeriodDraft({ from: "", to: "" });
        setDateFrom("");
        setDateTo("");
        setPage(1);
    }

    return <section className="space-y-6">
        <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div><p className="text-sm font-semibold text-emerald-800">Achats & fournisseurs</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Rapports fournisseurs</h1><p className="mt-2 text-sm text-slate-600">Suivez les commandes, factures, règlements et avoirs validés par période et par fournisseur.</p></div>
            {report.abilities.export && <button type="button" disabled={exporting || loading} onClick={downloadReport} className="rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900 disabled:cursor-not-allowed disabled:opacity-60">{exporting ? "Préparation…" : "Télécharger le CSV"}</button>}
        </header>

        <form onSubmit={applyPeriod} className="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 xl:grid-cols-[1fr_1fr_1.4fr_auto] xl:items-end">
            <label className="space-y-1.5 text-xs font-medium text-slate-600">Du<input type="date" value={periodDraft.from} onChange={(event) => setPeriodDraft((current) => ({ ...current, from: event.target.value }))} className="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal text-slate-800 outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" /></label>
            <label className="space-y-1.5 text-xs font-medium text-slate-600">Au<input type="date" value={periodDraft.to} onChange={(event) => setPeriodDraft((current) => ({ ...current, to: event.target.value }))} className="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal text-slate-800 outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" /></label>
            <label className="space-y-1.5 text-xs font-medium text-slate-600">Fournisseur<select value={supplierId} onChange={(event) => { setSupplierId(event.target.value); setPage(1); }} className="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-normal text-slate-800 outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15"><option value="">Tous les fournisseurs</option>{report.suppliers.map((supplier) => <option key={supplier.encrypted_id} value={supplier.encrypted_id}>{supplier.name} · {supplier.code}</option>)}</select></label>
            <div className="flex gap-2 sm:col-span-2 xl:col-span-1"><button type="button" onClick={clearPeriod} className="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Effacer</button><button type="submit" className="flex-1 rounded-lg bg-slate-800 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-900">Appliquer</button></div>
        </form>

        {error && <p role="alert" className="rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}

        {loading && summaries.length === 0 ? <div role="status" className="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">Chargement des rapports fournisseurs…</div> : summaries.length === 0 ? <div className="rounded-xl border border-slate-200 bg-white p-10 text-center"><p className="font-medium text-slate-800">Aucune opération validée sur cette période.</p><p className="mt-1 text-sm text-slate-500">Modifiez les dates ou le fournisseur pour consulter d’autres données.</p></div> : <>
            <div className="space-y-5">{summaries.map((summary) => <div key={summary.currency} className="space-y-3"><div className="flex items-center justify-between"><h2 className="font-semibold text-slate-900">Vue financière · {summary.currency}</h2><span className="text-xs text-slate-500">Les devises sont affichées séparément</span></div><div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <SummaryCard title="Commandes d’achat" count={summary.orders_count} amount={summary.orders_total} currency={summary.currency} color="text-sky-800" />
                <SummaryCard title="Factures fournisseurs" count={summary.invoices_count} amount={summary.invoices_total} currency={summary.currency} color="text-emerald-800" />
                <SummaryCard title="Règlements" count={summary.payments_count} amount={summary.payments_total} currency={summary.currency} color="text-violet-800" />
                <SummaryCard title="Avoirs fournisseurs" count={summary.credits_count} amount={summary.credits_total} currency={summary.currency} color="text-rose-700" />
            </div></div>)}</div>

            <section className="rounded-xl border border-slate-200 bg-white p-4 sm:p-5"><div className="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center"><div><h2 className="font-semibold text-slate-950">Évolution mensuelle</h2><p className="mt-1 text-sm text-slate-500">Montants des documents validés, selon leur date respective.</p></div><label className="text-xs font-medium text-slate-600">Devise<select value={selectedCurrency} onChange={(event) => setChartCurrency(event.target.value)} className="ml-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800">{currencies.map((currency) => <option key={currency} value={currency}>{currency}</option>)}</select></label></div><TrendChart points={monthlyPoints} currency={selectedCurrency} /></section>

            <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-4 sm:p-5"><div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"><div><h2 className="font-semibold text-slate-950">Détail par fournisseur</h2><p className="mt-1 text-sm text-slate-500">Une ligne par fournisseur et par devise.</p></div><div className="flex gap-2"><input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Rechercher un fournisseur…" aria-label="Rechercher un fournisseur" className="min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" /><select aria-label="Nombre de lignes" value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }} className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700">{pageSizes.map((size) => <option key={size} value={size}>{size} lignes</option>)}</select></div></div>
                <div className="overflow-x-auto rounded-lg border border-slate-100"><table className="w-full min-w-[1120px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-4 py-3">Fournisseur</th><th className="px-4 py-3">Devise</th><th className="px-4 py-3 text-right">Commandes</th><th className="px-4 py-3 text-right">Commandé</th><th className="px-4 py-3 text-right">Facturé</th><th className="px-4 py-3 text-right">Réglé</th><th className="px-4 py-3 text-right">Avoirs</th></tr></thead><tbody className="divide-y divide-slate-100">{loading ? <tr><td colSpan="7" className="px-4 py-10 text-center text-slate-500">Actualisation des données…</td></tr> : report.data.length === 0 ? <tr><td colSpan="7" className="px-4 py-10 text-center text-slate-500">Aucun fournisseur ne correspond aux filtres.</td></tr> : report.data.map((row) => <tr key={row.key}><td className="px-4 py-3"><p className="font-medium text-slate-900">{row.supplier_name}</p><p className="mt-0.5 text-xs text-slate-500">{row.supplier_code}</p></td><td className="px-4 py-3">{row.currency}</td><td className="px-4 py-3 text-right tabular-nums">{formatNumber(row.orders_count)} <span className="text-xs text-slate-400">· factures {formatNumber(row.invoices_count)} · paiements {formatNumber(row.payments_count)} · avoirs {formatNumber(row.credits_count)}</span></td><td className="px-4 py-3 text-right tabular-nums">{formatMoney(row.orders_total, row.currency)}</td><td className="px-4 py-3 text-right font-medium tabular-nums text-emerald-800">{formatMoney(row.invoices_total, row.currency)}</td><td className="px-4 py-3 text-right tabular-nums text-violet-800">{formatMoney(row.payments_total, row.currency)}</td><td className="px-4 py-3 text-right tabular-nums text-rose-700">{formatMoney(row.credits_total, row.currency)}</td></tr>)}</tbody></table></div>
                <div className="flex flex-col justify-between gap-3 border-t border-slate-100 pt-4 text-sm text-slate-600 sm:flex-row sm:items-center"><span>{report.meta.total} ligne(s) · page {report.meta.current_page} sur {report.meta.last_page}</span><div className="flex gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:cursor-not-allowed disabled:opacity-40">Précédent</button><button type="button" disabled={page >= report.meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:cursor-not-allowed disabled:opacity-40">Suivant</button></div></div>
            </section>
        </>}
    </section>;
}
