import React, { useCallback, useEffect, useMemo, useState } from "react";
import axios from "axios";

const emptyForm = { currency: "MGA", name: "", value: "", type: "BANKNOTE", is_active: true, sort_order: 0 };
const typeLabels = { BANKNOTE: "Billet", COIN: "Pièce" };

function getRequestError(error) {
    return Object.values(error.response?.data?.errors ?? {}).flat().join(" ") || error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

function formatValue(value) {
    return Number(value).toLocaleString("fr-FR", { minimumFractionDigits: 0, maximumFractionDigits: 2 });
}

export function CashDenominationsPage() {
    const [denominations, setDenominations] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [search, setSearch] = useState("");
    const [currencyFilter, setCurrencyFilter] = useState("");
    const [typeFilter, setTypeFilter] = useState("");
    const [activeFilter, setActiveFilter] = useState("");
    const [form, setForm] = useState(emptyForm);
    const [editing, setEditing] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [modalOpen, setModalOpen] = useState(false);
    const [saving, setSaving] = useState(false);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    const currencies = useMemo(() => [...new Set(denominations.map((item) => item.currency))].sort(), [denominations]);
    const filteredDenominations = useMemo(() => {
        const query = search.trim().toLocaleLowerCase();

        return denominations.filter((item) => {
            const matchesSearch = `${item.name} ${item.currency} ${item.value}`.toLocaleLowerCase().includes(query);
            return matchesSearch
                && (!currencyFilter || item.currency === currencyFilter)
                && (!typeFilter || item.type === typeFilter)
                && (activeFilter === "" || String(item.is_active) === activeFilter);
        });
    }, [activeFilter, currencyFilter, denominations, search, typeFilter]);

    const loadDenominations = useCallback(async () => {
        setLoading(true);
        setError("");
        try {
            const { data } = await axios.get("/api/admin/cash/denominations");
            setDenominations(data.cash_denominations);
            setAbilities(data.abilities);
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => { loadDenominations(); }, [loadDenominations]);

    function openCreateModal() {
        setEditing(null);
        setForm({ ...emptyForm, sort_order: denominations.length * 10 });
        setModalOpen(true);
        setError("");
    }

    function openEditModal(denomination) {
        setEditing(denomination);
        setForm({ currency: denomination.currency, name: denomination.name, value: denomination.value, type: denomination.type, is_active: denomination.is_active, sort_order: denomination.sort_order });
        setModalOpen(true);
        setError("");
    }

    async function submitForm(event) {
        event.preventDefault();
        setSaving(true);
        setError("");
        try {
            const payload = { ...form, currency: form.currency.trim().toUpperCase(), value: Number(form.value), sort_order: Number(form.sort_order) };
            if (editing) {
                await axios.put("/api/admin/cash/denominations", { ...payload, encrypted_id: editing.encrypted_id });
            } else {
                await axios.post("/api/admin/cash/denominations", payload);
            }
            setModalOpen(false);
            await loadDenominations();
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setSaving(false);
        }
    }

    async function deleteDenomination() {
        if (!deleteTarget) return;
        setSaving(true);
        setError("");
        try {
            await axios.delete("/api/admin/cash/denominations", { data: { encrypted_id: deleteTarget.encrypted_id } });
            setDeleteTarget(null);
            await loadDenominations();
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setSaving(false);
        }
    }

    return (
        <section className="space-y-6">
            <header className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Dénominations monétaires</h1>
                    <p className="mt-2 text-sm text-slate-600">Gérez les billets et pièces proposés lors du comptage des caisses.</p>
                </div>
                {abilities.create && <button type="button" onClick={openCreateModal} className="h-11 rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white hover:bg-emerald-900">Nouvelle dénomination</button>}
            </header>

            {error && !modalOpen && !deleteTarget && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}

            <div className="flex flex-wrap gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <input aria-label="Rechercher une dénomination" placeholder="Nom ou devise" value={search} onChange={(event) => setSearch(event.target.value)} className="h-10 min-w-56 flex-1 rounded-lg border border-slate-300 px-3 text-sm" />
                <select aria-label="Filtrer par devise" value={currencyFilter} onChange={(event) => setCurrencyFilter(event.target.value)} className="h-10 rounded-lg border border-slate-300 px-3 text-sm"><option value="">Toutes les devises</option>{currencies.map((currency) => <option key={currency} value={currency}>{currency}</option>)}</select>
                <select aria-label="Filtrer par type" value={typeFilter} onChange={(event) => setTypeFilter(event.target.value)} className="h-10 rounded-lg border border-slate-300 px-3 text-sm"><option value="">Billets et pièces</option><option value="BANKNOTE">Billets</option><option value="COIN">Pièces</option></select>
                <select aria-label="Filtrer par statut" value={activeFilter} onChange={(event) => setActiveFilter(event.target.value)} className="h-10 rounded-lg border border-slate-300 px-3 text-sm"><option value="">Tous les statuts</option><option value="true">Actives</option><option value="false">Inactives</option></select>
            </div>

            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="overflow-x-auto"><table className="w-full min-w-[800px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-4">Dénomination</th><th className="px-5 py-4">Valeur</th><th className="px-5 py-4">Devise</th><th className="px-5 py-4">Ordre</th><th className="px-5 py-4">Statut</th><th className="px-5 py-4 text-right">Actions</th></tr></thead><tbody className="divide-y divide-slate-100">
                    {loading ? <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Chargement des dénominations…</td></tr> : filteredDenominations.map((denomination) => <tr key={denomination.encrypted_id}><td className="px-5 py-4"><p className="font-semibold text-slate-900">{denomination.name}</p><p className="mt-1 text-xs text-slate-500">{denomination.type_label}</p></td><td className="px-5 py-4 font-medium">{formatValue(denomination.value)} {denomination.currency}</td><td className="px-5 py-4">{denomination.currency}</td><td className="px-5 py-4">{denomination.sort_order}</td><td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${denomination.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-600"}`}>{denomination.is_active ? "Active" : "Inactive"}</span>{denomination.used_in_counts && <p className="mt-1 text-xs text-slate-500">Utilisée dans des comptages</p>}</td><td className="px-5 py-4 text-right"><div className="flex justify-end gap-3">{abilities.update && <button type="button" onClick={() => openEditModal(denomination)} className="font-semibold text-emerald-800 hover:text-emerald-950">Modifier</button>}{abilities.delete && <button type="button" disabled={denomination.used_in_counts} onClick={() => setDeleteTarget(denomination)} className="font-semibold text-rose-700 hover:text-rose-900 disabled:cursor-not-allowed disabled:opacity-40" title={denomination.used_in_counts ? "Désactivez cette dénomination pour préserver les comptages" : "Supprimer"}>Supprimer</button>}</div></td></tr>)}
                    {!loading && filteredDenominations.length === 0 && <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Aucune dénomination ne correspond aux filtres.</td></tr>}
                </tbody></table></div>
                <div className="border-t border-slate-100 px-5 py-3 text-sm text-slate-600">{filteredDenominations.length} dénomination(s)</div>
            </div>

            {modalOpen && <div className="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setModalOpen(false); }}><section role="dialog" aria-modal="true" aria-labelledby="cash-denomination-title" className="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl sm:p-8"><h2 id="cash-denomination-title" className="text-xl font-semibold text-slate-950">{editing ? "Modifier la dénomination" : "Nouvelle dénomination"}</h2><form onSubmit={submitForm} className="mt-5 space-y-4"><div className="grid gap-4 sm:grid-cols-2">
                <label className="space-y-1.5 text-sm font-medium text-slate-700">Nom<input required maxLength="100" value={form.name} onChange={(event) => setForm((current) => ({ ...current, name: event.target.value }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal" /></label>
                <label className="space-y-1.5 text-sm font-medium text-slate-700">Valeur<input required min="0.01" step="0.01" type="number" value={form.value} onChange={(event) => setForm((current) => ({ ...current, value: event.target.value }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal" /></label>
                <label className="space-y-1.5 text-sm font-medium text-slate-700">Devise<input required minLength="3" maxLength="3" pattern="[A-Za-z]{3}" value={form.currency} onChange={(event) => setForm((current) => ({ ...current, currency: event.target.value.toUpperCase() }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal uppercase" /></label>
                <label className="space-y-1.5 text-sm font-medium text-slate-700">Type<select value={form.type} onChange={(event) => setForm((current) => ({ ...current, type: event.target.value }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal"><option value="BANKNOTE">Billet</option><option value="COIN">Pièce</option></select></label>
                <label className="space-y-1.5 text-sm font-medium text-slate-700">Ordre d’affichage<input required min="0" type="number" value={form.sort_order} onChange={(event) => setForm((current) => ({ ...current, sort_order: event.target.value }))} className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal" /></label>
                <label className="flex items-center gap-2 self-end pb-2 text-sm text-slate-700"><input type="checkbox" checked={form.is_active} onChange={(event) => setForm((current) => ({ ...current, is_active: event.target.checked }))} />Dénomination active</label>
            </div>{error && <p role="alert" className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">{error}</p>}<div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" onClick={() => setModalOpen(false)} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-700">Annuler</button><button disabled={saving} className="h-10 rounded-lg bg-emerald-800 px-4 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Enregistrement…" : "Enregistrer"}</button></div></form></section></div>}

            {deleteTarget && <div className="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setDeleteTarget(null); }}><section role="alertdialog" aria-modal="true" aria-labelledby="delete-cash-denomination-title" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"><h2 id="delete-cash-denomination-title" className="text-lg font-semibold text-slate-950">Supprimer cette dénomination ?</h2><p className="mt-2 text-sm text-slate-600">La dénomination « {deleteTarget.name} » sera supprimée. Une dénomination utilisée dans un comptage ne peut pas être supprimée; désactivez-la pour conserver l’historique.</p>{error && <p role="alert" className="mt-4 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">{error}</p>}<div className="mt-6 flex justify-end gap-3"><button type="button" onClick={() => setDeleteTarget(null)} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-700">Annuler</button><button type="button" disabled={saving} onClick={deleteDenomination} className="h-10 rounded-lg bg-rose-700 px-4 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Suppression…" : "Supprimer"}</button></div></section></div>}
        </section>
    );
}
