import React, { useEffect, useState } from "react";
import axios from "axios";
import { FullStockAdjustmentDialog } from "./FullStockAdjustmentDialog";
import { ProductDateFilterDialog } from "./ProductDateFilterDialog";
import { formatStockDate, StockOperationStatus } from "./ProductStockInventoryDialog";
import { requestErrorMessage } from "./requestErrorMessage";

const endpoint = "/api/admin/categories/products/adjustments/full";
const sizes = [10, 20, 50];
const buttonClass = "rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:opacity-40";
const fieldClass = "block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900";

export function StockAdjustmentsPage() {
    const [query, setQuery] = useState({ page: 1, perPage: 10, search: "", filters: {} });
    const [response, setResponse] = useState(null);
    const [filterOpen, setFilterOpen] = useState(false);
    const [dialog, setDialog] = useState(null);
    const loaded = response?.query === query;
    const error = loaded ? response.error : "";
    const { data: adjustments = [], meta } = loaded && !error ? response.data ?? {} : {};
    const filterOptions = response?.data?.filter_options;

    useEffect(() => {
        const controller = new AbortController();
        const timer = window.setTimeout(() => axios.get(endpoint, {
            params: { ...query.filters, page: query.page, per_page: query.perPage, search: query.search.trim() || undefined }, signal: controller.signal,
        }).then(({ data }) => {
            if (!controller.signal.aborted) setResponse({ query, data });
        }).catch((requestError) => {
            if (!controller.signal.aborted) setResponse((previous) => ({ query, data: previous?.data, error: requestErrorMessage(requestError, "Impossible de charger les ajustements.") }));
        }), 250);
        return () => { window.clearTimeout(timer); controller.abort(); };
    }, [query]);

    function update(changes) { setQuery((current) => ({ ...current, ...changes, page: 1 })); }
    function refresh() { setQuery((current) => ({ ...current })); }

    return <section className="space-y-6">
        <div className="flex flex-wrap items-center justify-between gap-3"><div><h1 className="text-2xl font-semibold tracking-tight text-slate-950">Ajustements</h1><p className="mt-1 text-sm text-slate-600">Créez et gérez un dossier d’ajustement pour un ou plusieurs produits.</p></div>
            {response?.data && <button type="button" onClick={() => setDialog({ create: true })} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">Nouvel ajustement groupé</button>}</div>
        <div className="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4">
            <input type="search" aria-label="Rechercher un ajustement" placeholder="Référence, motif ou produit…" value={query.search} onChange={(event) => update({ search: event.target.value })} className="min-w-0 flex-1 basis-full rounded-lg border border-slate-300 px-3 py-2 text-sm sm:basis-64" />
            <select aria-label="Nombre de lignes par page" value={query.perPage} onChange={(event) => update({ perPage: Number(event.target.value) })} className="rounded-lg border border-slate-300 px-3 py-2 text-sm">{sizes.map((size) => <option key={size} value={size}>{size} lignes</option>)}</select>
            <button type="button" onClick={() => setFilterOpen(true)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Filtres</button>
        </div>
        {error && <div className="flex items-center gap-3 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"><p role="alert">{error}</p><button type="button" onClick={refresh} className="font-semibold">Réessayer</button></div>}
        <div className="overflow-hidden rounded-xl border border-slate-200 bg-white"><div className="overflow-x-auto"><table aria-label="Ajustements groupés de stock" className="w-full min-w-[680px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr>{["Dossier", "Entrepôt", "Date", "Produits", "Statut", "Action"].map((label) => <th key={label} className="px-4 py-3">{label}</th>)}</tr></thead><tbody className="divide-y divide-slate-100 text-slate-700">
            {adjustments.length === 0 ? <tr><td colSpan={6} className="px-5 py-10 text-center text-slate-500">{loaded ? "Aucun ajustement groupé trouvé." : <span role="status">Chargement des ajustements…</span>}</td></tr> : adjustments.map((item) => <tr key={item.reference} className="hover:bg-slate-50"><th scope="row" className="px-4 py-3 font-semibold text-slate-950">{item.reference}<div className="mt-1 font-normal text-slate-600">{item.reason}</div></th><td className="px-4 py-3">{item.warehouse?.name ?? "—"}</td><td className="px-4 py-3 whitespace-nowrap"><time dateTime={item.adjustment_date}>{formatStockDate(item.adjustment_date)}</time></td><td className="px-4 py-3">{item.items_count}</td><td className="px-4 py-3"><StockOperationStatus status={item.status} label={item.status_label} /></td><td className="px-4 py-3"><button type="button" onClick={() => setDialog({ adjustmentId: item.adjustment_encrypted_id })} className="rounded-md px-2 py-1 font-semibold text-emerald-800 hover:bg-emerald-50">Ouvrir</button></td></tr>)}</tbody></table></div>
            {meta && <nav aria-label="Pagination des ajustements" className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600"><span>{new Intl.NumberFormat("fr-FR").format(meta.total)} dossier{meta.total > 1 ? "s" : ""} · Page {meta.current_page} sur {meta.last_page}</span><div className="flex gap-2"><button type="button" disabled={meta.current_page <= 1} onClick={() => setQuery((current) => ({ ...current, page: meta.current_page - 1 }))} className={buttonClass}>Précédent</button><button type="button" disabled={meta.current_page >= meta.last_page} onClick={() => setQuery((current) => ({ ...current, page: meta.current_page + 1 }))} className={buttonClass}>Suivant</button></div></nav>}
        </div>
        {filterOpen && <ProductDateFilterDialog title="Filtrer les ajustements" dateLabel="Date d’ajustement" filters={query.filters} onClose={() => setFilterOpen(false)} onApply={(filters) => { update({ filters: Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== "")) }); setFilterOpen(false); }}><div className="grid gap-3"><label className="grid gap-1.5 text-sm text-slate-700">Entrepôt<select name="warehouse_code" defaultValue={query.filters.warehouse_code ?? ""} className={fieldClass}><option value="">Tous les entrepôts</option>{filterOptions?.warehouses.map((warehouse) => <option key={warehouse.code} value={warehouse.code}>{warehouse.name} ({warehouse.code})</option>)}</select></label><label className="grid gap-1.5 text-sm text-slate-700">Statut<select name="status" defaultValue={query.filters.status ?? ""} className={fieldClass}><option value="">Tous les statuts</option>{["DRAFT", "PENDING_VALIDATION", "VALIDATED", "CANCELLED"].map((status) => <option key={status} value={status}>{status}</option>)}</select></label></div></ProductDateFilterDialog>}
        {dialog && <FullStockAdjustmentDialog key={dialog.adjustmentId ?? "create"} adjustmentId={dialog.adjustmentId} warehouses={response?.data?.creation_warehouses ?? []} onClose={() => setDialog(null)} onSaved={refresh} />}
    </section>;
}
