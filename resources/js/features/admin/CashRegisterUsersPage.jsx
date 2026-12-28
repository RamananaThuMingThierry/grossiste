import React, { useCallback, useEffect, useMemo, useState } from "react";
import axios from "axios";

function getRequestError(error) {
    return Object.values(error.response?.data?.errors ?? {}).flat().join(" ")
        || error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

export function CashRegisterUsersPage() {
    const [registers, setRegisters] = useState([]);
    const [selectedRegisterId, setSelectedRegisterId] = useState("");
    const [users, setUsers] = useState([]);
    const [selectedUserIds, setSelectedUserIds] = useState([]);
    const [search, setSearch] = useState("");
    const [loadingRegisters, setLoadingRegisters] = useState(true);
    const [loadingUsers, setLoadingUsers] = useState(false);
    const [saving, setSaving] = useState(false);
    const [canAssignUsers, setCanAssignUsers] = useState(false);
    const [error, setError] = useState("");
    const [success, setSuccess] = useState("");

    const selectedRegister = registers.find((register) => register.encrypted_id === selectedRegisterId);
    const normalizedSearch = search.trim().toLocaleLowerCase();
    const filteredUsers = useMemo(() => users.filter((user) =>
        `${user.name} ${user.matricule} ${user.email ?? ""}`.toLocaleLowerCase().includes(normalizedSearch),
    ), [normalizedSearch, users]);

    const loadRegisters = useCallback(async () => {
        setLoadingRegisters(true);
        setError("");

        try {
            const firstResponse = await axios.get("/api/admin/cash/registers", {
                params: { page: 1, per_page: 100 },
            });
            const pages = Array.from({ length: firstResponse.data.meta.last_page - 1 }, (_, index) => index + 2);
            const laterResponses = await Promise.all(pages.map((page) => axios.get("/api/admin/cash/registers", {
                params: { page, per_page: 100 },
            })));
            const allRegisters = [
                ...firstResponse.data.data,
                ...laterResponses.flatMap((response) => response.data.data),
            ];

            setRegisters(allRegisters);
            setCanAssignUsers(firstResponse.data.abilities.assign_users);
            setSelectedRegisterId((current) => current || allRegisters[0]?.encrypted_id || "");
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setLoadingRegisters(false);
        }
    }, []);

    useEffect(() => {
        loadRegisters();
    }, [loadRegisters]);

    useEffect(() => {
        if (!selectedRegisterId || !canAssignUsers) {
            setUsers([]);
            setSelectedUserIds([]);

            return;
        }

        let isCurrentRequest = true;
        setLoadingUsers(true);
        setError("");
        setSuccess("");

        axios.get("/api/admin/cash/registers/assignment-options", {
            params: { encrypted_id: selectedRegisterId },
        }).then(({ data }) => {
            if (!isCurrentRequest) {
                return;
            }

            setUsers(data.users);
            setSelectedUserIds(data.users.filter((user) => user.is_assigned).map((user) => user.encrypted_id));
        }).catch((requestError) => {
            if (isCurrentRequest) {
                setError(getRequestError(requestError));
            }
        }).finally(() => {
            if (isCurrentRequest) {
                setLoadingUsers(false);
            }
        });

        return () => {
            isCurrentRequest = false;
        };
    }, [canAssignUsers, selectedRegisterId]);

    function toggleUser(userId, isSelected) {
        setSelectedUserIds((current) => isSelected
            ? [...current, userId]
            : current.filter((selectedId) => selectedId !== userId));
    }

    async function saveAssignments() {
        if (!selectedRegister) {
            return;
        }

        setSaving(true);
        setError("");
        setSuccess("");

        try {
            await axios.put("/api/admin/cash/registers/users", {
                encrypted_id: selectedRegister.encrypted_id,
                user_encrypted_ids: selectedUserIds,
            });
            setSuccess("Les accès à cette caisse ont été mis à jour.");
            setUsers((current) => current.map((user) => ({
                ...user,
                is_assigned: selectedUserIds.includes(user.encrypted_id),
            })));
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setSaving(false);
        }
    }

    return (
        <section className="space-y-6">
            <header>
                <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Accès aux caisses</h1>
                <p className="mt-2 text-sm text-slate-600">Choisissez les utilisateurs autorisés à accéder à chaque caisse.</p>
            </header>

            {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
            {success && <p role="status" className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{success}</p>}

            <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <label className="block max-w-xl space-y-2 text-sm font-medium text-slate-700">
                    Caisse
                    <select
                        aria-label="Choisir une caisse"
                        value={selectedRegisterId}
                        disabled={loadingRegisters || registers.length === 0}
                        onChange={(event) => setSelectedRegisterId(event.target.value)}
                        className="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm font-normal disabled:bg-slate-50"
                    >
                        <option value="">{loadingRegisters ? "Chargement des caisses…" : "Choisir une caisse"}</option>
                        {registers.map((register) => (
                            <option key={register.encrypted_id} value={register.encrypted_id}>
                                {register.code} · {register.name}{register.is_active ? "" : " (inactive)"}
                            </option>
                        ))}
                    </select>
                </label>
            </div>

            {!loadingRegisters && registers.length === 0 && (
                <div className="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-600">
                    Aucune caisse disponible.
                </div>
            )}

            {!loadingRegisters && !canAssignUsers && registers.length > 0 && (
                <div className="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                    Votre compte ne dispose pas de la permission de gérer les accès aux caisses.
                </div>
            )}

            {selectedRegister && canAssignUsers && (
                <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div className="flex flex-wrap items-end justify-between gap-4 border-b border-slate-100 p-5 sm:p-6">
                        <div>
                            <h2 className="text-lg font-semibold text-slate-950">{selectedRegister.name}</h2>
                            <p className="mt-1 text-sm text-slate-500">
                                {selectedRegister.code} · {selectedRegister.warehouse?.name ?? "Entrepôt non renseigné"}
                            </p>
                        </div>
                        <label className="block w-full space-y-1.5 text-sm font-medium text-slate-700 sm:max-w-xs">
                            Rechercher un utilisateur
                            <input
                                type="search"
                                value={search}
                                onChange={(event) => setSearch(event.target.value)}
                                placeholder="Nom, matricule ou e-mail"
                                className="h-10 w-full rounded-lg border border-slate-300 px-3 font-normal outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100"
                            />
                        </label>
                    </div>

                    {loadingUsers ? (
                        <p className="px-5 py-12 text-center text-sm text-slate-500">Chargement des utilisateurs…</p>
                    ) : (
                        <div className="divide-y divide-slate-100">
                            {filteredUsers.length === 0 ? (
                                <p className="px-5 py-12 text-center text-sm text-slate-500">
                                    {users.length === 0 ? "Aucun utilisateur disponible." : "Aucun utilisateur ne correspond à cette recherche."}
                                </p>
                            ) : filteredUsers.map((user) => (
                                <label key={user.encrypted_id} className="flex cursor-pointer items-center gap-3 px-5 py-3.5 hover:bg-slate-50 sm:px-6">
                                    <input
                                        type="checkbox"
                                        checked={selectedUserIds.includes(user.encrypted_id)}
                                        onChange={(event) => toggleUser(user.encrypted_id, event.target.checked)}
                                        className="h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600"
                                    />
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate text-sm font-medium text-slate-900">{user.name}</span>
                                        <span className="block truncate text-xs text-slate-500">
                                            {user.matricule} · {user.email || "E-mail non renseigné"}{user.status !== "ACTIVE" ? " · Inactif" : ""}
                                        </span>
                                    </span>
                                    {selectedUserIds.includes(user.encrypted_id) && (
                                        <span className="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800">Affecté</span>
                                    )}
                                </label>
                            ))}
                        </div>
                    )}

                    <footer className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 sm:px-6">
                        <span className="text-sm text-slate-500">{selectedUserIds.length} utilisateur(s) affecté(s)</span>
                        <button
                            type="button"
                            onClick={saveAssignments}
                            disabled={loadingUsers || saving}
                            className="h-10 rounded-lg bg-emerald-800 px-4 text-sm font-semibold text-white hover:bg-emerald-900 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {saving ? "Enregistrement…" : "Enregistrer les accès"}
                        </button>
                    </footer>
                </div>
            )}
        </section>
    );
}
