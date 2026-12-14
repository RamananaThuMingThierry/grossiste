import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";
import { useNavigate, useSearchParams } from "react-router-dom";

const statusLabels = { ACTIVE: "Actif", PENDING: "En attente", BLOCKED: "Bloqué" };

function requestErrorMessage(error) {
    const validationErrors = error.response?.data?.errors;

    return validationErrors
        ? Object.values(validationErrors).flat().join(" ")
        : error.response?.data?.message || "Impossible de charger les informations de l’entrepôt.";
}

export function WarehouseDetailsPage() {
    const navigate = useNavigate();
    const [searchParams] = useSearchParams();
    const encryptedId = searchParams.get("warehouse");
    const [warehouse, setWarehouse] = useState(null);
    const [assignedUsers, setAssignedUsers] = useState([]);
    const [canAssignUsers, setCanAssignUsers] = useState(false);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const [assignmentOpen, setAssignmentOpen] = useState(false);
    const [availableUsers, setAvailableUsers] = useState([]);
    const [selectedUserIds, setSelectedUserIds] = useState([]);
    const [userSearch, setUserSearch] = useState("");
    const [savingAssignment, setSavingAssignment] = useState(false);
    const [removeTarget, setRemoveTarget] = useState(null);
    const [removingUser, setRemovingUser] = useState(false);

    const loadDetails = useCallback(async () => {
        if (!encryptedId) {
            setError("L’identifiant de l’entrepôt est manquant.");
            setLoading(false);
            return;
        }

        setLoading(true);
        setError("");
        try {
            const { data } = await axios.get("/api/admin/warehouses/details", {
                params: { encrypted_id: encryptedId },
            });
            setWarehouse(data.warehouse);
            setAssignedUsers(data.assigned_users);
            setCanAssignUsers(data.can_assign_users);
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [encryptedId]);

    useEffect(() => {
        loadDetails();
    }, [loadDetails]);

    async function openAssignment() {
        try {
            const { data } = await axios.get("/api/admin/warehouses/assignment-options", {
                params: { encrypted_id: encryptedId },
            });
            setAvailableUsers(data.users);
            setSelectedUserIds(data.assigned_user_ids);
            setUserSearch("");
            setAssignmentOpen(true);
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        }
    }

    function toggleUser(encryptedUserId) {
        setSelectedUserIds((current) => current.includes(encryptedUserId)
            ? current.filter((id) => id !== encryptedUserId)
            : [...current, encryptedUserId]);
    }

    const filteredUsers = availableUsers.filter((user) => {
        const query = userSearch.trim().toLocaleLowerCase("fr");

        return query === "" || [user.name, user.matricule, user.email, user.phone]
            .some((value) => value?.toLocaleLowerCase("fr").includes(query));
    });

    async function saveAssignment(event) {
        event.preventDefault();
        setSavingAssignment(true);
        setError("");
        try {
            await axios.put("/api/admin/warehouses/users", {
                encrypted_id: encryptedId,
                user_encrypted_ids: selectedUserIds,
            });
            setAssignmentOpen(false);
            await loadDetails();
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setSavingAssignment(false);
        }
    }

    async function confirmRemoveUser() {
        if (!removeTarget) return;

        setRemovingUser(true);
        setError("");
        try {
            await axios.delete("/api/admin/warehouses/users", {
                data: {
                    encrypted_id: encryptedId,
                    user_encrypted_id: removeTarget.encrypted_id,
                },
            });
            setRemoveTarget(null);
            await loadDetails();
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setRemovingUser(false);
        }
    }

    if (loading) {
        return <p className="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">Chargement de l’entrepôt…</p>;
    }

    if (error && !warehouse) {
        return <section className="space-y-4"><button type="button" onClick={() => navigate("/admin/warehouses")} className="text-sm font-semibold text-emerald-800 hover:underline">← Retour aux entrepôts</button><p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p></section>;
    }

    return (
        <section className="space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-xl font-semibold tracking-tight text-slate-950">Détails de l’entrepôt</h1>
                <div className="flex flex-wrap items-center gap-3">
                    <button type="button" onClick={() => navigate("/admin/warehouses")} className="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">← Retour aux entrepôts</button>
                    {canAssignUsers && <button type="button" onClick={openAssignment} className="rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900">Affecter des utilisateurs</button>}
                </div>
            </div>

            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}

            <div className="rounded-2xl border border-slate-200 bg-white p-6">
                <h2 className="text-base font-semibold text-slate-950">Informations de l’entrepôt</h2>
                <dl className="mt-5 grid gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                    {[["Nom", warehouse.name], ["Code", warehouse.code], ["Ville", warehouse.city], ["Téléphone", warehouse.phone], ["E-mail", warehouse.email], ["Adresse", warehouse.address], ["Description", warehouse.description], ["Entrepôt principal", warehouse.is_main ? "Oui" : "Non"], ["Statut", warehouse.is_active ? "Actif" : "Inactif"], ["Créé le", warehouse.created_at ? new Intl.DateTimeFormat("fr-FR", { dateStyle: "long" }).format(new Date(warehouse.created_at)) : null]].map(([label, value]) => <div key={label}><dt className="text-xs font-medium uppercase tracking-wide text-slate-500">{label}</dt><dd className="mt-1 break-words text-sm text-slate-900">{value || "—"}</dd></div>)}
                </dl>
            </div>

            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div className="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
                    <div><h2 className="text-base font-semibold text-slate-950">Utilisateurs affectés</h2><p className="mt-1 text-sm text-slate-500">{assignedUsers.length} collaborateur(s) associé(s) à cet entrepôt.</p></div>
                </div>
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[900px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Collaborateur</th><th className="px-5 py-3">Matricule</th><th className="px-5 py-3">Téléphone</th><th className="px-5 py-3">Statut</th><th className="px-5 py-3">Affectation</th><th className="px-5 py-3">Affecté par</th><th className="px-5 py-3 text-right">Actions</th></tr></thead>
                        <tbody className="divide-y divide-slate-100">
                            {assignedUsers.length === 0 ? <tr><td colSpan="7" className="px-5 py-12 text-center text-slate-500">Aucun utilisateur n’est affecté à cet entrepôt.</td></tr> : assignedUsers.map((user) => <tr key={user.encrypted_id}><td className="px-5 py-4"><p className="font-medium text-slate-900">{user.name}</p><p className="mt-1 text-xs text-slate-500">{user.email}</p></td><td className="px-5 py-4 text-slate-700">{user.matricule}</td><td className="px-5 py-4 text-slate-700">{user.phone || "—"}</td><td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${user.status === "ACTIVE" ? "bg-emerald-50 text-emerald-800" : user.status === "BLOCKED" ? "bg-red-50 text-red-700" : "bg-amber-50 text-amber-800"}`}>{statusLabels[user.status] || user.status}</span></td><td className="px-5 py-4"><div className="flex gap-2">{user.is_active && <span className="rounded-full bg-emerald-50 px-2 py-1 text-xs text-emerald-800">Active</span>}{user.is_default && <span className="rounded-full bg-blue-50 px-2 py-1 text-xs text-blue-800">Par défaut</span>}</div></td><td className="px-5 py-4 text-slate-700">{user.assigned_by_name || "—"}</td><td className="px-5 py-4 text-right">{canAssignUsers && <button type="button" onClick={() => setRemoveTarget(user)} className="rounded-md px-2 py-1 text-sm font-semibold text-red-700 hover:bg-red-50">Retirer</button>}</td></tr>)}
                        </tbody>
                    </table>
                </div>
            </div>

            {assignmentOpen && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget && !savingAssignment) setAssignmentOpen(false); }}><div role="dialog" aria-modal="true" aria-labelledby="warehouse-assignment-title" className="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl"><h2 id="warehouse-assignment-title" className="text-xl font-semibold text-slate-950">Affecter des utilisateurs</h2><p className="mt-1 text-sm text-slate-500">{warehouse.name} · Sélectionnez les collaborateurs actifs qui auront accès à cet entrepôt.</p><form onSubmit={saveAssignment} className="mt-5"><label className="mb-3 block"><span className="sr-only">Rechercher un utilisateur</span><input type="search" value={userSearch} onChange={(event) => setUserSearch(event.target.value)} placeholder="Rechercher par nom, matricule, e-mail ou téléphone" className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" /></label><div className="max-h-96 space-y-2 overflow-y-auto">{availableUsers.length === 0 ? <p className="rounded-lg bg-slate-50 p-4 text-sm text-slate-500">Aucun utilisateur actif disponible.</p> : filteredUsers.length === 0 ? <p className="rounded-lg bg-slate-50 p-4 text-sm text-slate-500">Aucun utilisateur ne correspond à cette recherche.</p> : filteredUsers.map((user) => <label key={user.encrypted_id} className="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 px-3 py-3 hover:bg-slate-50"><input type="checkbox" checked={selectedUserIds.includes(user.encrypted_id)} onChange={() => toggleUser(user.encrypted_id)} /><span className="min-w-0 flex-1"><span className="block truncate text-sm font-medium text-slate-800">{user.name}</span><span className="mt-0.5 block truncate text-xs text-slate-500">{user.matricule}{user.email ? ` · ${user.email}` : ""}</span></span><span className={`shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold ${user.is_assigned ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-600"}`}>{user.is_assigned ? "Déjà affecté" : "Non affecté"}</span></label>)}</div><div className="mt-5 flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" onClick={() => setAssignmentOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button disabled={savingAssignment} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{savingAssignment ? "Enregistrement…" : "Enregistrer les affectations"}</button></div></form></div></div>}

            {removeTarget && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget && !removingUser) setRemoveTarget(null); }}><div role="alertdialog" aria-modal="true" aria-labelledby="remove-warehouse-user-title" aria-describedby="remove-warehouse-user-description" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"><div className="flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-xl font-semibold text-red-700" aria-hidden="true">!</div><h2 id="remove-warehouse-user-title" className="mt-4 text-lg font-semibold text-slate-950">Retirer cet utilisateur ?</h2><p id="remove-warehouse-user-description" className="mt-2 text-sm leading-6 text-slate-600"><span className="font-semibold text-slate-900">{removeTarget.name}</span> n’aura plus accès à l’entrepôt <span className="font-semibold text-slate-900">{warehouse.name}</span>.</p>{error && <p role="alert" className="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}<div className="mt-6 flex justify-end gap-3"><button type="button" disabled={removingUser} onClick={() => setRemoveTarget(null)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 disabled:opacity-60">Annuler</button><button type="button" disabled={removingUser} onClick={confirmRemoveUser} className="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800 disabled:opacity-60">{removingUser ? "Retrait…" : "Confirmer le retrait"}</button></div></div></div>}
        </section>
    );
}
