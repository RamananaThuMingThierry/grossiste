import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";
import { useNavigate } from "react-router-dom";

const emptyCustomer = {
    customer_type_encrypted_id: "",
    customer_group_encrypted_id: "",
    code: "",
    name: "",
    legal_name: "",
    first_name: "",
    last_name: "",
    nif: "",
    stat: "",
    rcs: "",
    phone: "",
    secondary_phone: "",
    email: "",
    website: "",
    currency: "MGA",
    description: "",
    notes: "",
    is_active: true,
};

function errorMessage(error) {
    return error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

function fieldError(errors, key) {
    return errors[key]?.[0] ? <span className="text-xs font-normal text-rose-700">{errors[key][0]}</span> : null;
}

export function CustomersPage() {
    const navigate = useNavigate();
    const [customers, setCustomers] = useState([]);
    const [options, setOptions] = useState({ types: [], groups: [] });
    const [abilities, setAbilities] = useState({});
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [typeCode, setTypeCode] = useState("");
    const [groupCode, setGroupCode] = useState("");
    const [status, setStatus] = useState("");
    const [showArchived, setShowArchived] = useState(false);
    const [page, setPage] = useState(1);
    const [reloadVersion, setReloadVersion] = useState(0);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [customer, setCustomer] = useState(emptyCustomer);
    const [editingId, setEditingId] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [formOpen, setFormOpen] = useState(false);
    const [feedback, setFeedback] = useState(null);
    const [validationErrors, setValidationErrors] = useState({});

    const loadCustomers = useCallback(async () => {
        setLoading(true);

        try {
            const { data } = await axios.get("/api/admin/customers", {
                params: {
                    search: search.trim() || undefined,
                    customer_type_code: typeCode || undefined,
                    customer_group_code: groupCode || undefined,
                    status: showArchived ? undefined : status || undefined,
                    trashed: showArchived ? 1 : 0,
                    page,
                    per_page: 20,
                },
            });
            setCustomers(data.data ?? []);
            setMeta(data.meta ?? { current_page: 1, last_page: 1, total: 0 });
            setOptions(data.options ?? { types: [], groups: [] });
            setAbilities(data.abilities ?? {});
        } catch (requestError) {
            setFeedback({ type: "error", message: errorMessage(requestError) });
        } finally {
            setLoading(false);
        }
    }, [search, typeCode, groupCode, status, showArchived, page]);

    useEffect(() => {
        const timeoutId = window.setTimeout(() => loadCustomers(), 150);

        return () => window.clearTimeout(timeoutId);
    }, [loadCustomers, reloadVersion]);

    function openCreateForm() {
        setCustomer({ ...emptyCustomer, customer_type_encrypted_id: options.types[0]?.encrypted_id ?? "" });
        setEditingId(null);
        setValidationErrors({});
        setFormOpen(true);
    }

    function openEditForm(item) {
        setCustomer({ ...emptyCustomer, ...item });
        setEditingId(item.encrypted_id);
        setValidationErrors({});
        setFormOpen(true);
    }

    function updateField(event) {
        const { name, value, checked, type } = event.target;
        setCustomer((current) => ({ ...current, [name]: type === "checkbox" ? checked : value }));
    }

    async function saveCustomer(event) {
        event.preventDefault();
        setSaving(true);
        setFeedback(null);
        setValidationErrors({});

        try {
            const payload = { ...customer, ...(editingId ? { encrypted_id: editingId } : {}) };
            const { data } = editingId
                ? await axios.put("/api/admin/customers", payload)
                : await axios.post("/api/admin/customers", payload);
            setFormOpen(false);
            setFeedback({ type: "success", message: data.message });
            setReloadVersion((version) => version + 1);
        } catch (requestError) {
            setValidationErrors(requestError.response?.data?.errors ?? {});
            setFeedback({ type: "error", message: errorMessage(requestError) });
        } finally {
            setSaving(false);
        }
    }

    async function archiveCustomer() {
        if (!deleteTarget) return;

        try {
            const { data } = await axios.delete("/api/admin/customers", { data: { encrypted_id: deleteTarget.encrypted_id } });
            setDeleteTarget(null);
            setFeedback({ type: "success", message: data.message });
            setReloadVersion((version) => version + 1);
        } catch (requestError) {
            setFeedback({ type: "error", message: errorMessage(requestError) });
        }
    }

    async function restoreCustomer(item) {
        try {
            const { data } = await axios.post("/api/admin/customers/restore", { encrypted_id: item.encrypted_id });
            setFeedback({ type: "success", message: data.message });
            setReloadVersion((version) => version + 1);
        } catch (requestError) {
            setFeedback({ type: "error", message: errorMessage(requestError) });
        }
    }

    const inputClass = "mt-1.5 block h-10 w-full rounded-xl border border-slate-300 px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10";
    const labelClass = "block text-sm font-medium text-slate-700";

    return (
        <div className="space-y-5">
            <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p className="text-sm font-medium text-emerald-800">Gestion des clients</p>
                    <h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Clients</h1>
                    <p className="mt-2 text-sm text-slate-600">Gérez les fiches, les coordonnées et le classement de vos clients.</p>
                </div>
                {abilities.create && !showArchived && <button type="button" onClick={openCreateForm} className="inline-flex h-10 items-center justify-center rounded-xl bg-emerald-800 px-4 text-sm font-semibold text-white hover:bg-emerald-900">Ajouter un client</button>}
            </div>

            {feedback && <p role={feedback.type === "error" ? "alert" : "status"} className={`rounded-xl px-4 py-3 text-sm ${feedback.type === "success" ? "bg-emerald-50 text-emerald-800" : "bg-rose-50 text-rose-800"}`}>{feedback.message}</p>}

            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-[minmax(15rem,1fr)_12rem_12rem_10rem_10rem] lg:items-center">
                    <input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Code, client, téléphone, NIF…" aria-label="Rechercher un client" className="h-10 w-full rounded-xl border border-slate-300 px-3.5 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />
                    <select value={typeCode} onChange={(event) => { setTypeCode(event.target.value); setPage(1); }} aria-label="Filtrer par type" className="h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm"><option value="">Tous les types</option>{options.types.map((type) => <option key={type.encrypted_id} value={type.code}>{type.name}</option>)}</select>
                    <select value={groupCode} onChange={(event) => { setGroupCode(event.target.value); setPage(1); }} aria-label="Filtrer par groupe" className="h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm"><option value="">Tous les groupes</option>{options.groups.map((group) => <option key={group.encrypted_id} value={group.code}>{group.name}</option>)}</select>
                    <select value={showArchived ? "" : status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} disabled={showArchived} aria-label="Filtrer par statut" className="h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm disabled:bg-slate-100"><option value="">Tous les statuts</option><option value="active">Actifs</option><option value="inactive">Inactifs</option></select>
                    <select value={showArchived ? "archived" : "active"} onChange={(event) => { setShowArchived(event.target.value === "archived"); setPage(1); }} aria-label="Afficher les clients archivés" className="h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm"><option value="active">Clients actifs</option><option value="archived">Clients archivés</option></select>
                </div>
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[1050px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Client</th><th className="px-5 py-3">Type / Groupe</th><th className="px-5 py-3">Coordonnées</th><th className="px-5 py-3">Compte</th><th className="px-5 py-3">Statut</th><th className="px-5 py-3 text-right">Actions</th></tr></thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading && customers.length === 0 ? <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Chargement des clients…</td></tr> : customers.length === 0 ? <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Aucun client trouvé.</td></tr> : customers.map((item) => (
                                <tr key={item.encrypted_id}>
                                    <td className="px-5 py-4"><p className="font-semibold text-slate-900">{item.name}</p><p className="mt-1 font-mono text-xs text-slate-500">{item.code}</p>{item.legal_name && <p className="mt-1 text-xs text-slate-500">{item.legal_name}</p>}</td>
                                    <td className="px-5 py-4"><p className="font-medium text-slate-800">{item.customer_type_name ?? "—"}</p><p className="mt-1 text-xs text-slate-500">{item.customer_group_name ?? "Sans groupe"}</p></td>
                                    <td className="px-5 py-4"><p className="text-slate-700">{item.phone ?? "—"}</p><p className="mt-1 text-xs text-slate-500">{item.email ?? "—"}</p></td>
                                    <td className="px-5 py-4"><p className="font-medium text-slate-800">{Number(item.account_balance ?? 0).toLocaleString("fr-FR")} {item.currency}</p><p className="mt-1 text-xs text-slate-500">{item.contacts_count} contact(s) · {item.addresses_count} adresse(s)</p></td>
                                    <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${item.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-600"}`}>{item.is_active ? "Actif" : "Inactif"}</span></td>
                                    <td className="px-5 py-4"><div className="flex justify-end gap-1.5">{showArchived ? abilities.restore && <button type="button" onClick={() => restoreCustomer(item)} className="rounded-md px-2 py-1 font-semibold text-emerald-700 hover:bg-emerald-50">Restaurer</button> : <><button type="button" onClick={() => navigate(`/admin/customers/details?encrypted_id=${encodeURIComponent(item.encrypted_id)}`)} className="rounded-md px-2 py-1 font-semibold text-emerald-800 hover:bg-emerald-50">Détails</button>{abilities.update && <button type="button" onClick={() => openEditForm(item)} className="rounded-md px-2 py-1 font-semibold text-blue-700 hover:bg-blue-50">Modifier</button>}{abilities.delete && <button type="button" onClick={() => setDeleteTarget(item)} className="rounded-md px-2 py-1 font-semibold text-red-700 hover:bg-red-50">Archiver</button>}</>}</div></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div className="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600"><span>{meta.total} client(s) · page {meta.current_page} sur {meta.last_page}</span><div className="flex gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div></div>
            </section>

            {formOpen && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-3 sm:p-6"><form onSubmit={saveCustomer} className="max-h-[94vh] w-full max-w-5xl space-y-5 overflow-y-auto rounded-2xl bg-white p-5 shadow-xl sm:p-7">
                <div><h2 className="text-xl font-semibold text-slate-950">{editingId ? "Modifier la fiche client" : "Ajouter un client"}</h2><p className="mt-1 text-sm text-slate-500">Renseignez les informations d’identification et de contact.</p></div>
                <div className="grid gap-4 md:grid-cols-3">
                    <label className={labelClass}>Type de client<select required name="customer_type_encrypted_id" value={customer.customer_type_encrypted_id} onChange={updateField} className={inputClass}><option value="">Sélectionner un type</option>{options.types.map((type) => <option key={type.encrypted_id} value={type.encrypted_id}>{type.name}</option>)}</select>{fieldError(validationErrors, "customer_type_encrypted_id")}</label>
                    <label className={labelClass}>Groupe<select name="customer_group_encrypted_id" value={customer.customer_group_encrypted_id ?? ""} onChange={updateField} className={inputClass}><option value="">Sans groupe</option>{options.groups.map((group) => <option key={group.encrypted_id} value={group.encrypted_id}>{group.name}</option>)}</select>{fieldError(validationErrors, "customer_group_encrypted_id")}</label>
                    <label className={labelClass}>Code client<input required name="code" maxLength="50" value={customer.code} onChange={updateField} className={inputClass} />{fieldError(validationErrors, "code")}</label>
                    <label className={labelClass}>Nom affiché<input required name="name" maxLength="255" value={customer.name} onChange={updateField} className={inputClass} />{fieldError(validationErrors, "name")}</label>
                    <label className={labelClass}>Raison sociale<input name="legal_name" maxLength="255" value={customer.legal_name ?? ""} onChange={updateField} className={inputClass} /></label>
                    <label className={labelClass}>Devise<input required name="currency" maxLength="3" minLength="3" value={customer.currency} onChange={updateField} className={inputClass} /></label>
                    <label className={labelClass}>Prénom<input name="first_name" maxLength="255" value={customer.first_name ?? ""} onChange={updateField} className={inputClass} /></label>
                    <label className={labelClass}>Nom de famille<input name="last_name" maxLength="255" value={customer.last_name ?? ""} onChange={updateField} className={inputClass} /></label>
                    <label className={labelClass}>Téléphone<input name="phone" maxLength="30" value={customer.phone ?? ""} onChange={updateField} className={inputClass} /></label>
                    <label className={labelClass}>Téléphone secondaire<input name="secondary_phone" maxLength="30" value={customer.secondary_phone ?? ""} onChange={updateField} className={inputClass} /></label>
                    <label className={labelClass}>E-mail<input type="email" name="email" maxLength="255" value={customer.email ?? ""} onChange={updateField} className={inputClass} />{fieldError(validationErrors, "email")}</label>
                    <label className={labelClass}>Site web<input type="url" name="website" maxLength="255" value={customer.website ?? ""} onChange={updateField} className={inputClass} />{fieldError(validationErrors, "website")}</label>
                    <label className={labelClass}>NIF<input name="nif" maxLength="50" value={customer.nif ?? ""} onChange={updateField} className={inputClass} /></label>
                    <label className={labelClass}>STAT<input name="stat" maxLength="50" value={customer.stat ?? ""} onChange={updateField} className={inputClass} /></label>
                    <label className={labelClass}>RCS<input name="rcs" maxLength="50" value={customer.rcs ?? ""} onChange={updateField} className={inputClass} /></label>
                </div>
                <label className={labelClass}>Description<textarea rows="2" name="description" maxLength="10000" value={customer.description ?? ""} onChange={updateField} className="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" /></label>
                <label className={labelClass}>Notes<textarea rows="2" name="notes" maxLength="10000" value={customer.notes ?? ""} onChange={updateField} className="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" /></label>
                <label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" name="is_active" checked={customer.is_active} onChange={updateField} className="rounded border-slate-300 text-emerald-800 focus:ring-emerald-700" />Client actif</label>
                {Object.keys(validationErrors).length > 0 && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">Vérifiez les champs signalés avant d’enregistrer.</p>}
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" disabled={saving} onClick={() => setFormOpen(false)} className="rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="submit" disabled={saving} className="rounded-xl bg-emerald-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{saving ? "Enregistrement…" : "Enregistrer"}</button></div>
            </form></div>}

            {deleteTarget && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"><div role="alertdialog" aria-modal="true" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"><h2 className="text-lg font-semibold text-slate-950">Archiver ce client ?</h2><p className="mt-2 text-sm text-slate-600">La fiche de « {deleteTarget.name} » sera archivée et pourra être restaurée plus tard.</p><div className="mt-6 flex justify-end gap-3"><button type="button" onClick={() => setDeleteTarget(null)} className="rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="button" onClick={archiveCustomer} className="rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white">Archiver</button></div></div></div>}
        </div>
    );
}
