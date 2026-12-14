import React from "react";
import { Link, useOutletContext } from "react-router-dom";

export function AdminDashboardPage() {
    const { user } = useOutletContext();

    return (
        <div className="space-y-8">
            <section className="rounded-2xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-800 p-6 text-white shadow-lg shadow-emerald-950/10 sm:p-8">
                <p className="text-sm font-medium text-emerald-100">Tableau de bord</p>
                <h2 className="mt-3 text-2xl font-semibold tracking-tight sm:text-3xl">
                    Bienvenue, {user.name}
                </h2>
                <p className="mt-3 max-w-2xl text-sm leading-6 text-emerald-50/85 sm:text-base">
                    Votre espace d’administration est prêt. Utilisez le menu pour accéder aux paramètres et à la gestion des utilisateurs.
                </p>
            </section>

            <section>
                <div className="mb-4">
                    <h3 className="text-base font-semibold text-slate-950">Accès rapides</h3>
                    <p className="mt-1 text-sm text-slate-500">Retrouvez les principales sections de votre espace.</p>
                </div>
                <div className="grid gap-4 md:grid-cols-2">
                    <Link
                        to="/admin/users"
                        className="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md"
                    >
                        <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" className="h-5 w-5" aria-hidden="true">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                <circle cx="10" cy="7" r="4" />
                                <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                        </span>
                        <h4 className="mt-4 font-semibold text-slate-900 group-hover:text-emerald-800">Utilisateurs</h4>
                        <p className="mt-1 text-sm leading-6 text-slate-500">Consultez et gérez les comptes de votre équipe.</p>
                    </Link>

                    <Link
                        to="/admin/settings"
                        className="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md"
                    >
                        <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" className="h-5 w-5" aria-hidden="true">
                                <circle cx="12" cy="12" r="3" />
                                <path d="m19.4 15 .1.1a1.8 1.8 0 0 1-2.5 2.5l-.1-.1a1.8 1.8 0 0 0-3 .9v.2a1.8 1.8 0 0 1-3.6 0v-.2a1.8 1.8 0 0 0-3-.9l-.1.1a1.8 1.8 0 0 1-2.5-2.5l.1-.1a1.8 1.8 0 0 0-.9-3h-.2a1.8 1.8 0 0 1 0-3.6h.2a1.8 1.8 0 0 0 .9-3l-.1-.1a1.8 1.8 0 0 1 2.5-2.5l.1.1a1.8 1.8 0 0 0 3-.9v-.2a1.8 1.8 0 0 1 3.6 0v.2a1.8 1.8 0 0 0 3 .9l.1-.1a1.8 1.8 0 0 1 2.5 2.5l-.1.1a1.8 1.8 0 0 0 .9 3h.2a1.8 1.8 0 0 1 0 3.6h-.2a1.8 1.8 0 0 0-.9 3Z" />
                            </svg>
                        </span>
                        <h4 className="mt-4 font-semibold text-slate-900 group-hover:text-emerald-800">Paramétrage</h4>
                        <p className="mt-1 text-sm leading-6 text-slate-500">Configurez les informations générales de l’application.</p>
                    </Link>
                </div>
            </section>
        </div>
    );
}
