import React, { useCallback, useEffect, useMemo, useState } from "react";
import axios from "axios";
import { Link } from "react-router-dom";

const trendSeries = [
    { key: "orders_total", label: "Commandes", color: "#0284c7" },
    { key: "invoices_total", label: "Factures", color: "#047857" },
    { key: "payments_total", label: "Règlements", color: "#7c3aed" },
];

function localDate(date) {
    return new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
}

function initialPeriod() {
    const today = localDate(new Date());

    return { from: today, to: today };
}

function periodRange(preset, customFrom, customTo) {
    const today = new Date();
    const end = localDate(today);

    if (preset === "week") {
        const start = new Date(today);
        start.setDate(today.getDate() - ((today.getDay() + 6) % 7));

        return { from: localDate(start), to: end };
    }

    if (preset === "month") {
        return { from: localDate(new Date(today.getFullYear(), today.getMonth(), 1)), to: end };
    }

    if (preset === "custom") {
        return { from: customFrom, to: customTo };
    }

    return { from: end, to: end };
}

function formatNumber(value) {
    return new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 2 }).format(Number(value || 0));
}

function formatMoney(value, currency) {
    return new Intl.NumberFormat("fr-FR", { style: "currency", currency: currency || "MGA", maximumFractionDigits: 2 }).format(Number(value || 0));
}

function errorMessage(error) {
    const errors = error.response?.data?.errors;

    return errors ? Object.values(errors).flat().join(" ") : error.response?.data?.message || "Impossible de charger le tableau de bord des achats.";
}

function TrendChart({ points, currency }) {
    const width = 800;
    const height = 260;
    const padding = { top: 18, right: 20, bottom: 38, left: 84 };
    const chartWidth = width - padding.left - padding.right;
    const chartHeight = height - padding.top - padding.bottom;
    const maximum = Math.max(1, ...points.flatMap((point) => trendSeries.map((item) => Number(point[item.key] || 0))));
    const x = (index) => padding.left + (points.length < 2 ? chartWidth / 2 : index * chartWidth / (points.length - 1));
    const y = (value) => padding.top + chartHeight - (Number(value || 0) / maximum) * chartHeight;

    if (!points.length) {
        return <p className="py-10 text-center text-sm text-slate-500">Aucune opération sur cette période pour cette devise.</p>;
    }

    return <div className="overflow-x-auto">
        <svg viewBox={`0 0 ${width} ${height}`} role="img" aria-label={`Évolution des commandes, factures et règlements en ${currency}`} className="min-w-[560px] w-full">
            {[0, 0.25, 0.5, 0.75, 1].map((ratio) => <g key={ratio}><line x1={padding.left} x2={width - padding.right} y1={y(maximum * ratio)} y2={y(maximum * ratio)} stroke="#e2e8f0" /><text x={padding.left - 9} y={y(maximum * ratio) + 4} textAnchor="end" fontSize="10" fill="#64748b">{formatNumber(maximum * ratio)}</text></g>)}
            {trendSeries.map((item) => <g key={item.key}>
                <path d={points.map((point, index) => `${index === 0 ? "M" : "L"} ${x(index)} ${y(point[item.key])}`).join(" ")} fill="none" stroke={item.color} strokeWidth="2.5" strokeLinejoin="round" strokeLinecap="round" />
                {points.map((point, index) => <circle key={`${item.key}-${point.period}`} cx={x(index)} cy={y(point[item.key])} r="3" fill={item.color}><title>{point.period} · {item.label} {formatMoney(point[item.key], currency)}</title></circle>)}
            </g>)}
            {points.map((point, index) => <text key={point.period} x={x(index)} y={height - 8} textAnchor="middle" fontSize="10" fill="#64748b">{new Date(`${point.period}-01T00:00:00Z`).toLocaleDateString("fr-FR", { month: "short", year: "2-digit", timeZone: "UTC" })}</text>)}
        </svg>
        <div className="mt-3 flex flex-wrap gap-4">{trendSeries.map((item) => <span key={item.key} className="flex items-center gap-2 text-xs text-slate-600"><i className="size-2.5 rounded-full" style={{ backgroundColor: item.color }} />{item.label}</span>)}</div>
    </div>;
}

function statusLabel(status) {
    return { DRAFT: "Brouillon", VALIDATED: "Validé", VERIFIED: "Réceptionnée", CANCELLED: "Annulé" }[status] || status;
}

function StatusBadge({ status }) {
    const color = status === "VALIDATED" || status === "VERIFIED" ? "bg-emerald-50 text-emerald-800" : status === "CANCELLED" ? "bg-rose-50 text-rose-700" : "bg-amber-50 text-amber-800";

    return <span className={`rounded-full px-2.5 py-1 text-xs font-medium ${color}`}>{statusLabel(status)}</span>;
}

function RecentPanel({ title, link, linkLabel, rows, kind, loading }) {
    return <section className="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <header className="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-5"><div><h2 className="font-semibold text-slate-950">{title}</h2><p className="mt-1 text-xs text-slate-500">Les six derniers documents</p></div><Link to={link} className="shrink-0 text-sm font-semibold text-emerald-800 hover:text-emerald-950">{linkLabel}</Link></header>
        <div className="divide-y divide-slate-100">{loading ? <p className="px-5 py-8 text-center text-sm text-slate-500">Chargement…</p> : rows.length === 0 ? <p className="px-5 py-8 text-center text-sm text-slate-500">Aucun document à afficher.</p> : rows.map((row) => <article key={row.reference} className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-5"><div className="min-w-0"><p className="truncate text-sm font-semibold text-slate-900">{row.reference}{kind === "invoice" && row.invoice_number ? <span className="ml-2 font-normal text-slate-500">· {row.invoice_number}</span> : null}</p><p className="mt-1 truncate text-xs text-slate-500">{row.supplier_name} · {row.supplier_code} · {row.document_date || "Date inconnue"}</p></div><div className="flex items-center gap-3">{row.amount !== undefined && <span className="text-sm font-semibold tabular-nums text-slate-800">{formatMoney(row.amount, row.currency)}</span>}<StatusBadge status={row.status} /></div></article>)}</div>
    </section>;
}

export function PurchaseDashboardPage() {
    const initial = useMemo(initialPeriod, []);
    const [periodPreset, setPeriodPreset] = useState("today");
    const [periodDraft, setPeriodDraft] = useState({ preset: "today", ...initial });
    const [dateFrom, setDateFrom] = useState(initial.from);
    const [dateTo, setDateTo] = useState(initial.to);
    const [filterOpen, setFilterOpen] = useState(false);
    const [dashboard, setDashboard] = useState({ workflow: {}, financial_summary: {}, monthly_trend: [], overdue_balances: [], recent_orders: [], recent_receipts: [], recent_invoices: [] });
    const [chartCurrency, setChartCurrency] = useState("");
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    const loadDashboard = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/purchase-dashboard", { params: { date_from: dateFrom, date_to: dateTo } });
            setDashboard(data);
        } catch (requestError) {
            setError(errorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [dateFrom, dateTo]);

    useEffect(() => {
        loadDashboard();
    }, [loadDashboard]);

    const summaries = Object.values(dashboard.financial_summary);
    const currencies = summaries.map((summary) => summary.currency);
    const selectedCurrency = currencies.includes(chartCurrency) ? chartCurrency : currencies[0] || "MGA";
    const trendPoints = dashboard.monthly_trend.filter((point) => point.currency === selectedCurrency);
    const workflowCards = [
        { key: "pending_orders", label: "Commandes à valider", to: "/admin/purchases/orders", color: "text-amber-800", background: "bg-amber-50" },
        { key: "pending_receipts", label: "Réceptions à vérifier", to: "/admin/purchases/receipts", color: "text-sky-800", background: "bg-sky-50" },
        { key: "pending_invoices", label: "Factures brouillon", to: "/admin/purchases/invoices", color: "text-violet-800", background: "bg-violet-50" },
        { key: "pending_payments", label: "Règlements brouillon", to: "/admin/purchases/payments", color: "text-emerald-800", background: "bg-emerald-50" },
        { key: "pending_returns", label: "Retours à vérifier", to: "/admin/purchases/returns", color: "text-orange-800", background: "bg-orange-50" },
        { key: "pending_credit_notes", label: "Avoirs brouillon", to: "/admin/purchases/credit-notes", color: "text-rose-800", background: "bg-rose-50" },
    ];

    function openFilter() {
        setPeriodDraft({ preset: periodPreset, from: dateFrom, to: dateTo });
        setFilterOpen(true);
    }

    function choosePreset(preset) {
        setPeriodDraft((current) => ({
            ...current,
            preset,
            ...(preset === "custom" ? {} : periodRange(preset)),
        }));
    }

    function applyPeriod(event) {
        event.preventDefault();
        const range = periodRange(periodDraft.preset, periodDraft.from, periodDraft.to);

        setPeriodPreset(periodDraft.preset);
        setDateFrom(range.from);
        setDateTo(range.to);
        setFilterOpen(false);
    }

    function clearPeriod() {
        setPeriodDraft({ preset: "today", ...initial });
        setPeriodPreset("today");
        setDateFrom(initial.from);
        setDateTo(initial.to);
        setFilterOpen(false);
    }

    return <section className="space-y-6">
        <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div><p className="text-sm font-semibold text-emerald-800">Achats & fournisseurs</p><h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Tableau de bord</h1><p className="mt-2 text-sm text-slate-600">Visualisez les opérations d’approvisionnement, les validations en attente et les soldes fournisseurs.</p></div>
            <div className="flex flex-wrap gap-2">
                <button type="button" onClick={openFilter} className="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.7" className="size-4" aria-hidden="true"><path strokeLinecap="round" strokeLinejoin="round" d="M3 5h14M5.5 10h9M8 15h4" /></svg>
                    Filtre
                </button>
                <Link to="/admin/purchases/orders/new" className="inline-flex items-center justify-center rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900">Nouvel approvisionnement</Link>
            </div>
        </header>

        {filterOpen && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" onMouseDown={(event) => { if (event.target === event.currentTarget) setFilterOpen(false); }}>
            <section role="dialog" aria-modal="true" aria-labelledby="purchase-dashboard-filter-title" className="w-full max-w-lg rounded-2xl bg-white p-5 shadow-2xl sm:p-6">
                <header className="flex items-start justify-between gap-4"><div><h2 id="purchase-dashboard-filter-title" className="text-lg font-semibold text-slate-950">Filtrer le tableau de bord</h2><p className="mt-1 text-sm text-slate-500">Choisissez la période des indicateurs financiers.</p></div><button type="button" aria-label="Fermer" onClick={() => setFilterOpen(false)} className="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.8" className="size-5" aria-hidden="true"><path strokeLinecap="round" d="m5 5 10 10M15 5 5 15" /></svg></button></header>
                <form onSubmit={applyPeriod} className="mt-5 space-y-5">
                    <fieldset className="grid grid-cols-2 gap-2">
                        <legend className="mb-2 text-sm font-medium text-slate-700">Période</legend>
                        {[{ value: "today", label: "Aujourd’hui" }, { value: "week", label: "Cette semaine" }, { value: "month", label: "Mois" }, { value: "custom", label: "Personnalisé" }].map((option) => <button key={option.value} type="button" aria-pressed={periodDraft.preset === option.value} onClick={() => choosePreset(option.value)} className={`rounded-lg border px-3 py-2.5 text-sm font-medium transition ${periodDraft.preset === option.value ? "border-emerald-700 bg-emerald-50 text-emerald-900" : "border-slate-200 text-slate-700 hover:bg-slate-50"}`}>{option.label}</button>)}
                    </fieldset>
                    {periodDraft.preset === "custom" && <div className="grid gap-3 sm:grid-cols-2">
                        <label className="space-y-1.5 text-sm font-medium text-slate-700">Du<input required type="date" max={periodDraft.to || undefined} value={periodDraft.from} onChange={(event) => setPeriodDraft((current) => ({ ...current, from: event.target.value }))} className="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" /></label>
                        <label className="space-y-1.5 text-sm font-medium text-slate-700">Au<input required type="date" min={periodDraft.from || undefined} value={periodDraft.to} onChange={(event) => setPeriodDraft((current) => ({ ...current, to: event.target.value }))} className="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" /></label>
                    </div>}
                    <div className="flex flex-col-reverse justify-between gap-2 border-t border-slate-100 pt-4 sm:flex-row"><button type="button" onClick={clearPeriod} className="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Réinitialiser à aujourd’hui</button><div className="flex justify-end gap-2"><button type="button" onClick={() => setFilterOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Annuler</button><button type="submit" className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">Filtrer</button></div></div>
                </form>
            </section>
        </div>}

        {error && <p role="alert" className="rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}

        <section className="space-y-3"><div className="flex items-center justify-between"><h2 className="font-semibold text-slate-950">À traiter</h2><span className="text-xs text-slate-500">Documents en brouillon ou en attente de vérification</span></div><div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <article className="rounded-xl border border-slate-200 bg-white p-4"><p className="text-sm font-medium text-slate-500">Fournisseurs actifs</p><p className="mt-2 text-3xl font-semibold tabular-nums text-slate-950">{loading ? "—" : formatNumber(dashboard.workflow.active_suppliers)}</p><Link to="/admin/purchases/suppliers" className="mt-3 inline-block text-sm font-semibold text-emerald-800 hover:underline">Voir les fournisseurs</Link></article>
            {workflowCards.map((card) => <Link key={card.key} to={card.to} className="rounded-xl border border-slate-200 bg-white p-4 transition hover:border-slate-300 hover:shadow-sm"><span className={`inline-flex rounded-lg px-2.5 py-1 text-xs font-semibold ${card.background} ${card.color}`}>À traiter</span><p className="mt-3 text-sm font-medium text-slate-500">{card.label}</p><p className={`mt-1 text-3xl font-semibold tabular-nums ${card.color}`}>{loading ? "—" : formatNumber(dashboard.workflow[card.key])}</p><span className="mt-2 inline-block text-xs font-semibold text-slate-500">Ouvrir la rubrique →</span></Link>)}
        </div></section>

        <section className="space-y-3"><div><h2 className="font-semibold text-slate-950">Activité financière · par devise</h2><p className="mt-1 text-sm text-slate-500">Opérations validées du {dateFrom || "début"} au {dateTo || "aujourd’hui"}.</p></div>{summaries.length === 0 ? <div className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">{loading ? "Chargement des montants…" : "Aucun document validé sur cette période."}</div> : summaries.map((summary) => <article key={summary.currency} className="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 xl:grid-cols-4"><div className="sm:col-span-2 xl:col-span-4"><h3 className="text-sm font-semibold text-slate-700">Devise {summary.currency}</h3></div><Metric title="Commandes" count={summary.orders_count} amount={summary.orders_total} currency={summary.currency} color="text-sky-800" /><Metric title="Factures" count={summary.invoices_count} amount={summary.invoices_total} currency={summary.currency} color="text-emerald-800" /><Metric title="Règlements" count={summary.payments_count} amount={summary.payments_total} currency={summary.currency} color="text-violet-800" /><Metric title="Avoirs" count={summary.credits_count} amount={summary.credits_total} currency={summary.currency} color="text-rose-700" /></article>)}</section>

        <div className="grid gap-5 xl:grid-cols-[minmax(0,1.6fr)_minmax(280px,0.8fr)]">
            <section className="rounded-xl border border-slate-200 bg-white p-4 sm:p-5"><div className="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center"><div><h2 className="font-semibold text-slate-950">Évolution des achats</h2><p className="mt-1 text-sm text-slate-500">Commandes, factures et règlements validés par mois.</p></div>{currencies.length > 0 && <label className="text-xs font-medium text-slate-600">Devise<select value={selectedCurrency} onChange={(event) => setChartCurrency(event.target.value)} className="ml-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800">{currencies.map((currency) => <option key={currency} value={currency}>{currency}</option>)}</select></label>}</div><TrendChart points={trendPoints} currency={selectedCurrency} /></section>
            <section className="rounded-xl border border-slate-200 bg-white p-4 sm:p-5"><div className="mb-4"><h2 className="font-semibold text-slate-950">Factures échues</h2><p className="mt-1 text-sm text-slate-500">Soldes restants des factures validées dépassant la date d’échéance.</p></div>{dashboard.overdue_balances.length === 0 ? <p className="py-8 text-center text-sm text-emerald-800">Aucune facture échue impayée.</p> : <div className="space-y-3">{dashboard.overdue_balances.map((balance) => <div key={balance.currency} className="flex items-center justify-between gap-3 rounded-lg bg-rose-50 px-3 py-3"><div><p className="text-sm font-semibold text-rose-900">{formatMoney(balance.outstanding_total, balance.currency)}</p><p className="mt-1 text-xs text-rose-700">{formatNumber(balance.invoice_count)} facture(s) · {balance.currency}</p></div><Link to="/admin/purchases/invoices" className="text-xs font-semibold text-rose-800 hover:underline">Voir</Link></div>)}</div>}</section>
        </div>

        <div className="grid gap-5 xl:grid-cols-2">
            <RecentPanel title="Commandes récentes" link="/admin/purchases/orders" linkLabel="Toutes les commandes" rows={dashboard.recent_orders} kind="order" loading={loading} />
            <RecentPanel title="Réceptions récentes" link="/admin/purchases/receipts" linkLabel="Toutes les réceptions" rows={dashboard.recent_receipts} kind="receipt" loading={loading} />
            <div className="xl:col-span-2"><RecentPanel title="Factures récentes" link="/admin/purchases/invoices" linkLabel="Toutes les factures" rows={dashboard.recent_invoices} kind="invoice" loading={loading} /></div>
        </div>
    </section>;
}

function Metric({ title, count, amount, currency, color }) {
    return <div className="rounded-lg bg-slate-50 px-3 py-3"><p className="text-xs font-medium text-slate-500">{title}</p><p className={`mt-1 text-lg font-semibold tabular-nums ${color}`}>{formatMoney(amount, currency)}</p><p className="mt-1 text-xs text-slate-500">{formatNumber(count)} document(s)</p></div>;
}
