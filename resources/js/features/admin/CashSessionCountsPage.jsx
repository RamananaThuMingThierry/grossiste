import React, { useCallback, useEffect, useMemo, useState } from "react";
import axios from "axios";

const labels = { DRAFT: "Brouillon", SUBMITTED: "Soumis", VERIFIED: "Vérifié", REJECTED: "Rejeté" };
const typeLabels = { OPENING: "Ouverture", INTERMEDIATE: "Intermédiaire", CLOSING: "Clôture", VERIFICATION: "Vérification" };

function amount(value, currency) {
    return value === null || value === undefined ? "—" : `${Number(value).toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}`;
}

function requestError(error) {
    return Object.values(error.response?.data?.errors ?? {}).flat().join(" ") || error.response?.data?.message || "Une erreur est survenue.";
}

export function CashSessionCountsPage() {
    const [counts, setCounts] = useState([]);
    const [denominations, setDenominations] = useState([]);
    const [sessions, setSessions] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [selected, setSelected] = useState(null);
    const [viewCount, setViewCount] = useState(null);
    const [sessionId, setSessionId] = useState("");
    const [type, setType] = useState("INTERMEDIATE");
    const [quantities, setQuantities] = useState({});
    const [notes, setNotes] = useState("");
    const [error, setError] = useState("");
    const [saving, setSaving] = useState(false);

    const load = useCallback(async () => {
        try {
            const { data } = await axios.get("/api/admin/cash/counts");
            setCounts(data.counts);
            setDenominations(data.denominations);
            setSessions(data.sessions);
            setAbilities(data.abilities);
        } catch (requestErrorValue) {
            setError(requestError(requestErrorValue));
        }
    }, []);

    useEffect(() => { load(); }, [load]);

    const selectedSession = sessions.find((session) => session.encrypted_id === sessionId);
    const availableDenominations = useMemo(() => denominations.filter((denomination) => denomination.currency === selectedSession?.currency), [denominations, selectedSession]);

    function startCreate() {
        setSelected(null);
        setSessionId(sessions[0]?.encrypted_id ?? "");
        setType("INTERMEDIATE");
        setQuantities({});
        setNotes("");
        setError("");
    }

    function editCount(count) {
        setSelected(count);
        setSessionId(count.session.encrypted_id);
        setType(count.type);
        setNotes(count.notes ?? "");
        setQuantities(Object.fromEntries(count.items.map((item) => [item.denomination_encrypted_id, item.quantity])));
        setError("");
    }

    async function saveCount(event, submitAfter = false) {
        event?.preventDefault();
        setSaving(true);
        setError("");
        try {
            let count = selected;
            if (!count) {
                const { data } = await axios.post("/api/admin/cash/counts", { cash_session_encrypted_id: sessionId, type, notes });
                count = data.count;
            }
            const lineItems = availableDenominations.map((denomination) => ({ denomination_encrypted_id: denomination.encrypted_id, quantity: Number(quantities[denomination.encrypted_id] ?? 0) }));
            await axios.put("/api/admin/cash/counts", { encrypted_id: count.encrypted_id, items: lineItems, notes });
            if (submitAfter) {
                await axios.post("/api/admin/cash/counts/submit", { encrypted_id: count.encrypted_id });
                setSelected(null);
            } else {
                const { data } = await axios.get("/api/admin/cash/counts");
                setCounts(data.counts);
                setSelected(data.counts.find((item) => item.encrypted_id === count.encrypted_id) ?? null);
            }
            await load();
        } catch (requestErrorValue) {
            setError(requestError(requestErrorValue));
        } finally {
            setSaving(false);
        }
    }

    async function review(count, approve) {
        const reviewNotes = approve ? undefined : window.prompt("Motif du rejet du comptage :")?.trim();
        if (!approve && !reviewNotes) return;
        setSaving(true);
        setError("");
        try {
            await axios.post(`/api/admin/cash/counts/${approve ? "verify" : "reject"}`, { encrypted_id: count.encrypted_id, notes: reviewNotes });
            await load();
        } catch (requestErrorValue) {
            setError(requestError(requestErrorValue));
        } finally {
            setSaving(false);
        }
    }

    const editSession = selected ? sessions.find((session) => session.encrypted_id === selected.session.encrypted_id) : selectedSession;
    const editDenominations = denominations.filter((denomination) => denomination.currency === editSession?.currency);

    return (
        <section className="space-y-6">
            <header className="flex flex-wrap items-end justify-between gap-4">
                <div><h1 className="text-2xl font-semibold tracking-tight text-slate-950">Comptages de caisse</h1><p className="mt-2 text-sm text-slate-600">Saisissez les quantités par dénomination, puis soumettez le comptage pour la clôture ou la vérification.</p></div>
                {abilities.create && <button type="button" onClick={startCreate} disabled={!sessions.length} className="h-11 rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white disabled:opacity-50">Nouveau comptage</button>}
            </header>
            {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
            {denominations.length === 0 && <p className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Aucune dénomination active n’est configurée. Les comptages nécessitent d’abord la configuration des billets et pièces.</p>}
            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="overflow-x-auto"><table className="w-full min-w-[850px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Référence / session</th><th className="px-5 py-3">Type</th><th className="px-5 py-3">Compté</th><th className="px-5 py-3">Attendu / écart</th><th className="px-5 py-3">Statut</th><th className="px-5 py-3 text-right">Actions</th></tr></thead><tbody className="divide-y divide-slate-100">{counts.map((count) => <tr key={count.encrypted_id}><td className="px-5 py-4"><button type="button" onClick={() => setViewCount(count)} className="font-semibold text-slate-900 hover:text-emerald-800">{count.reference}</button><p className="mt-1 text-xs text-slate-500">{count.session.reference} · {count.session.register} · {count.counter}</p></td><td className="px-5 py-4">{typeLabels[count.type]}</td><td className="px-5 py-4">{amount(count.counted_amount, count.currency)}</td><td className="px-5 py-4">{amount(count.expected_amount, count.currency)}<p className="mt-1 text-xs text-slate-500">Écart : {amount(count.difference_amount, count.currency)}</p></td><td className="px-5 py-4"><span className="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{labels[count.status]}</span></td><td className="px-5 py-4 text-right"><div className="flex justify-end gap-2">{count.status === "DRAFT" && <button type="button" onClick={() => editCount(count)} className="font-semibold text-emerald-800">Saisir / soumettre</button>}{abilities.verify && count.status === "SUBMITTED" && <><button type="button" disabled={saving} onClick={() => review(count, true)} className="font-semibold text-emerald-800">Vérifier</button><button type="button" disabled={saving} onClick={() => review(count, false)} className="font-semibold text-rose-700">Rejeter</button></>}</div></td></tr>)}{counts.length === 0 && <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Aucun comptage enregistré.</td></tr>}</tbody></table></div>
            </div>

            {(sessionId || selected) && <div className="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) { setSessionId(""); setSelected(null); } }}><section role="dialog" aria-modal="true" aria-labelledby="cash-count-title" className="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl sm:p-8"><h2 id="cash-count-title" className="text-xl font-semibold text-slate-950">{selected ? `Modifier ${selected.reference}` : "Nouveau comptage"}</h2><form onSubmit={(event) => saveCount(event)} className="mt-5 space-y-4">
                {!selected && <div className="grid gap-4 sm:grid-cols-2"><label className="space-y-1.5 text-sm font-medium text-slate-700">Session ouverte<select required value={sessionId} onChange={(event) => { setSessionId(event.target.value); setQuantities({}); }} className="h-11 w-full rounded-lg border border-slate-300 px-3 font-normal">{sessions.map((session) => <option key={session.encrypted_id} value={session.encrypted_id}>{session.reference} · {session.register}</option>)}</select></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Type<select value={type} onChange={(event) => setType(event.target.value)} className="h-11 w-full rounded-lg border border-slate-300 px-3 font-normal">{Object.entries(typeLabels).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select></label></div>}
                <div className="overflow-hidden rounded-xl border border-slate-200"><table className="w-full text-sm"><thead className="bg-slate-50 text-left text-xs uppercase text-slate-500"><tr><th className="px-4 py-3">Dénomination</th><th className="px-4 py-3">Valeur</th><th className="px-4 py-3">Quantité</th></tr></thead><tbody className="divide-y divide-slate-100">{editDenominations.map((denomination) => <tr key={denomination.encrypted_id}><td className="px-4 py-3">{denomination.name}</td><td className="px-4 py-3">{amount(denomination.value, editSession?.currency)}</td><td className="px-4 py-2"><input aria-label={`Quantité ${denomination.name}`} type="number" min="0" step="1" value={quantities[denomination.encrypted_id] ?? 0} onChange={(event) => setQuantities((current) => ({ ...current, [denomination.encrypted_id]: event.target.value }))} className="h-10 w-28 rounded-lg border border-slate-300 px-3" /></td></tr>)}</tbody></table>{editDenominations.length === 0 && <p className="p-5 text-sm text-slate-600">Aucune dénomination active pour cette devise.</p>}</div>
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">Note<textarea rows="3" maxLength="5000" value={notes} onChange={(event) => setNotes(event.target.value)} className="w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" /></label>
                <div className="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" onClick={() => { setSessionId(""); setSelected(null); }} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-700">Fermer</button><button type="submit" disabled={saving || editDenominations.length === 0} className="h-10 rounded-lg border border-emerald-800 px-4 text-sm font-semibold text-emerald-800 disabled:opacity-50">Enregistrer</button><button type="button" disabled={saving || editDenominations.length === 0} onClick={() => saveCount(null, true)} className="h-10 rounded-lg bg-emerald-800 px-4 text-sm font-semibold text-white disabled:opacity-50">Soumettre</button></div>
            </form></section></div>}
            {viewCount && <div className="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setViewCount(null); }}><section role="dialog" aria-modal="true" aria-labelledby="cash-count-detail-title" className="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl sm:p-8"><h2 id="cash-count-detail-title" className="text-xl font-semibold text-slate-950">Détail du comptage {viewCount.reference}</h2><p className="mt-2 text-sm text-slate-600">{typeLabels[viewCount.type]} · {labels[viewCount.status]} · {viewCount.session.reference}</p><div className="mt-5 overflow-hidden rounded-xl border border-slate-200"><table className="w-full text-sm"><thead className="bg-slate-50 text-left text-xs uppercase text-slate-500"><tr><th className="px-4 py-3">Dénomination</th><th className="px-4 py-3">Valeur</th><th className="px-4 py-3">Quantité</th><th className="px-4 py-3">Total</th></tr></thead><tbody className="divide-y divide-slate-100">{viewCount.items.map((item, index) => <tr key={`${item.name}-${index}`}><td className="px-4 py-3">{item.name}</td><td className="px-4 py-3">{amount(item.value, viewCount.currency)}</td><td className="px-4 py-3">{item.quantity}</td><td className="px-4 py-3">{amount(item.total_amount, viewCount.currency)}</td></tr>)}</tbody></table></div><p className="mt-4 text-right text-sm font-semibold text-slate-900">Total compté : {amount(viewCount.counted_amount, viewCount.currency)}</p>{viewCount.notes && <p className="mt-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-700">{viewCount.notes}</p>}<div className="mt-5 flex justify-end"><button type="button" onClick={() => setViewCount(null)} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-700">Fermer</button></div></section></div>}
        </section>
    );
}
