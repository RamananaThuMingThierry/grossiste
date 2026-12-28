import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";

const emptyRegister = {
    warehouse_id: "", code: "", name: "", description: "", location: "", currency: "MGA",
    requires_closing_validation: true, blind_count_enabled: true, is_active: true,
};

function getRequestError(error) {
    return Object.values(error.response?.data?.errors ?? {}).flat().join(" ")
        || error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

export function CashRegistersPage() {
    const [registers, setRegisters] = useState([]);
    const [warehouses, setWarehouses] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [status, setStatus] = useState("");
    const [trashed, setTrashed] = useState(false);
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState(null);
    const [form, setForm] = useState(emptyRegister);
    const [saving, setSaving] = useState(false);
    const [accessRegister, setAccessRegister] = useState(null);
    const [accessUsers, setAccessUsers] = useState([]);
    const [accessSearch, setAccessSearch] = useState("");
    const [selectedUserIds, setSelectedUserIds] = useState([]);
    const [loadingAccess, setLoadingAccess] = useState(false);

    const loadRegisters = useCallback(async () => {
        setLoading(true);
        setError("");
        try {
            const { data } = await axios.get("/api/admin/cash/registers", {
                params: { search, status: status || undefined, trashed: trashed ? 1 : 0, page, per_page: 10 },
            });
            setRegisters(data.data);
            setWarehouses(data.warehouses);
            setAbilities(data.abilities);
            setMeta(data.meta);
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setLoading(false);
        }
    }, [page, search, status, trashed]);

    useEffect(() => { loadRegisters(); }, [loadRegisters]);

    const normalizedAccessSearch = accessSearch.trim().toLocaleLowerCase();
    const filteredAccessUsers = accessUsers.filter((user) =>
        `${user.name} ${user.matricule} ${user.email ?? ""}`.toLocaleLowerCase().includes(normalizedAccessSearch),
    );

    function openCreate() {
        setEditing(null);
        setForm({ ...emptyRegister, warehouse_id: String(warehouses[0]?.id ?? "") });
        setModalOpen(true);
    }

    function openEdit(register) {
        setEditing(register);
        setForm({
            warehouse_id: String(register.warehouse_id), code: register.code, name: register.name,
            description: register.description ?? "", location: register.location ?? "", currency: register.currency,
            requires_closing_validation: register.requires_closing_validation,
            blind_count_enabled: register.blind_count_enabled, is_active: register.is_active,
        });
        setModalOpen(true);
    }

    async function submitForm(event) {
        event.preventDefault();
        setSaving(true);
        setError("");
        try {
            const payload = { ...form, warehouse_id: Number(form.warehouse_id), currency: form.currency.toUpperCase() };
            if (editing) {
                await axios.put("/api/admin/cash/registers", { ...payload, encrypted_id: editing.encrypted_id });
            } else {
                await axios.post("/api/admin/cash/registers", payload);
            }
            setModalOpen(false);
            await loadRegisters();
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setSaving(false);
        }
    }

    async function archiveRegister(register) {
        if (!window.confirm(`Archiver la caisse « ${register.name} » ?`)) return;
        try {
            await axios.delete("/api/admin/cash/registers", { data: { encrypted_id: register.encrypted_id } });
            await loadRegisters();
        } catch (requestError) {
            setError(getRequestError(requestError));
        }
    }

    async function restoreRegister(register) {
        try {
            await axios.post("/api/admin/cash/registers/restore", { encrypted_id: register.encrypted_id });
            await loadRegisters();
        } catch (requestError) {
            setError(getRequestError(requestError));
        }
    }

    async function openAccessManager(register) {
        setAccessRegister(register);
        setAccessUsers([]);
        setAccessSearch("");
        setSelectedUserIds([]);
        setLoadingAccess(true);
        setError("");
        try {
            const { data } = await axios.get("/api/admin/cash/registers/assignment-options", { params: { encrypted_id: register.encrypted_id } });
            setAccessUsers(data.users);
            setSelectedUserIds(data.users.filter((user) => user.is_assigned).map((user) => user.encrypted_id));
        } catch (requestError) {
            setError(getRequestError(requestError));
            setAccessRegister(null);
        } finally {
            setLoadingAccess(false);
        }
    }

    async function saveAccess() {
        if (!accessRegister) return;
        setSaving(true);
        setError("");
        try {
            await axios.put("/api/admin/cash/registers/users", {
                encrypted_id: accessRegister.encrypted_id,
                user_encrypted_ids: selectedUserIds,
            });
            setAccessRegister(null);
            await loadRegisters();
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
                    <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Gestion des caisses</h1>
                    <p className="mt-2 text-sm text-slate-600">Configurez les caisses et leur rattachement aux entrepôts.</p>
                </div>
                {abilities.create && !trashed && <button type="button" onClick={openCreate} className="h-11 rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white hover:bg-emerald-900">Nouvelle caisse</button>}
            </header>

            <div className="flex flex-wrap gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <input aria-label="Rechercher une caisse" placeholder="Rechercher une caisse ou un entrepôt" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} className="h-10 min-w-64 flex-1 rounded-lg border border-slate-300 px-3 text-sm" />
                <select aria-label="Filtrer par statut" value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} className="h-10 rounded-lg border border-slate-300 px-3 text-sm"><option value="">Tous les statuts</option><option value="active">Actives</option><option value="inactive">Inactives</option></select>
                {abilities.restore && <button type="button" onClick={() => { setTrashed((current) => !current); setPage(1); }} className="h-10 rounded-lg border border-slate-300 px-3 text-sm text-slate-700">{trashed ? "Voir les caisses actives" : "Caisses archivées"}</button>}
            </div>

            {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[760px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-4">Caisse</th><th className="px-5 py-4">Entrepôt</th><th className="px-5 py-4">Emplacement</th><th className="px-5 py-4">Devise</th><th className="px-5 py-4">Statut</th><th className="px-5 py-4 text-right">Actions</th></tr></thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? <tr><td colSpan="6" className="px-5 py-10 text-center text-slate-500">Chargement des caisses…</td></tr> : registers.length === 0 ? <tr><td colSpan="6" className="px-5 py-10 text-center text-slate-500">Aucune caisse trouvée.</td></tr> : registers.map((register) => (
                                <tr key={register.encrypted_id} className="hover:bg-slate-50/70">
                                    <td className="px-5 py-4"><p className="font-semibold text-slate-900">{register.name}</p><p className="mt-1 text-xs text-slate-500">{register.code}</p></td>
                                    <td className="px-5 py-4"><p className="text-slate-800">{register.warehouse?.name ?? "Entrepôt supprimé"}</p><p className="mt-1 text-xs text-slate-500">{register.warehouse?.code}</p></td>
                                    <td className="px-5 py-4 text-slate-600">{register.location || "—"}</td>
                                    <td className="px-5 py-4">{register.currency}</td>
                                    <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${register.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-600"}`}>{register.is_active ? "Active" : "Inactive"}</span></td>
                                    <td className="px-5 py-4 text-right">{trashed ? (abilities.restore && <button type="button" onClick={() => restoreRegister(register)} className="font-semibold text-emerald-800 hover:text-emerald-950">Restaurer</button>) : <div className="flex justify-end gap-3">{abilities.assign_users && <button type="button" onClick={() => openAccessManager(register)} className="font-semibold text-slate-700 hover:text-slate-950">Accès</button>}{abilities.update && <button type="button" onClick={() => openEdit(register)} className="font-semibold text-emerald-800 hover:text-emerald-950">Modifier</button>}{abilities.delete && <button type="button" onClick={() => archiveRegister(register)} className="font-semibold text-rose-700 hover:text-rose-900">Archiver</button>}</div>}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div className="flex items-center justify-between border-t border-slate-100 px-5 py-3 text-sm text-slate-500"><span>{meta.total} caisse(s)</span><div className="flex items-center gap-3"><button type="button" disabled={page <= 1} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><span>{meta.current_page} / {meta.last_page}</span><button type="button" disabled={page >= meta.last_page} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div></div>
            </div>

            {modalOpen && <div className="fixed inset-0 z-[70] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setModalOpen(false); }}><section role="dialog" aria-modal="true" aria-labelledby="cash-register-title" className="my-auto w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl sm:p-8"><h2 id="cash-register-title" className="text-xl font-semibold text-slate-950">{editing ? "Modifier la caisse" : "Nouvelle caisse"}</h2><form onSubmit={submitForm} className="mt-6 space-y-5"><div className="grid gap-4 sm:grid-cols-2">
                <RegisterField label="Code" required><input required maxLength="50" value={form.code} onChange={(event) => setForm({ ...form, code: event.target.value })} className="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm font-normal" /></RegisterField>
                <RegisterField label="Nom" required><input required maxLength="100" value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} className="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm font-normal" /></RegisterField>
                <RegisterField label="Entrepôt" required><select required value={form.warehouse_id} onChange={(event) => setForm({ ...form, warehouse_id: event.target.value })} className="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm font-normal"><option value="">Choisir un entrepôt</option>{warehouses.map((warehouse) => <option key={warehouse.id} value={warehouse.id}>{warehouse.code} · {warehouse.name}</option>)}</select></RegisterField>
                <RegisterField label="Emplacement"><input maxLength="255" value={form.location} onChange={(event) => setForm({ ...form, location: event.target.value })} className="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm font-normal" /></RegisterField>
                <RegisterField label="Devise (code ISO)" required><input required maxLength="3" value={form.currency} onChange={(event) => setForm({ ...form, currency: event.target.value.toUpperCase() })} className="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm font-normal" /></RegisterField>
                <RegisterField label="Description" className="sm:col-span-2"><textarea rows="3" value={form.description} onChange={(event) => setForm({ ...form, description: event.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal" /></RegisterField>
                <label className="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" checked={form.requires_closing_validation} onChange={(event) => setForm({ ...form, requires_closing_validation: event.target.checked })} />Validation de clôture requise</label>
                <label className="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" checked={form.blind_count_enabled} onChange={(event) => setForm({ ...form, blind_count_enabled: event.target.checked })} />Comptage à l’aveugle activé</label>
                <label className="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" checked={form.is_active} onChange={(event) => setForm({ ...form, is_active: event.target.checked })} />Caisse active</label>
            </div>{error && <p role="alert" className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">{error}</p>}<div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" onClick={() => setModalOpen(false)} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-700">Annuler</button><button disabled={saving} className="h-10 rounded-lg bg-emerald-800 px-4 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Enregistrement…" : "Enregistrer"}</button></div></form></section></div>}

            {accessRegister && <div className="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setAccessRegister(null); }}><section role="dialog" aria-modal="true" aria-labelledby="cash-register-access-title" className="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl sm:p-8"><h2 id="cash-register-access-title" className="text-xl font-semibold text-slate-950">Accès à {accessRegister.name}</h2><p className="mt-2 text-sm text-slate-600">Sélectionnez les utilisateurs autorisés à utiliser cette caisse.</p>{loadingAccess ? <p className="py-8 text-center text-sm text-slate-500">Chargement des utilisateurs…</p> : <><input type="search" aria-label="Rechercher un utilisateur" placeholder="Rechercher par nom, matricule ou e-mail" value={accessSearch} onChange={(event) => setAccessSearch(event.target.value)} className="mt-5 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100" /><div className="mt-3 max-h-80 divide-y divide-slate-100 overflow-y-auto rounded-xl border border-slate-200">{accessUsers.length === 0 ? <p className="p-4 text-sm text-slate-500">Aucun utilisateur disponible.</p> : filteredAccessUsers.length === 0 ? <p className="p-4 text-sm text-slate-500">Aucun utilisateur ne correspond à cette recherche.</p> : filteredAccessUsers.map((user) => <label key={user.encrypted_id} className="flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-slate-50"><input type="checkbox" checked={selectedUserIds.includes(user.encrypted_id)} onChange={(event) => setSelectedUserIds((current) => event.target.checked ? [...current, user.encrypted_id] : current.filter((id) => id !== user.encrypted_id))} /><span className="min-w-0 flex-1"><span className="block truncate text-sm font-medium text-slate-900">{user.name}</span><span className="block truncate text-xs text-slate-500">{user.email || user.matricule}{user.status !== "ACTIVE" ? " · Inactif" : ""}</span></span></label>)}</div></>}<div className="mt-5 flex justify-end gap-3"><button type="button" onClick={() => setAccessRegister(null)} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-700">Annuler</button><button type="button" onClick={saveAccess} disabled={loadingAccess || saving} className="h-10 rounded-lg bg-emerald-800 px-4 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Enregistrement…" : "Enregistrer les accès"}</button></div></section></div>}
        </section>
    );
}

function RegisterField({ label, required = false, className = "", children }) {
    return <label className={`space-y-1.5 text-sm font-medium text-slate-700 ${className}`}><span className="block">{label}{required ? " *" : ""}</span>{children}</label>;
}
