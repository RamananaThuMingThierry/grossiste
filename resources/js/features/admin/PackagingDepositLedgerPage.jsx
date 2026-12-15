import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";

const dateTimeFormatter = new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeStyle: "short" });

function errorMessage(error) {
    const errors = error.response?.data?.errors;

    return errors ? Object.values(errors).flat().join(" ") : error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

export function PackagingDepositLedgerPage() {
    const [ledgers, setLedgers] = useState([]);
    const [packagings, setPackagings] = useState([]);
    const [currency, setCurrency] = useState("MGA");
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [packagingEncryptedId, setPackagingEncryptedId] = useState("");
    const [dateFrom, setDateFrom] = useState("");
    const [dateTo, setDateTo] = useState("");
    const [filterOpen, setFilterOpen] = useState(false);
    const [filterDraft, setFilterDraft] = useState({ dateFrom: "", dateTo: "" });
    const [perPage, setPerPage] = useState(10);
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    const loadLedgers = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/packaging-deposit-ledgers", {
                params: {
                    search: search || undefined,
                    packaging_encrypted_id: packagingEncryptedId || undefined,
                    date_from: dateFrom || undefined,
                    date_to: dateTo || undefined,
                    per_page: perPage,
                    page,
                },
            });

            setLedgers(data.data);
            setPackagings(data.packagings);
            setCurrency(data.currency || "MGA");
            setMeta(data.meta);
        } catch (requestError) {
            setError(errorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [dateFrom, dateTo, page, packagingEncryptedId, perPage, search]);

    useEffect(() => {
        loadLedgers();
    }, [loadLedgers]);

    function openFilters() {
        setFilterDraft({ dateFrom, dateTo });
        setFilterOpen(true);
    }

    function applyFilters(event) {
        event.preventDefault();
        setDateFrom(filterDraft.dateFrom);
        setDateTo(filterDraft.dateTo);
        setPage(1);
        setFilterOpen(false);
    }

    function clearFilters() {
        setFilterDraft({ dateFrom: "", dateTo: "" });
        setDateFrom("");
        setDateTo("");
        setPage(1);
        setFilterOpen(false);
    }

    return (
        <section className="space-y-6">
            <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Registre des consignes</h1>
                    <p className="mt-2 text-sm text-slate-600">Historique des montants de consigne, de leurs changements et de leurs motifs.</p>
                </div>
                <div className="flex items-center gap-3">
                    <p className="text-sm text-slate-500">{meta.total} changement(s)</p>
                    <button type="button" onClick={openFilters} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">Période</button>
                </div>
            </div>

            <div className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center">
                <input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Emballage, code, auteur ou motif…" aria-label="Rechercher dans le registre" className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" />
                <select aria-label="Filtrer par emballage" value={packagingEncryptedId} onChange={(event) => { setPackagingEncryptedId(event.target.value); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                    <option value="">Tous les emballages</option>
                    {packagings.map((packaging) => <option key={packaging.encrypted_id} value={packaging.encrypted_id}>{packaging.name}</option>)}
                </select>
                <select aria-label="Nombre de lignes" value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                    {[10, 20, 50, 100].map((count) => <option key={count} value={count}>{count} lignes</option>)}
                </select>
            </div>

            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[1000px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr><th className="px-5 py-3">Date d’effet</th><th className="px-5 py-3">Emballage</th><th className="px-5 py-3 text-right">Ancienne consigne</th><th className="px-5 py-3 text-right">Nouvelle consigne</th><th className="px-5 py-3 text-right">Écart</th><th className="px-5 py-3">Motif</th><th className="px-5 py-3">Modifié par</th></tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? <tr><td colSpan="7" className="px-5 py-12 text-center text-slate-500">Chargement du registre…</td></tr>
                                : ledgers.length === 0 ? <tr><td colSpan="7" className="px-5 py-12 text-center text-slate-500">Aucun changement de consigne trouvé.</td></tr>
                                    : ledgers.map((ledger) => {
                                        const difference = Number(ledger.change_amount);

                                        return <tr key={ledger.encrypted_id}>
                                            <td className="px-5 py-4 text-slate-700">{ledger.effective_at ? dateTimeFormatter.format(new Date(ledger.effective_at)) : "—"}</td>
                                            <td className="px-5 py-4"><p className="font-medium text-slate-900">{ledger.packaging.name}</p><p className="mt-1 text-xs text-slate-500">{ledger.packaging.code ?? "—"}{ledger.packaging.size ? ` · ${ledger.packaging.size}` : ""}</p></td>
                                            <td className="px-5 py-4 text-right tabular-nums text-slate-700">{new Intl.NumberFormat("fr-FR", { style: "currency", currency }).format(Number(ledger.previous_amount))}</td>
                                            <td className="px-5 py-4 text-right tabular-nums font-medium text-slate-900">{new Intl.NumberFormat("fr-FR", { style: "currency", currency }).format(Number(ledger.new_amount))}</td>
                                            <td className={`px-5 py-4 text-right tabular-nums font-semibold ${difference > 0 ? "text-rose-700" : difference < 0 ? "text-emerald-700" : "text-slate-500"}`}>{difference > 0 ? "+" : ""}{new Intl.NumberFormat("fr-FR", { style: "currency", currency }).format(difference)}</td>
                                            <td className="max-w-xs px-5 py-4 text-slate-600">{ledger.reason || "—"}</td>
                                            <td className="px-5 py-4 text-slate-600">{ledger.changed_by}</td>
                                        </tr>;
                                    })}
                        </tbody>
                    </table>
                </div>
                <div className="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600">
                    <span>Page {meta.current_page} sur {meta.last_page}</span>
                    <div className="flex gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div>
                </div>
            </div>

            {filterOpen && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setFilterOpen(false); }}>
                <section role="dialog" aria-modal="true" aria-labelledby="deposit-ledger-filter-title" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                    <h2 id="deposit-ledger-filter-title" className="text-xl font-semibold text-slate-950">Filtrer par période</h2>
                    <form onSubmit={applyFilters} className="mt-5 space-y-4">
                        <label className="block space-y-1.5 text-sm font-medium text-slate-700">Date de début<input type="date" value={filterDraft.dateFrom} onChange={(event) => setFilterDraft((current) => ({ ...current, dateFrom: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal" /></label>
                        <label className="block space-y-1.5 text-sm font-medium text-slate-700">Date de fin<input type="date" value={filterDraft.dateTo} onChange={(event) => setFilterDraft((current) => ({ ...current, dateTo: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal" /></label>
                        <div className="flex justify-end gap-2 border-t border-slate-100 pt-4">
                            <button type="button" onClick={clearFilters} className="mr-auto rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Effacer</button>
                            <button type="button" onClick={() => setFilterOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button>
                            <button type="submit" className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white">Appliquer</button>
                        </div>
                    </form>
                </section>
            </div>}
        </section>
    );
}
