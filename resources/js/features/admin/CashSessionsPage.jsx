import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";
import { Link } from "react-router-dom";

const initialMeta = { current_page: 1, last_page: 1, total: 0 };

function getRequestError(error) {
    return Object.values(error.response?.data?.errors ?? {}).flat().join(" ")
        || error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

function formatAmount(amount, currency) {
    if (amount === null || amount === undefined) {
        return "—";
    }

    return `${Number(amount).toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}`;
}

function formatDate(value) {
    if (!value) {
        return "—";
    }

    return new Intl.DateTimeFormat("fr-FR", { dateStyle: "short", timeStyle: "short" }).format(new Date(value));
}

const statusStyles = {
    OPEN: "bg-emerald-50 text-emerald-800",
    COUNTING: "bg-blue-50 text-blue-800",
    PENDING_VALIDATION: "bg-amber-50 text-amber-800",
    CLOSED: "bg-slate-100 text-slate-700",
    CANCELLED: "bg-rose-50 text-rose-800",
};

export function CashSessionsPage() {
    const [sessions, setSessions] = useState([]);
    const [registers, setRegisters] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [meta, setMeta] = useState(initialMeta);
    const [search, setSearch] = useState("");
    const [status, setStatus] = useState("");
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const [saving, setSaving] = useState(false);
    const [openModal, setOpenModal] = useState(false);
    const [closeSession, setCloseSession] = useState(null);
    const [closingCounts, setClosingCounts] = useState([]);
    const [openingForm, setOpeningForm] = useState({ register_encrypted_id: "", opening_amount: "0", opening_notes: "" });
    const [closingForm, setClosingForm] = useState({ cash_session_count_encrypted_id: "", closing_notes: "" });

    const loadSessions = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/cash/sessions", {
                params: { search, status: status || undefined, page, per_page: 20 },
            });
            setSessions(data.data);
            setMeta(data.meta);
            setAbilities(data.abilities);
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setLoading(false);
        }
    }, [page, search, status]);

    useEffect(() => {
        loadSessions();
    }, [loadSessions]);

    async function openSessionModal() {
        setError("");

        try {
            const { data } = await axios.get("/api/admin/cash/sessions/open-options");
            setRegisters(data.registers);
            setOpeningForm({
                register_encrypted_id: data.registers[0]?.encrypted_id ?? "",
                opening_amount: "0",
                opening_notes: "",
            });
            setOpenModal(true);
        } catch (requestError) {
            setError(getRequestError(requestError));
        }
    }

    async function submitOpenSession(event) {
        event.preventDefault();
        setSaving(true);
        setError("");

        try {
            await axios.post("/api/admin/cash/sessions", openingForm);
            setOpenModal(false);
            setPage(1);
            await loadSessions();
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setSaving(false);
        }
    }

    async function openCloseModal(cashSession) {
        setCloseSession(cashSession);
        setClosingForm({ cash_session_count_encrypted_id: "", closing_notes: "" });
        setError("");
        try {
            const { data } = await axios.get("/api/admin/cash/counts");
            const availableCounts = data.counts.filter((count) => count.session.encrypted_id === cashSession.encrypted_id && count.type === "CLOSING" && ["SUBMITTED", "VERIFIED"].includes(count.status));
            setClosingCounts(availableCounts);
            setClosingForm((current) => ({ ...current, cash_session_count_encrypted_id: availableCounts[0]?.encrypted_id ?? "" }));
        } catch (requestError) {
            setError(getRequestError(requestError));
        }
    }

    async function submitCloseSession(event) {
        event.preventDefault();
        if (!closeSession) {
            return;
        }

        setSaving(true);
        setError("");

        try {
            await axios.put("/api/admin/cash/sessions/close", {
                encrypted_id: closeSession.encrypted_id,
                ...closingForm,
            });
            setCloseSession(null);
            await loadSessions();
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setSaving(false);
        }
    }

    async function validateSession(cashSession) {
        if (!window.confirm(`Valider la clôture de la session ${cashSession.reference} ?`)) {
            return;
        }

        setSaving(true);
        setError("");

        try {
            await axios.post("/api/admin/cash/sessions/validate", { encrypted_id: cashSession.encrypted_id });
            await loadSessions();
        } catch (requestError) {
            setError(getRequestError(requestError));
        } finally {
            setSaving(false);
        }
    }

    async function cancelSession(cashSession) {
        const cancellationReason = window.prompt(`Motif d’annulation de la session ${cashSession.reference} :`);
        if (!cancellationReason?.trim()) {
            return;
        }

        setSaving(true);
        setError("");

        try {
            await axios.post("/api/admin/cash/sessions/cancel", {
                encrypted_id: cashSession.encrypted_id,
                cancellation_reason: cancellationReason.trim(),
            });
            await loadSessions();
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
                    <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Sessions de caisse</h1>
                    <p className="mt-2 text-sm text-slate-600">Ouvrez, clôturez et suivez les sessions de caisse.</p>
                </div>
                {abilities.open && !abilities.cashier && <button type="button" onClick={openSessionModal} className="h-11 rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white hover:bg-emerald-900">Ouvrir une session</button>}
                {abilities.cashier && <Link to="/cashier/session-start" className="h-11 rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-900">Démarrer ma session</Link>}
            </header>

            {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}

            <div className="flex flex-wrap gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <input
                    aria-label="Rechercher une session"
                    placeholder="Référence, caisse ou utilisateur"
                    value={search}
                    onChange={(event) => { setSearch(event.target.value); setPage(1); }}
                    className="h-10 min-w-64 flex-1 rounded-lg border border-slate-300 px-3 text-sm"
                />
                <select aria-label="Filtrer par statut" value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} className="h-10 rounded-lg border border-slate-300 px-3 text-sm">
                    <option value="">Tous les statuts</option>
                    <option value="OPEN">Ouverte</option>
                    <option value="COUNTING">Comptage en cours</option>
                    <option value="PENDING_VALIDATION">En attente de validation</option>
                    <option value="CLOSED">Clôturée</option>
                    <option value="CANCELLED">Annulée</option>
                </select>
            </div>

            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[1050px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-5 py-4">Session</th>
                                <th className="px-5 py-4">Caisse</th>
                                <th className="px-5 py-4">Utilisateur</th>
                                <th className="px-5 py-4">Ouverture</th>
                                <th className="px-5 py-4">Compté / attendu</th>
                                <th className="px-5 py-4">Statut</th>
                                <th className="px-5 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? (
                                <tr><td colSpan="7" className="px-5 py-12 text-center text-slate-500">Chargement des sessions…</td></tr>
                            ) : sessions.length === 0 ? (
                                <tr><td colSpan="7" className="px-5 py-12 text-center text-slate-500">Aucune session trouvée.</td></tr>
                            ) : sessions.map((cashSession) => (
                                <tr key={cashSession.encrypted_id}>
                                    <td className="px-5 py-4"><p className="font-semibold text-slate-900">{cashSession.reference}</p><p className="mt-1 text-xs text-slate-500">{formatDate(cashSession.closed_at || cashSession.opened_at)}</p></td>
                                    <td className="px-5 py-4"><p className="font-medium text-slate-800">{cashSession.cash_register?.name ?? "Caisse supprimée"}</p><p className="mt-1 text-xs text-slate-500">{cashSession.cash_register?.code} · {cashSession.cash_register?.warehouse}</p></td>
                                    <td className="px-5 py-4"><p className="font-medium text-slate-800">{cashSession.user?.name ?? "Utilisateur supprimé"}</p><p className="mt-1 text-xs text-slate-500">{cashSession.user?.matricule}</p></td>
                                    <td className="px-5 py-4">{formatAmount(cashSession.opening_amount, cashSession.currency)}</td>
                                    <td className="px-5 py-4"><p>{formatAmount(cashSession.counted_amount, cashSession.currency)}</p><p className="mt-1 text-xs text-slate-500">Attendu : {formatAmount(cashSession.expected_amount, cashSession.currency)}</p></td>
                                    <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${statusStyles[cashSession.status] ?? "bg-slate-100 text-slate-700"}`}>{cashSession.status_label}</span></td>
                                    <td className="px-5 py-4 text-right"><div className="flex justify-end gap-2">
                                        {abilities.close && ["OPEN", "COUNTING"].includes(cashSession.status) && <button type="button" disabled={saving} onClick={() => openCloseModal(cashSession)} className="rounded-md px-2 py-1 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 disabled:opacity-50">Clôturer</button>}
                                        {abilities.validate && cashSession.status === "PENDING_VALIDATION" && <button type="button" disabled={saving} onClick={() => validateSession(cashSession)} className="rounded-md px-2 py-1 text-sm font-semibold text-blue-700 hover:bg-blue-50 disabled:opacity-50">Valider</button>}
                                        {abilities.cancel && cashSession.status === "OPEN" && <button type="button" disabled={saving} onClick={() => cancelSession(cashSession)} className="rounded-md px-2 py-1 text-sm font-semibold text-rose-700 hover:bg-rose-50 disabled:opacity-50">Annuler</button>}
                                    </div></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div className="flex items-center justify-between border-t border-slate-100 px-5 py-3 text-sm text-slate-600">
                    <span>{meta.total} session(s)</span>
                    <div className="flex items-center gap-3">
                        <button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="disabled:opacity-40">Précédent</button>
                        <span>{meta.current_page} / {meta.last_page}</span>
                        <button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="disabled:opacity-40">Suivant</button>
                    </div>
                </div>
            </div>

            {openModal && <div className="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setOpenModal(false); }}><section role="dialog" aria-modal="true" aria-labelledby="open-cash-session-title" className="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl sm:p-8"><h2 id="open-cash-session-title" className="text-xl font-semibold text-slate-950">Ouvrir une session</h2><form onSubmit={submitOpenSession} className="mt-6 space-y-4">
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">Caisse<select required value={openingForm.register_encrypted_id} onChange={(event) => setOpeningForm((current) => ({ ...current, register_encrypted_id: event.target.value }))} className="h-11 w-full rounded-lg border border-slate-300 px-3 font-normal"><option value="">Choisir une caisse</option>{registers.map((register) => <option key={register.encrypted_id} value={register.encrypted_id}>{register.code} · {register.name}</option>)}</select></label>
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">Montant initial<input required min="0" step="0.01" type="number" value={openingForm.opening_amount} onChange={(event) => setOpeningForm((current) => ({ ...current, opening_amount: event.target.value }))} className="h-11 w-full rounded-lg border border-slate-300 px-3 font-normal" /></label>
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">Note d’ouverture<textarea rows="3" maxLength="5000" value={openingForm.opening_notes} onChange={(event) => setOpeningForm((current) => ({ ...current, opening_notes: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label>
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" onClick={() => setOpenModal(false)} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-700">Fermer</button><button disabled={saving || registers.length === 0} className="h-10 rounded-lg bg-emerald-800 px-4 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Ouverture…" : "Ouvrir la session"}</button></div>
                {error && <p role="alert" className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">{error}</p>}
            </form></section></div>}

            {closeSession && <div className="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setCloseSession(null); }}><section role="dialog" aria-modal="true" aria-labelledby="close-cash-session-title" className="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl sm:p-8"><h2 id="close-cash-session-title" className="text-xl font-semibold text-slate-950">Clôturer {closeSession.reference}</h2><p className="mt-2 text-sm text-slate-600">Le montant attendu sera calculé à partir du montant initial et des mouvements enregistrés.</p><form onSubmit={submitCloseSession} className="mt-6 space-y-4">
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">Comptage de clôture soumis<select required value={closingForm.cash_session_count_encrypted_id} onChange={(event) => setClosingForm((current) => ({ ...current, cash_session_count_encrypted_id: event.target.value }))} className="h-11 w-full rounded-lg border border-slate-300 px-3 font-normal"><option value="">Sélectionner un comptage soumis</option>{closingCounts.map((count) => <option key={count.encrypted_id} value={count.encrypted_id}>{count.reference} · {formatAmount(count.counted_amount, count.currency)}</option>)}</select>{closingCounts.length === 0 && <span className="block text-xs font-normal">Créez et soumettez d’abord un comptage de type Clôture pour cette session.</span>}</label>
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">Note de clôture<textarea rows="3" maxLength="5000" value={closingForm.closing_notes} onChange={(event) => setClosingForm((current) => ({ ...current, closing_notes: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label>
                {error && <p role="alert" className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">{error}</p>}
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" onClick={() => setCloseSession(null)} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-700">Retour</button><button disabled={saving || closingCounts.length === 0} className="h-10 rounded-lg bg-emerald-800 px-4 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Clôture…" : "Confirmer la clôture"}</button></div>
            </form></section></div>}
        </section>
    );
}
