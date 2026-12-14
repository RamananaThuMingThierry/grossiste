import React, { useEffect, useMemo, useState } from "react";
import axios from "axios";

export function PermissionsTab() {
    const [permissions, setPermissions] = useState([]);
    const [search, setSearch] = useState("");
    const [isLoading, setIsLoading] = useState(true);
    const [hasError, setHasError] = useState(false);

    useEffect(() => {
        let isMounted = true;

        axios
            .get("/api/admin/settings/permissions")
            .then(({ data }) => {
                if (isMounted) {
                    setPermissions(data.permissions);
                }
            })
            .catch(() => {
                if (isMounted) {
                    setHasError(true);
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
    }, []);

    const filteredPermissions = useMemo(() => {
        const normalizedSearch = search.trim().toLowerCase();

        return permissions.filter((permission) => permission.name.toLowerCase().includes(normalizedSearch));
    }, [permissions, search]);

    if (isLoading) {
        return <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement des permissions…</p>;
    }

    if (hasError) {
        return <p className="rounded-xl bg-rose-50 p-4 text-sm text-rose-800" role="alert">Impossible de charger le catalogue des permissions.</p>;
    }

    return (
        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div className="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div>
                    <h3 className="font-semibold text-slate-950">Catalogue des permissions</h3>
                    <p className="mt-1 text-sm text-slate-500">Les permissions du catalogue sont attribuées aux rôles depuis l’onglet Rôles.</p>
                </div>
                <input
                    type="search"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    placeholder="Rechercher une permission"
                    aria-label="Rechercher une permission"
                    className="h-10 w-full rounded-xl border border-slate-300 px-3.5 text-sm outline-none transition focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10 sm:max-w-xs"
                />
            </div>

            <div className="divide-y divide-slate-100">
                {filteredPermissions.map((permission) => (
                    <div key={permission.encrypted_id} className="grid gap-2 px-5 py-4 sm:grid-cols-[minmax(0,1fr)_minmax(12rem,0.8fr)] sm:items-center sm:px-6">
                        <div>
                            <p className="break-all text-sm font-semibold text-slate-800">{permission.name}</p>
                            <p className="mt-1 text-xs capitalize text-slate-400">{permission.name.split(".")[0].replaceAll("_", " ")}</p>
                        </div>
                        <div className="flex flex-wrap gap-1.5">
                            {permission.roles.length > 0 ? permission.roles.map((role) => (
                                <span key={role} className="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800">{role}</span>
                            )) : <span className="text-xs text-slate-400">Aucun rôle attribué</span>}
                        </div>
                    </div>
                ))}
                {filteredPermissions.length === 0 && <p className="p-6 text-sm text-slate-500">Aucune permission trouvée.</p>}
            </div>
        </section>
    );
}
