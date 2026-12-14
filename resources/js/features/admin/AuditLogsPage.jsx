import React, { useEffect, useState } from "react";
import axios from "axios";

const initialFilters = { search: "", color: "", date_from: "", date_to: "" };
const colorLabels = { success: "Réussite", primary: "Action", info: "Information", warning: "Avertissement", danger: "Erreur" };

export function AuditLogsPage() {
    const [logs, setLogs] = useState([]);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [filters, setFilters] = useState(initialFilters);
    const [appliedFilters, setAppliedFilters] = useState(initialFilters);
    const [perPage, setPerPage] = useState(10);
    const [page, setPage] = useState(1);
    const [selectedLog, setSelectedLog] = useState(null);
    const [dateFilterOpen, setDateFilterOpen] = useState(false);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    useEffect(() => {
        let active = true;
        setLoading(true);
        axios.get("/api/admin/audit-logs", { params: { ...appliedFilters, per_page: perPage, page } })
            .then(({ data }) => {
                if (active) {
                    setLogs(data.data ?? []);
                    setMeta(data.meta ?? { current_page: 1, last_page: 1, total: 0 });
                    setError("");
                }
            })
            .catch((requestError) => {
                if (active) setError(requestError.response?.status === 403 ? "Vous n’avez pas l’autorisation de consulter ce journal." : "Impossible de charger le journal d’activité.");
            })
            .finally(() => { if (active) setLoading(false); });
        return () => { active = false; };
    }, [appliedFilters, perPage, page]);

    useEffect(() => {
        const timeoutId = window.setTimeout(() => {
            setAppliedFilters((current) => current.search === filters.search ? current : { ...current, search: filters.search });
            setPage(1);
        }, 350);

        return () => window.clearTimeout(timeoutId);
    }, [filters.search]);

    function resetFilters() {
        setFilters(initialFilters);
        setAppliedFilters(initialFilters);
        setPage(1);
    }

    const dateFormatter = new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeStyle: "medium" });

    return (
        <section className="w-full space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="mt-1 text-2xl font-bold text-slate-950">Journal d’activité</h1>
                    <p className="mt-2 text-sm text-slate-600">Consultez les opérations réalisées dans l’espace d’administration.</p>
                </div>
                <button type="button" onClick={() => setDateFilterOpen(true)} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">Filtre</button>
            </div>

            <form onSubmit={(event) => event.preventDefault()} className="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <input aria-label="Rechercher" placeholder="Rechercher une action, un utilisateur…" value={filters.search} onChange={(event) => setFilters((current) => ({ ...current, search: event.target.value }))} className="min-w-[220px] flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                <label className="flex items-center gap-2 text-sm text-slate-600">Lignes
                    <select value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }} className="rounded-lg border border-slate-300 px-2 py-2">
                        {[10, 20, 50, 100].map((count) => <option key={count} value={count}>{count}</option>)}
                    </select>
                </label>
                <button type="button" onClick={resetFilters} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Réinitialiser</button>
            </form>

            {error && <p role="alert" className="rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-700">{error}</p>}
            {dateFilterOpen && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setDateFilterOpen(false); }}><section role="dialog" aria-modal="true" aria-labelledby="audit-date-filter-title" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"><div className="flex items-start justify-between"><div><h2 id="audit-date-filter-title" className="text-xl font-semibold text-slate-950">Filtres du journal</h2><p className="mt-1 text-sm text-slate-500">Choisissez un résultat et une période.</p></div><button type="button" onClick={() => setDateFilterOpen(false)} aria-label="Fermer" className="text-xl text-slate-400 hover:text-slate-700">×</button></div><div className="mt-5 space-y-4"><label className="block space-y-1.5 text-sm font-medium text-slate-700">Type de résultat<select aria-label="Type de résultat" value={filters.color} onChange={(event) => setFilters((current) => ({ ...current, color: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2"><option value="">Tous les résultats</option>{Object.entries(colorLabels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select></label><label className="block space-y-1.5 text-sm font-medium text-slate-700">Date de début<input type="date" value={filters.date_from} onChange={(event) => setFilters((current) => ({ ...current, date_from: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="block space-y-1.5 text-sm font-medium text-slate-700">Date de fin<input type="date" value={filters.date_to} onChange={(event) => setFilters((current) => ({ ...current, date_to: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label></div><div className="mt-6 flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" onClick={() => { setFilters((current) => ({ ...current, color: "", date_from: "", date_to: "" })); setAppliedFilters((current) => ({ ...current, color: "", date_from: "", date_to: "" })); setPage(1); setDateFilterOpen(false); }} className="mr-auto rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Effacer les filtres</button><button type="button" onClick={() => setDateFilterOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="button" onClick={() => { setAppliedFilters({ ...filters }); setPage(1); setDateFilterOpen(false); }} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">Appliquer</button></div></section></div>}
            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Date</th><th className="px-5 py-3">Utilisateur</th><th className="px-5 py-3">Action</th><th className="px-5 py-3">Élément</th><th className="px-5 py-3">Résultat</th><th className="px-5 py-3">Message</th><th className="px-5 py-3 text-right">Détails</th></tr></thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? <tr><td colSpan="7" className="px-5 py-10 text-center text-slate-500">Chargement du journal…</td></tr> : logs.length === 0 ? <tr><td colSpan="7" className="px-5 py-10 text-center text-slate-500">Aucune activité trouvée.</td></tr> : logs.map((log) => <tr key={log.encrypted_id} className="hover:bg-slate-50"><td className="whitespace-nowrap px-5 py-4 text-slate-600">{log.created_at ? dateFormatter.format(new Date(log.created_at)) : "—"}</td><td className="px-5 py-4"><span className="font-medium text-slate-800">{log.user?.name ?? "Système"}</span><span className="block text-xs text-slate-500">{log.user?.matricule ?? ""}</span></td><td className="px-5 py-4 font-medium text-slate-800">{log.action}</td><td className="px-5 py-4 text-slate-600">{log.entity_type ?? "—"}</td><td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${log.color === "success" ? "bg-emerald-50 text-emerald-700" : log.color === "danger" ? "bg-rose-50 text-rose-700" : log.color === "warning" ? "bg-amber-50 text-amber-700" : "bg-sky-50 text-sky-700"}`}>{colorLabels[log.color] ?? log.color}{log.status_code ? ` · ${log.status_code}` : ""}</span></td><td className="max-w-xs truncate px-5 py-4 text-slate-600">{log.message ?? "—"}</td><td className="px-5 py-4 text-right"><button type="button" onClick={() => setSelectedLog(log)} className="rounded-md px-2 py-1 font-semibold text-emerald-700 hover:bg-emerald-50">Détails</button></td></tr>)}
                        </tbody>
                    </table>
                </div>
                <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600"><span>{meta.total} activité(s) · page {meta.current_page} sur {meta.last_page}</span><div className="flex gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div></div>
            </div>

            {selectedLog && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setSelectedLog(null); }}><section role="dialog" aria-modal="true" aria-labelledby="audit-detail-title" className="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl"><div className="flex items-start justify-between gap-4"><div><h2 id="audit-detail-title" className="text-xl font-semibold text-slate-950">Détail de l’activité</h2><p className="mt-1 text-sm text-slate-500">{selectedLog.created_at ? dateFormatter.format(new Date(selectedLog.created_at)) : "Date inconnue"}</p></div><button type="button" onClick={() => setSelectedLog(null)} aria-label="Fermer" className="text-xl text-slate-400 hover:text-slate-700">×</button></div><dl className="mt-6 grid gap-4 sm:grid-cols-2">{[["Utilisateur", selectedLog.user ? `${selectedLog.user.name} (${selectedLog.user.matricule})` : "Système"], ["Action", selectedLog.action], ["Élément", selectedLog.entity_type ?? "—"], ["Requête", `${selectedLog.method ?? "—"} ${selectedLog.route ?? ""}`], ["Code HTTP", selectedLog.status_code ?? "—"], ["Message", selectedLog.message ?? "—"]].map(([label, value]) => <div key={label}><dt className="text-xs font-semibold uppercase tracking-wide text-slate-500">{label}</dt><dd className="mt-1 break-words text-sm text-slate-800">{value}</dd></div>)}</dl><div className="mt-5"><h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">Métadonnées</h3><pre className="mt-2 max-h-64 overflow-auto rounded-xl bg-slate-950 p-4 text-xs text-slate-100">{JSON.stringify(selectedLog.metadata ?? {}, null, 2)}</pre></div><div className="mt-5 flex justify-end"><button type="button" onClick={() => setSelectedLog(null)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Fermer</button></div></section></div>}
        </section>
    );
}
