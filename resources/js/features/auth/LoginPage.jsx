import React, { useState } from "react";
import axios from "axios";

export function LoginPage() {
    const [matricule, setMatricule] = useState("");
    const [password, setPassword] = useState("");
    const [isPasswordVisible, setIsPasswordVisible] = useState(false);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [errorMessage, setErrorMessage] = useState("");
    const [authenticatedUser, setAuthenticatedUser] = useState(null);

    async function handleSubmit(event) {
        event.preventDefault();
        setIsSubmitting(true);
        setErrorMessage("");
        setAuthenticatedUser(null);

        try {
            await axios.get("/sanctum/csrf-cookie");

            const response = await axios.post("/api/login", {
                matricule: matricule.trim(),
                password,
            });

            setAuthenticatedUser(response.data.user);
            setPassword("");
        } catch (error) {
            const validationMessage = error.response?.data?.errors?.matricule?.[0];

            setErrorMessage(
                validationMessage ||
                    "La connexion a échoué. Vérifiez vos informations puis réessayez.",
            );
        } finally {
            setIsSubmitting(false);
        }
    }

    return (
        <main className="min-h-screen bg-[#f4f7f5] text-slate-900">
            <div className="grid min-h-screen w-full lg:grid-cols-2">
                <section className="flex min-h-screen flex-col px-6 py-7 sm:px-10 lg:order-2 lg:px-16">
                  
                    <div className="flex flex-1 items-center justify-center py-12">
                        <div className="w-full max-w-md">
                            <div className="mb-9">
                                <p className="mb-3 text-sm font-semibold uppercase tracking-[0.16em] text-emerald-800">Espace professionnel</p>
                                <h1 className="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Content de vous revoir</h1>
                                <p className="mt-3 text-base leading-7 text-slate-600">Connectez-vous à votre espace de gestion des stocks.</p>
                            </div>

                            {authenticatedUser ? (
                                <div className="rounded-2xl border border-emerald-200 bg-emerald-50 p-5" role="status">
                                    <p className="font-semibold text-emerald-900">Connexion réussie</p>
                                    <p className="mt-1 text-sm text-emerald-800">
                                        Bienvenue, {authenticatedUser.name}. Votre session est ouverte.
                                    </p>
                                </div>
                            ) : (
                                <form onSubmit={handleSubmit} className="space-y-5">
                                    {errorMessage && (
                                        <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                                            {errorMessage}
                                        </div>
                                    )}

                                    <div className="space-y-2">
                                        <label htmlFor="matricule" className="block text-sm font-semibold text-slate-800">
                                            Matricule
                                        </label>
                                        <input
                                            id="matricule"
                                            name="matricule"
                                            type="text"
                                            autoComplete="username"
                                            autoCapitalize="characters"
                                            required
                                            maxLength={255}
                                            value={matricule}
                                            onChange={(event) => setMatricule(event.target.value)}
                                            placeholder="Ex. USR-0001"
                                            className="h-12 w-full rounded-xl border border-slate-300 bg-white px-4 text-[15px] outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10"
                                        />
                                    </div>

                                    <div className="space-y-2">
                                        <div className="flex items-center justify-between gap-3">
                                            <label htmlFor="password" className="block text-sm font-semibold text-slate-800">
                                                Mot de passe
                                            </label>
                                        </div>
                                        <div className="relative">
                                            <input
                                                id="password"
                                                name="password"
                                                type={isPasswordVisible ? "text" : "password"}
                                                autoComplete="current-password"
                                                required
                                                value={password}
                                                onChange={(event) => setPassword(event.target.value)}
                                                placeholder="Saisissez votre mot de passe"
                                                className="h-12 w-full rounded-xl border border-slate-300 bg-white px-4 pr-14 text-[15px] outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10"
                                            />
                                            <button
                                                type="button"
                                                onClick={() => setIsPasswordVisible((visible) => !visible)}
                                                className="absolute inset-y-0 right-0 inline-flex items-center px-4 text-sm font-semibold text-slate-500 transition hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-[-4px] focus-visible:outline-emerald-700"
                                                aria-label={isPasswordVisible ? "Masquer le mot de passe" : "Afficher le mot de passe"}
                                            >
                                                {isPasswordVisible ? "Masquer" : "Afficher"}
                                            </button>
                                        </div>
                                    </div>

                                    <button
                                        type="submit"
                                        disabled={isSubmitting}
                                        className="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white shadow-lg shadow-emerald-900/15 transition hover:bg-emerald-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-800 disabled:cursor-wait disabled:opacity-70"
                                    >
                                        {isSubmitting ? "Connexion en cours…" : "Se connecter"}
                                        {!isSubmitting && <span aria-hidden="true">→</span>}
                                    </button>
                                </form>
                            )}

                        </div>
                    </div>

                    <footer className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-5 text-xs text-slate-500">
                        <span>© {new Date().getFullYear()} AntaStock</span>
                        <span>Gestion claire, stock maîtrisé.</span>
                    </footer>
                </section>

                <aside className="relative order-first hidden overflow-hidden bg-emerald-950 lg:col-start-1 lg:flex lg:min-h-screen lg:flex-col lg:justify-between lg:p-14">
                    <div className="absolute -right-28 -top-32 h-[28rem] w-[28rem] rounded-full border border-white/10" />
                    <div className="absolute -right-12 -top-16 h-[24rem] w-[24rem] rounded-full border border-white/10" />
                    <div className="absolute -bottom-40 -left-24 h-[32rem] w-[32rem] rounded-full bg-emerald-800/40 blur-3xl" />

                    <div className="relative z-10 max-w-xl py-16">
                        <div className="mb-8 flex h-16 w-16 items-center justify-center rounded-2xl border border-white/15 bg-white/10 text-lime-200 backdrop-blur">
                            <svg viewBox="0 0 24 24" fill="none" className="h-8 w-8" aria-hidden="true">
                                <path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z" stroke="currentColor" strokeWidth="1.6" strokeLinejoin="round" />
                                <path d="m4.5 7.75 7.5 4.5 7.5-4.5M12 12.5V21M8 5.25l8 4.5" stroke="currentColor" strokeWidth="1.6" strokeLinejoin="round" />
                            </svg>
                        </div>
                        <p className="text-sm font-semibold uppercase tracking-[0.2em] text-lime-200">AntaStock</p>
                        <h2 className="mt-4 text-4xl font-semibold leading-tight tracking-tight text-white xl:text-5xl">
                            Gardez le contrôle de chaque mouvement.
                        </h2>
                        <p className="mt-6 max-w-lg text-base leading-7 text-emerald-100/75">
                            Retrouvez vos entrepôts, vos équipes et vos opérations dans un espace conçu pour votre quotidien.
                        </p>
                    </div>

                    <div className="relative z-10 flex items-center gap-3 text-sm text-emerald-100/70">
                        <span className="flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-lime-200" aria-hidden="true">✓</span>
                        Une gestion fiable pour avancer sereinement
                    </div>
                </aside>
            </div>
        </main>
    );
}
