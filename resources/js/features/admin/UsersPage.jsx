import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";

const emptyForm = {
    name: "",
    matricule: "",
    email: "",
    phone: "",
    status: "PENDING",
    password: "",
    role_names: [],
};

const statusLabels = { ACTIVE: "Actif", PENDING: "En attente", BLOCKED: "Bloqué" };

function errorMessage(error) {
    return error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

export function UsersPage() {
    const [users, setUsers] = useState([]);
    const [roles, setRoles] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [trashed, setTrashed] = useState(false);
    const [statusFilter, setStatusFilter] = useState("");
    const [filterModalOpen, setFilterModalOpen] = useState(false);
    const [filterDraft, setFilterDraft] = useState({ status: "", account: "active" });
    const [perPage, setPerPage] = useState(10);
    const [page, setPage] = useState(1);
    const [sortBy, setSortBy] = useState("name");
    const [sortDirection, setSortDirection] = useState("asc");
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const [modalOpen, setModalOpen] = useState(false);
    const [detailsUser, setDetailsUser] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [deleting, setDeleting] = useState(false);
    const [editingUser, setEditingUser] = useState(null);
    const [form, setForm] = useState(emptyForm);
    const [avatarFile, setAvatarFile] = useState(null);
    const [avatarPreview, setAvatarPreview] = useState(null);
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        if (avatarPreview?.startsWith("blob:")) {
            return () => URL.revokeObjectURL(avatarPreview);
        }
    }, [avatarPreview]);

    const loadUsers = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/users", {
                params: {
                    search,
                    trashed: trashed ? 1 : 0,
                    status: statusFilter || undefined,
                    per_page: perPage,
                    sort_by: sortBy,
                    sort_direction: sortDirection,
                    page,
                },
            });
            setUsers(data.data);
            setRoles(data.roles);
            setAbilities(data.abilities);
            setMeta(data.meta);
        } catch (requestError) {
            setError(errorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [page, perPage, search, sortBy, sortDirection, statusFilter, trashed]);

    useEffect(() => {
        loadUsers();
    }, [loadUsers]);

    function openCreateModal() {
        setEditingUser(null);
        setForm(emptyForm);
        setAvatarFile(null);
        setAvatarPreview(null);
        setModalOpen(true);
    }

    function openEditModal(user) {
        setEditingUser(user);
        setAvatarFile(null);
        setAvatarPreview(user.avatar_url);
        setForm({
            name: user.name,
            matricule: user.matricule,
            email: user.email,
            phone: user.phone || "",
            status: user.status,
            password: "",
            role_names: user.roles,
            remove_avatar: false,
        });
        setModalOpen(true);
    }

    function openFilterModal() {
        setFilterDraft({ status: statusFilter, account: trashed ? "deleted" : "active" });
        setFilterModalOpen(true);
    }

    function applyFilters(event) {
        event.preventDefault();
        setStatusFilter(filterDraft.status);
        setTrashed(filterDraft.account === "deleted");
        setPage(1);
        setFilterModalOpen(false);
    }

    function resetTable() {
        setSearch("");
        setStatusFilter("");
        setTrashed(false);
        setFilterDraft({ status: "", account: "active" });
        setPerPage(10);
        setSortBy("name");
        setSortDirection("asc");
        setPage(1);
        setFilterModalOpen(false);
    }

    function sortColumn(column) {
        if (sortBy === column) {
            setSortDirection((direction) => direction === "asc" ? "desc" : "asc");
        } else {
            setSortBy(column);
            setSortDirection("asc");
        }

        setPage(1);
    }

    function sortLabel(column) {
        if (sortBy !== column) return "↕";

        return sortDirection === "asc" ? "↑" : "↓";
    }

    function ariaSort(column) {
        if (sortBy !== column) return "none";

        return sortDirection === "asc" ? "ascending" : "descending";
    }

    async function submitForm(event) {
        event.preventDefault();
        setSaving(true);
        setError("");
        const payload = new FormData();
        Object.entries(form).forEach(([key, value]) => {
            if (key !== "role_names" && key !== "remove_avatar" && key !== "password") {
                payload.append(key, value ?? "");
            }
        });
        if (form.password) payload.append("password", form.password);
        form.role_names.forEach((role) => payload.append("role_names[]", role));
        if (avatarFile) payload.append("avatar", avatarFile);
        if (form.remove_avatar && !avatarFile) payload.append("remove_avatar", "1");
        if (editingUser) {
            payload.append("encrypted_id", editingUser.encrypted_id);
            payload.append("_method", "PUT");
        }

        try {
            if (editingUser) {
                await axios.post("/api/admin/users", payload);
            } else {
                await axios.post("/api/admin/users", payload);
            }
            setModalOpen(false);
            await loadUsers();
        } catch (requestError) {
            const errors = requestError.response?.data?.errors;
            setError(errors ? Object.values(errors).flat().join(" ") : errorMessage(requestError));
        } finally {
            setSaving(false);
        }
    }

    async function confirmDeleteUser() {
        if (!deleteTarget) return;

        setDeleting(true);
        try {
            await axios.delete("/api/admin/users", { data: { encrypted_id: deleteTarget.encrypted_id } });
            setDeleteTarget(null);
            await loadUsers();
        } catch (requestError) {
            setError(errorMessage(requestError));
        } finally {
            setDeleting(false);
        }
    }

    async function restoreUser(user) {
        try {
            await axios.post("/api/admin/users/restore", { encrypted_id: user.encrypted_id });
            await loadUsers();
        } catch (requestError) {
            setError(errorMessage(requestError));
        }
    }

    function selectAvatar(event) {
        const file = event.target.files?.[0] || null;
        setAvatarFile(file);
        setAvatarPreview(file ? URL.createObjectURL(file) : (editingUser?.avatar_url || null));
        if (file) setForm((current) => ({ ...current, remove_avatar: false }));
    }

    function toggleAvatarRemoval(checked) {
        setForm((current) => ({ ...current, remove_avatar: checked }));
        setAvatarFile(null);
        setAvatarPreview(checked ? null : (editingUser?.avatar_url || null));
    }

    function formatDate(value) {
        if (!value) return "Non renseigné";

        return new Intl.DateTimeFormat("fr-FR", {
            dateStyle: "long",
            timeStyle: "short",
        }).format(new Date(value));
    }

    return (
        <section className="space-y-6">
            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Utilisateurs</h1>
                    <p className="mt-2 text-sm text-slate-600">Gérez les comptes et les accès de vos collaborateurs.</p>
                </div>
                <div className="flex items-center gap-2">
                    <button type="button" onClick={openFilterModal} className="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Filtre</button>
                    {abilities.create && !trashed && <button onClick={openCreateModal} className="rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900">Ajouter un utilisateur</button>}
                </div>
            </div>

            <div className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center">
                <input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Rechercher un utilisateur…" aria-label="Rechercher un utilisateur" className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" />
                <label className="flex items-center gap-2 text-sm text-slate-600">Afficher
                    <select value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                        {[10, 20, 50, 100].map((count) => <option key={count} value={count}>{count}</option>)}
                    </select>
                </label>
                <button type="button" onClick={resetTable} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Réinitialiser</button>
            </div>

            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[820px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th aria-sort={ariaSort("name")} className="px-5 py-3"><button type="button" onClick={() => sortColumn("name")} className="inline-flex items-center gap-2">Collaborateur <span>{sortLabel("name")}</span></button></th>
                                <th aria-sort={ariaSort("matricule")} className="px-5 py-3"><button type="button" onClick={() => sortColumn("matricule")} className="inline-flex items-center gap-2">Matricule <span>{sortLabel("matricule")}</span></button></th>
                                <th aria-sort={ariaSort("phone")} className="px-5 py-3"><button type="button" onClick={() => sortColumn("phone")} className="inline-flex items-center gap-2">Téléphone <span>{sortLabel("phone")}</span></button></th>
                                <th aria-sort={ariaSort("roles")} className="px-5 py-3"><button type="button" onClick={() => sortColumn("roles")} className="inline-flex items-center gap-2">Rôle(s) <span>{sortLabel("roles")}</span></button></th>
                                <th aria-sort={ariaSort("status")} className="px-5 py-3"><button type="button" onClick={() => sortColumn("status")} className="inline-flex items-center gap-2">Statut <span>{sortLabel("status")}</span></button></th>
                                <th className="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Chargement des utilisateurs…</td></tr> : users.length === 0 ? <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Aucun utilisateur trouvé.</td></tr> : users.map((user) => (
                                <tr key={user.encrypted_id}>
                                    <td className="px-5 py-4"><div className="flex items-center gap-3">{user.avatar_url ? <img src={user.avatar_url} alt={`Avatar de ${user.name}`} className="h-10 w-10 rounded-full object-cover" /> : <span aria-hidden="true" className="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 text-sm font-semibold text-emerald-900">{user.name.split(/\s+/).map((part) => part[0]).slice(0, 2).join("").toUpperCase()}</span>}<p className="font-medium text-slate-900">{user.name}</p></div></td>
                                    <td className="px-5 py-4 text-slate-700">{user.matricule}</td>
                                    <td className="px-5 py-4 text-slate-700">{user.phone || "—"}</td>
                                    <td className="px-5 py-4"><div className="flex flex-wrap gap-1">{user.roles.map((role) => <span key={role} className="rounded-full bg-slate-100 px-2 py-1 text-xs text-slate-700">{role}</span>)}</div></td>
                                    <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${user.status === "ACTIVE" ? "bg-emerald-50 text-emerald-800" : user.status === "BLOCKED" ? "bg-red-50 text-red-700" : "bg-amber-50 text-amber-800"}`}>{statusLabels[user.status]}</span></td>
                                    <td className="px-5 py-4"><div className="flex justify-end gap-2"><button onClick={() => setDetailsUser(user)} className="rounded-md px-2 py-1 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">Détails</button>{trashed ? abilities.restore && <button onClick={() => restoreUser(user)} className="rounded-md px-2 py-1 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">Restaurer</button> : <>{abilities.update && <button onClick={() => openEditModal(user)} className="rounded-md px-2 py-1 text-sm font-semibold text-blue-700 hover:bg-blue-50">Modifier</button>}{abilities.delete && !user.is_current_user && <button onClick={() => setDeleteTarget(user)} className="rounded-md px-2 py-1 text-sm font-semibold text-red-700 hover:bg-red-50">Supprimer</button>}</>}</div></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div className="flex items-center justify-between border-t border-slate-100 px-5 py-3 text-sm text-slate-600">
                    <span>{meta.total} utilisateur(s)</span>
                    <div className="flex items-center gap-3"><button disabled={page <= 1 || loading} onClick={() => setPage((value) => value - 1)} className="disabled:opacity-40">Précédent</button><span>{meta.current_page} / {meta.last_page}</span><button disabled={page >= meta.last_page || loading} onClick={() => setPage((value) => value + 1)} className="disabled:opacity-40">Suivant</button></div>
                </div>
            </div>

            {filterModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setFilterModalOpen(false); }}>
                    <div role="dialog" aria-modal="true" aria-labelledby="user-filter-title" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                        <div className="flex items-start justify-between gap-4">
                            <div><h2 id="user-filter-title" className="text-xl font-semibold text-slate-950">Filtrer les utilisateurs</h2><p className="mt-1 text-sm text-slate-500">Choisissez les critères à appliquer à la liste.</p></div>
                            <button type="button" onClick={() => setFilterModalOpen(false)} aria-label="Fermer" className="text-xl text-slate-400 hover:text-slate-700">×</button>
                        </div>
                        <form onSubmit={applyFilters} className="mt-6 space-y-4">
                            <label className="block space-y-1.5 text-sm font-medium text-slate-700">Statut du compte
                                <select value={filterDraft.status} onChange={(event) => setFilterDraft((current) => ({ ...current, status: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2">
                                    <option value="">Tous les statuts</option><option value="ACTIVE">Actif</option><option value="PENDING">En attente</option><option value="BLOCKED">Bloqué</option>
                                </select>
                            </label>
                            <label className="block space-y-1.5 text-sm font-medium text-slate-700">État du compte
                                <select value={filterDraft.account} onChange={(event) => setFilterDraft((current) => ({ ...current, account: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2">
                                    <option value="active">Comptes actifs</option><option value="deleted">Comptes supprimés</option>
                                </select>
                            </label>
                            <div className="flex justify-end gap-3 border-t border-slate-100 pt-4">
                                <button type="button" onClick={() => setFilterModalOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button>
                                <button className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">Appliquer les filtres</button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {modalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setModalOpen(false); }}>
                    <div role="dialog" aria-modal="true" aria-labelledby="user-modal-title" className="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                        <div className="flex items-start justify-between gap-4"><div><h2 id="user-modal-title" className="text-xl font-semibold text-slate-950">{editingUser ? "Modifier l’utilisateur" : "Nouvel utilisateur"}</h2><p className="mt-1 text-sm text-slate-500">Renseignez les informations du compte et ses accès.</p></div><button onClick={() => setModalOpen(false)} aria-label="Fermer" className="text-xl text-slate-400 hover:text-slate-700">×</button></div>
                        <form onSubmit={submitForm} className="mt-6 space-y-5">
                            <div className="flex flex-col items-start gap-4 rounded-xl border border-slate-200 p-4 sm:flex-row sm:items-center">
                                {avatarPreview ? <img src={avatarPreview} alt="Aperçu de l’avatar" className="h-20 w-20 rounded-full object-cover" /> : <span aria-hidden="true" className="flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100 text-xl font-semibold text-emerald-900">{form.name.trim().split(/\s+/).map((part) => part[0]).filter(Boolean).slice(0, 2).join("").toUpperCase() || "?"}</span>}
                                <div className="space-y-2">
                                    <label className="block text-sm font-medium text-slate-700">Photo de profil<input type="file" accept="image/jpeg,image/png,image/webp" onChange={selectAvatar} className="mt-1 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-slate-700" /></label>
                                    <p className="text-xs text-slate-500">JPG, PNG ou WebP, 2 Mo maximum.</p>
                                    {editingUser?.avatar_url && <label className="flex items-center gap-2 text-sm text-red-700"><input type="checkbox" checked={form.remove_avatar} onChange={(event) => toggleAvatarRemoval(event.target.checked)} />Supprimer l’avatar actuel</label>}
                                </div>
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <label className="space-y-1.5 text-sm font-medium text-slate-700">Nom complet<input required maxLength="255" value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label>
                                <label className="space-y-1.5 text-sm font-medium text-slate-700">Matricule<input required maxLength="255" value={form.matricule} onChange={(event) => setForm({ ...form, matricule: event.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label>
                                <label className="space-y-1.5 text-sm font-medium text-slate-700">Adresse e-mail<input required type="email" maxLength="255" value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label>
                                <label className="space-y-1.5 text-sm font-medium text-slate-700">Téléphone<input maxLength="30" value={form.phone} onChange={(event) => setForm({ ...form, phone: event.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label>
                                <label className="space-y-1.5 text-sm font-medium text-slate-700">Statut<select value={form.status} onChange={(event) => setForm({ ...form, status: event.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal"><option value="ACTIVE">Actif</option><option value="PENDING">En attente</option><option value="BLOCKED">Bloqué</option></select></label>
                                <label className="space-y-1.5 text-sm font-medium text-slate-700">{editingUser ? "Nouveau mot de passe (facultatif)" : "Mot de passe"}<input required={!editingUser} minLength="8" type="password" autoComplete="new-password" value={form.password} onChange={(event) => setForm({ ...form, password: event.target.value })} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label>
                            </div>
                            {(abilities.create || abilities.update) && <label className="block space-y-1.5 text-sm font-semibold text-slate-800">Rôle de l’utilisateur<select required={!editingUser && abilities.assign_roles} disabled={!abilities.assign_roles} value={form.role_names[0] || ""} onChange={(event) => setForm((current) => ({ ...current, role_names: event.target.value ? [event.target.value] : [] }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500"><option value="">{abilities.assign_roles ? "Choisir un rôle" : "Permission d’attribution requise"}</option>{roles.filter((role) => role.assignable || form.role_names.includes(role.name)).map((role) => <option key={role.name} value={role.name}>{role.name}</option>)}</select>{!abilities.assign_roles && <span className="block text-xs font-normal text-slate-500">Votre rôle ne permet pas d’attribuer un rôle.</span>}</label>}
                            {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
                            <div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" onClick={() => setModalOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button disabled={saving} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{saving ? "Enregistrement…" : "Enregistrer"}</button></div>
                        </form>
                    </div>
                </div>
            )}

            {detailsUser && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setDetailsUser(null); }}>
                    <div role="dialog" aria-modal="true" aria-labelledby="user-details-title" className="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <h2 id="user-details-title" className="text-xl font-semibold text-slate-950">Détails de l’utilisateur</h2>
                                <p className="mt-1 text-sm text-slate-500">Informations du compte et activité.</p>
                            </div>
                            <button onClick={() => setDetailsUser(null)} aria-label="Fermer" className="text-xl text-slate-400 hover:text-slate-700">×</button>
                        </div>
                        <div className="mt-6 flex items-center gap-4 rounded-xl bg-slate-50 p-4">
                            {detailsUser.avatar_url ? <img src={detailsUser.avatar_url} alt={`Avatar de ${detailsUser.name}`} className="h-16 w-16 rounded-full object-cover" /> : <span aria-hidden="true" className="flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-lg font-semibold text-emerald-900">{detailsUser.name.split(/\s+/).map((part) => part[0]).slice(0, 2).join("").toUpperCase()}</span>}
                            <div><h3 className="font-semibold text-slate-950">{detailsUser.name}</h3><p className="mt-1 text-sm text-slate-500">{detailsUser.matricule}</p></div>
                        </div>
                        <dl className="mt-5 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                            <div><dt className="text-xs font-medium uppercase tracking-wide text-slate-500">E-mail</dt><dd className="mt-1 break-words text-sm text-slate-900">{detailsUser.email || "—"}</dd></div>
                            <div><dt className="text-xs font-medium uppercase tracking-wide text-slate-500">Téléphone</dt><dd className="mt-1 text-sm text-slate-900">{detailsUser.phone || "—"}</dd></div>
                            <div><dt className="text-xs font-medium uppercase tracking-wide text-slate-500">Statut</dt><dd className="mt-1 text-sm text-slate-900">{statusLabels[detailsUser.status]}{detailsUser.deleted_at ? " · Supprimé" : ""}</dd></div>
                            <div><dt className="text-xs font-medium uppercase tracking-wide text-slate-500">Rôles</dt><dd className="mt-1 flex flex-wrap gap-1">{detailsUser.roles.length ? detailsUser.roles.map((role) => <span key={role} className="rounded-full bg-slate-100 px-2 py-1 text-xs text-slate-700">{role}</span>) : <span className="text-sm text-slate-900">Aucun rôle</span>}</dd></div>
                            <div><dt className="text-xs font-medium uppercase tracking-wide text-slate-500">Dernière connexion</dt><dd className="mt-1 text-sm text-slate-900">{formatDate(detailsUser.last_login_at)}</dd></div>
                            <div><dt className="text-xs font-medium uppercase tracking-wide text-slate-500">Compte créé le</dt><dd className="mt-1 text-sm text-slate-900">{formatDate(detailsUser.created_at)}</dd></div>
                            {detailsUser.deleted_at && <div><dt className="text-xs font-medium uppercase tracking-wide text-slate-500">Supprimé le</dt><dd className="mt-1 text-sm text-slate-900">{formatDate(detailsUser.deleted_at)}</dd></div>}
                        </dl>
                        <div className="mt-6 flex justify-end border-t border-slate-100 pt-4"><button onClick={() => setDetailsUser(null)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Fermer</button></div>
                    </div>
                </div>
            )}

            {deleteTarget && (
                <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setDeleteTarget(null); }}>
                    <div role="alertdialog" aria-modal="true" aria-labelledby="delete-user-title" aria-describedby="delete-user-description" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                        <div className="flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-red-700" aria-hidden="true">
                            <span className="text-xl font-semibold">!</span>
                        </div>
                        <h2 id="delete-user-title" className="mt-4 text-lg font-semibold text-slate-950">Supprimer cet utilisateur ?</h2>
                        <p id="delete-user-description" className="mt-2 text-sm leading-6 text-slate-600">Le compte de <span className="font-semibold text-slate-900">{deleteTarget.name}</span> sera déplacé dans les comptes supprimés et son avatar sera effacé.</p>
                        {error && <p role="alert" className="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
                        <div className="mt-6 flex justify-end gap-3">
                            <button type="button" onClick={() => setDeleteTarget(null)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Annuler</button>
                            <button type="button" disabled={deleting} onClick={confirmDeleteUser} className="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800 disabled:cursor-not-allowed disabled:opacity-60">{deleting ? "Suppression…" : "Supprimer"}</button>
                        </div>
                    </div>
                </div>
            )}
        </section>
    );
}
