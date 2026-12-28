import React, { useCallback, useEffect, useMemo, useState } from "react";
import axios from "axios";
import { Link, useNavigate } from "react-router-dom";

function getRequestError(error) {
    return Object.values(error.response?.data?.errors ?? {}).flat().join(" ") || error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

function formatAmount(value, currency) {
    return `${Number(value).toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}`;
}

function LogoutConfirmationModal({ open, saving, error, onCancel, onConfirm }) {
    if (!open) return null;

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget && !saving) onCancel(); }}>
            <section role="alertdialog" aria-modal="true" aria-labelledby="cashier-logout-title" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h2 id="cashier-logout-title" className="text-lg font-semibold text-slate-950">Confirmer la déconnexion</h2>
                <p className="mt-2 text-sm text-slate-600">Voulez-vous vraiment vous déconnecter de votre compte ?</p>
                {error && <p role="alert" className="mt-4 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">{error}</p>}
                <div className="mt-6 flex justify-end gap-3">
                    <button type="button" disabled={saving} onClick={onCancel} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-700 disabled:opacity-50">Annuler</button>
                    <button type="button" disabled={saving} onClick={onConfirm} className="h-10 rounded-lg bg-rose-700 px-4 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Déconnexion…" : "Me déconnecter"}</button>
                </div>
            </section>
        </div>
    );
}

export function CashSessionStartPage() {
    const navigate = useNavigate();
    const [registers, setRegisters] = useState([]);
    const [activeSession, setActiveSession] = useState(null);
    const [user, setUser] = useState(null);
    const [registerId, setRegisterId] = useState("");
    const [quantities, setQuantities] = useState({});
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [logoutOpen, setLogoutOpen] = useState(false);
    const [logoutSaving, setLogoutSaving] = useState(false);
    const [logoutError, setLogoutError] = useState("");
    const [error, setError] = useState("");

    const loadOptions = useCallback(async () => {
        setLoading(true);
        setError("");
        try {
            const [{ data: options }, { data: profile }] = await Promise.all([
                axios.get("/api/admin/cash/sessions/open-options"),
                axios.get("/api/account/profile"),
            ]);
            setRegisters(options.registers);
            setActiveSession(options.active_session);
            setRegisterId(options.registers[0]?.encrypted_id ?? "");
            setUser(profile.user);
        } catch (requestError) {
            if ([401, 419].includes(requestError.response?.status)) {
                navigate("/login", { replace: true });
                return;
            }
            setError(getRequestError(requestError));
        } finally {
            setLoading(false);
        }
    }, [navigate]);

    useEffect(() => { loadOptions(); }, [loadOptions]);

    const selectedRegister = registers.find((register) => register.encrypted_id === registerId);
    const denominations = selectedRegister?.denominations ?? [];
    const openingAmount = useMemo(() => denominations.reduce((total, denomination) => total + Number(denomination.value) * Number(quantities[denomination.encrypted_id] ?? 0), 0), [denominations, quantities]);

    function selectRegister(nextRegisterId) {
        setRegisterId(nextRegisterId);
        setQuantities({});
    }

    async function startSession(event) {
        event.preventDefault();
        if (!selectedRegister) return;

        setSaving(true);
        setError("");
        try {
            const openingItems = denominations.map((denomination) => ({
                denomination_encrypted_id: denomination.encrypted_id,
                quantity: Number(quantities[denomination.encrypted_id] ?? 0),
            }));
            await axios.post("/api/admin/cash/sessions", {
                register_encrypted_id: selectedRegister.encrypted_id,
                opening_items: openingItems,
            });
            navigate("/cashier/dashboard", { replace: true });
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setSaving(false);
        }
    }

    async function confirmLogout() {
        setLogoutSaving(true);
        setLogoutError("");
        try {
            await axios.post("/api/logout");
            navigate("/login", { replace: true });
        } catch (requestError) {
            setLogoutError(getRequestError(requestError));
        } finally {
            setLogoutSaving(false);
        }
    }

    const userCard = user && <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:px-5">
        <div className="flex min-w-0 items-center gap-3">
            {user.avatar_url ? <img src={user.avatar_url} alt={`Photo de ${user.name}`} className="h-11 w-11 shrink-0 rounded-full object-cover" /> : <div aria-hidden="true" className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-sm font-bold text-emerald-900">{user.name?.trim().charAt(0).toUpperCase() ?? "C"}</div>}
            <div className="min-w-0"><p className="truncate font-semibold text-slate-900">{user.name}</p><p className="mt-0.5 text-sm text-slate-500">Matricule : {user.matricule} · Caissier</p><p className="mt-0.5 truncate text-sm text-slate-600">Entrepôt : {user.warehouses?.length ? user.warehouses.map((warehouse) => warehouse.name).join(", ") : "Aucun entrepôt actif associé"}</p></div>
        </div>
        <button type="button" onClick={() => { setLogoutError(""); setLogoutOpen(true); }} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Se déconnecter</button>
    </div>;

    if (loading) {
        return <main className="min-h-screen bg-slate-50 px-4 py-8 sm:px-6"><section className="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-8 text-sm text-slate-600 shadow-sm">Chargement de votre caisse et de ses dénominations…</section></main>;
    }

    if (activeSession) {
        const isOpen = activeSession.status === "OPEN";

        return (
            <main className="min-h-screen bg-slate-50 px-4 py-8 sm:px-6"><div className="mx-auto max-w-3xl space-y-5">{userCard}<section className="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <p className="text-sm font-semibold uppercase tracking-wide text-emerald-800">Démarrage de session</p>
                <h1 className="text-2xl font-semibold text-slate-950">Une session est déjà en cours</h1>
                <p className="text-sm text-slate-600">{activeSession.reference} · {activeSession.cash_register?.name} · {activeSession.status_label}</p>
                <div className="flex flex-wrap gap-3">
                    {isOpen && <Link to="/cashier/dashboard" className="rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white">Continuer vers mon espace caissier</Link>}
                </div>
            </section></div><LogoutConfirmationModal open={logoutOpen} saving={logoutSaving} error={logoutError} onCancel={() => setLogoutOpen(false)} onConfirm={confirmLogout} /></main>
        );
    }

    return (
        <main className="min-h-screen bg-slate-50 px-4 py-8 sm:px-6"><section className="mx-auto max-w-4xl space-y-6">{userCard}

            {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}

            {registers.length === 0 ? (
                <div className="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Aucune caisse active ne vous est affectée dans un entrepôt actif. Demandez à un administrateur d’associer votre compte à un entrepôt et à une caisse.</div>
            ) : (
                <form onSubmit={startSession} className="space-y-5">
                    {registers.length > 1 && <label className="block max-w-xl space-y-1.5 text-sm font-medium text-slate-700">Caisse affectée<select required value={registerId} onChange={(event) => selectRegister(event.target.value)} className="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 font-normal">{registers.map((register) => <option key={register.encrypted_id} value={register.encrypted_id}>{register.warehouse} · {register.code} · {register.name}</option>)}</select></label>}

                    {selectedRegister && <div className="rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div className="border-b border-slate-100 px-5 py-4"><h2 className="font-semibold text-slate-950">{selectedRegister.name}</h2><p className="mt-1 text-sm text-slate-500">{selectedRegister.warehouse} · {selectedRegister.code} · {selectedRegister.currency}</p></div>
                        {denominations.length === 0 ? <p className="p-5 text-sm text-amber-800">Aucune dénomination active n’est configurée pour {selectedRegister.currency}. Contactez un administrateur.</p> : <>
                            <div className="overflow-x-auto"><table className="w-full min-w-[520px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Dénomination</th><th className="px-5 py-3">Valeur</th><th className="px-5 py-3">Quantité</th><th className="px-5 py-3 text-right">Sous-total</th></tr></thead><tbody className="divide-y divide-slate-100">{denominations.map((denomination) => {
                                const quantity = Number(quantities[denomination.encrypted_id] ?? 0);
                                return <tr key={denomination.encrypted_id}><td className="px-5 py-3 font-medium text-slate-800">{denomination.name}</td><td className="px-5 py-3 text-slate-600">{formatAmount(denomination.value, selectedRegister.currency)}</td><td className="px-5 py-2"><input aria-label={`Nombre de ${denomination.name}`} type="number" min="0" max="100000" step="1" value={quantities[denomination.encrypted_id] ?? 0} onChange={(event) => setQuantities((current) => ({ ...current, [denomination.encrypted_id]: event.target.value }))} className="h-10 w-28 rounded-lg border border-slate-300 px-3" /></td><td className="px-5 py-3 text-right text-slate-700">{formatAmount(Number(denomination.value) * quantity, selectedRegister.currency)}</td></tr>;
                            })}</tbody></table></div>
                            <div className="flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 bg-slate-50 px-5 py-4"><span className="text-sm font-medium text-slate-600">Montant initial calculé</span><strong className="text-xl text-slate-950">{formatAmount(openingAmount, selectedRegister.currency)}</strong></div>
                        </>}
                    </div>}

                    <div className="flex justify-end"><button type="submit" disabled={saving || !selectedRegister || denominations.length === 0} className="rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">{saving ? "Ouverture de la session…" : "Démarrer ma session"}</button></div>
                </form>
            )}
        </section><LogoutConfirmationModal open={logoutOpen} saving={logoutSaving} error={logoutError} onCancel={() => setLogoutOpen(false)} onConfirm={confirmLogout} /></main>
    );
}
