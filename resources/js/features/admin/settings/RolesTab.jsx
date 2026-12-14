import React, { useEffect, useState } from "react";
import axios from "axios";

const emptyAbilities = { create: false, update: false, delete: false, assign_permissions: false };

export function RolesTab() {
    const [roles, setRoles] = useState([]);
    const [permissions, setPermissions] = useState([]);
    const [assignablePermissionNames, setAssignablePermissionNames] = useState([]);
    const [abilities, setAbilities] = useState(emptyAbilities);
    const [isLoading, setIsLoading] = useState(true);
    const [isSaving, setIsSaving] = useState(false);
    const [refreshKey, setRefreshKey] = useState(0);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editingRole, setEditingRole] = useState(null);
    const [roleName, setRoleName] = useState("");
    const [selectedPermissionNames, setSelectedPermissionNames] = useState([]);
    const [validationErrors, setValidationErrors] = useState({});
    const [feedback, setFeedback] = useState(null);

    useEffect(() => {
        let isMounted = true;

        axios
            .get("/api/admin/settings/roles")
            .then(({ data }) => {
                if (isMounted) {
                    setRoles(data.roles);
                    setPermissions(data.permissions);
                    setAbilities(data.abilities);
                    setAssignablePermissionNames(data.assignable_permission_names);
                }
            })
            .catch(() => {
                if (isMounted) {
                    setFeedback({ type: "error", message: "Impossible de charger les rôles et permissions." });
                }
            })
            .finally(() => {
                if (isMounted) {
                    setIsLoading(false);
                }
            });

        return () => {
            isMounted = false;
        };
    }, [refreshKey]);

    function openCreateForm() {
        setEditingRole(null);
        setRoleName("");
        setSelectedPermissionNames([]);
        setValidationErrors({});
        setFeedback(null);
        setIsFormOpen(true);
    }

    function openEditForm(role) {
        setEditingRole(role);
        setRoleName(role.name);
        setSelectedPermissionNames(role.permissions);
        setValidationErrors({});
        setFeedback(null);
        setIsFormOpen(true);
    }

    function togglePermission(permissionName) {
        setSelectedPermissionNames((currentNames) =>
            currentNames.includes(permissionName)
                ? currentNames.filter((name) => name !== permissionName)
                : [...currentNames, permissionName],
        );
    }

    async function handleSubmit(event) {
        event.preventDefault();
        setIsSaving(true);
        setFeedback(null);
        setValidationErrors({});

        const payload = {
            name: roleName.trim(),
            permission_names: selectedPermissionNames,
        };

        try {
            if (editingRole) {
                await axios.put("/api/admin/settings/roles", {
                    ...payload,
                    encrypted_id: editingRole.encrypted_id,
                });
            } else {
                await axios.post("/api/admin/settings/roles", payload);
            }

            setIsFormOpen(false);
            setFeedback({ type: "success", message: editingRole ? "Le rôle a été mis à jour." : "Le rôle a été créé." });
            setRefreshKey((key) => key + 1);
        } catch (error) {
            setValidationErrors(error.response?.data?.errors ?? {});
            setFeedback({ type: "error", message: "Le rôle n’a pas pu être enregistré. Vérifiez vos droits et les champs indiqués." });
        } finally {
            setIsSaving(false);
        }
    }

    async function handleDelete(role) {
        if (!window.confirm(`Supprimer le rôle « ${role.name} » ?`)) {
            return;
        }

        setFeedback(null);

        try {
            await axios.delete("/api/admin/settings/roles", {
                data: { encrypted_id: role.encrypted_id },
            });
            setFeedback({ type: "success", message: "Le rôle a été supprimé." });
            setRefreshKey((key) => key + 1);
        } catch {
            setFeedback({ type: "error", message: "Le rôle n’a pas pu être supprimé." });
        }
    }

    if (isLoading) {
        return <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement des rôles…</p>;
    }

    const canCreateRole = abilities.create && abilities.assign_permissions;
    const canEditRoles = abilities.update && abilities.assign_permissions;

    return (
        <div className="space-y-5">
            {feedback && (
                <p className={`rounded-xl px-4 py-3 text-sm ${feedback.type === "success" ? "bg-emerald-50 text-emerald-800" : "bg-rose-50 text-rose-800"}`} role={feedback.type === "error" ? "alert" : "status"}>
                    {feedback.message}
                </p>
            )}

            <section className="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                    <div>
                        <h3 className="font-semibold text-slate-950">Rôles de l’application</h3>
                        <p className="mt-1 text-sm text-slate-500">Créez des rôles et définissez les permissions associées.</p>
                    </div>
                    {canCreateRole && (
                        <button
                            type="button"
                            onClick={openCreateForm}
                            className="inline-flex h-10 items-center justify-center rounded-xl bg-emerald-800 px-4 text-sm font-semibold text-white transition hover:bg-emerald-900"
                        >
                            Ajouter un rôle
                        </button>
                    )}
                </div>

                {isFormOpen && (
                    <form onSubmit={handleSubmit} className="space-y-5 border-b border-slate-100 bg-slate-50/70 p-5 sm:p-6">
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <h4 className="font-semibold text-slate-950">{editingRole ? "Modifier le rôle" : "Nouveau rôle"}</h4>
                                <p className="mt-1 text-sm text-slate-500">Cochez les permissions à accorder à ce rôle.</p>
                            </div>
                            <button type="button" onClick={() => setIsFormOpen(false)} className="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-white">
                                Fermer
                            </button>
                        </div>

                        <label className="block max-w-md space-y-2">
                            <span className="text-sm font-medium text-slate-700">Nom du rôle</span>
                            <input
                                value={roleName}
                                onChange={(event) => setRoleName(event.target.value)}
                                required
                                maxLength={255}
                                disabled={editingRole?.is_system}
                                className="h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm outline-none transition focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10"
                            />
                            {validationErrors.name?.[0] && <span className="text-xs text-rose-700">{validationErrors.name[0]}</span>}
                        </label>

                        <fieldset>
                            <legend className="mb-3 text-sm font-medium text-slate-700">Permissions</legend>
                            <div className="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                {permissions.map((permission) => {
                                    const isAlreadyAssigned = editingRole?.permissions.includes(permission.name) ?? false;
                                    const canAssignPermission = assignablePermissionNames.includes(permission.name);

                                    return (
                                        <label key={permission.encrypted_id} className={`flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-3 ${!canAssignPermission && !isAlreadyAssigned ? "opacity-60" : ""}`}>
                                            <input
                                                type="checkbox"
                                                checked={selectedPermissionNames.includes(permission.name)}
                                                onChange={() => togglePermission(permission.name)}
                                                disabled={!canAssignPermission && !isAlreadyAssigned}
                                                className="mt-0.5 h-4 w-4 rounded border-slate-300 accent-emerald-800"
                                            />
                                            <span className="break-all text-xs font-medium text-slate-700">{permission.name}</span>
                                        </label>
                                    );
                                })}
                            </div>
                            {validationErrors.permission_names?.[0] && <p className="mt-2 text-xs text-rose-700">{validationErrors.permission_names[0]}</p>}
                        </fieldset>

                        <div className="flex flex-wrap justify-end gap-3">
                            <button type="button" onClick={() => setIsFormOpen(false)} className="h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-white">
                                Annuler
                            </button>
                            <button type="submit" disabled={isSaving} className="h-10 rounded-xl bg-emerald-800 px-4 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60">
                                {isSaving ? "Enregistrement…" : "Enregistrer le rôle"}
                            </button>
                        </div>
                    </form>
                )}

                <div className="divide-y divide-slate-100">
                    {roles.map((role) => (
                        <article key={role.encrypted_id} className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div className="min-w-0">
                                <div className="flex flex-wrap items-center gap-2">
                                    <h4 className="font-semibold text-slate-900">{role.name}</h4>
                                    <span className={`rounded-full px-2.5 py-1 text-[11px] font-semibold ${role.is_system ? "bg-slate-100 text-slate-600" : "bg-blue-50 text-blue-700"}`}>
                                        {role.is_system ? "Système" : "Personnalisé"}
                                    </span>
                                </div>
                                <p className="mt-1 text-sm text-slate-500">{role.permissions.length} permission{role.permissions.length === 1 ? "" : "s"}</p>
                            </div>
                            <div className="flex shrink-0 gap-2">
                                {canEditRoles && !role.is_protected && (
                                    <button type="button" onClick={() => openEditForm(role)} className="h-9 rounded-lg border border-slate-300 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                        Modifier
                                    </button>
                                )}
                                {abilities.delete && !role.is_system && (
                                    <button type="button" onClick={() => handleDelete(role)} className="h-9 rounded-lg border border-rose-200 px-3 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                                        Supprimer
                                    </button>
                                )}
                            </div>
                        </article>
                    ))}
                    {roles.length === 0 && <p className="p-6 text-sm text-slate-500">Aucun rôle n’a été créé.</p>}
                </div>
            </section>
        </div>
    );
}
