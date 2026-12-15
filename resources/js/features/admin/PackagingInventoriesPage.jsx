import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";

const numberFormatter = new Intl.NumberFormat("fr-FR");
const dateFormatter = new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium" });

function localDateInputValue() {
    const currentDate = new Date();
    const localOffset = currentDate.getTimezoneOffset() * 60 * 1000;

    return new Date(currentDate.getTime() - localOffset).toISOString().slice(0, 10);
}

const emptyInventoryForm = { warehouse_encrypted_id: "", inventory_date: localDateInputValue(), notes: "" };

function requestErrorMessage(error) {
    const validationErrors = error.response?.data?.errors;

    return validationErrors
        ? Object.values(validationErrors).flat().join(" ")
        : error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

function inventoryStatusClass(status) {
    const classes = {
        DRAFT: "bg-slate-100 text-slate-700",
        IN_PROGRESS: "bg-blue-50 text-blue-800",
        PENDING_VALIDATION: "bg-amber-50 text-amber-800",
        VALIDATED: "bg-emerald-50 text-emerald-800",
        CANCELLED: "bg-rose-50 text-rose-800",
    };

    return classes[status] ?? "bg-slate-100 text-slate-700";
}

export function PackagingInventoriesPage() {
    const [inventories, setInventories] = useState([]);
    const [warehouses, setWarehouses] = useState([]);
    const [statuses, setStatuses] = useState([]);
    const [conditions, setConditions] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [warehouseEncryptedId, setWarehouseEncryptedId] = useState("");
    const [status, setStatus] = useState("");
    const [perPage, setPerPage] = useState(10);
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const [inventoryModalOpen, setInventoryModalOpen] = useState(false);
    const [inventoryForm, setInventoryForm] = useState(emptyInventoryForm);
    const [savingInventory, setSavingInventory] = useState(false);
    const [selectedInventory, setSelectedInventory] = useState(null);
    const [detailLoading, setDetailLoading] = useState(false);
    const [detailError, setDetailError] = useState("");
    const [countDraft, setCountDraft] = useState({});
    const [savingCounts, setSavingCounts] = useState(false);
    const [actionLoading, setActionLoading] = useState(false);
    const [cancelModalOpen, setCancelModalOpen] = useState(false);
    const [cancelReason, setCancelReason] = useState("");

    const loadInventories = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/packaging-inventories", {
                params: {
                    search: search || undefined,
                    warehouse_encrypted_id: warehouseEncryptedId || undefined,
                    status: status || undefined,
                    per_page: perPage,
                    page,
                },
            });

            setInventories(data.data);
            setWarehouses(data.warehouses);
            setStatuses(data.statuses);
            setConditions(data.conditions);
            setAbilities(data.abilities);
            setMeta(data.meta);
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [page, perPage, search, status, warehouseEncryptedId]);

    useEffect(() => {
        loadInventories();
    }, [loadInventories]);

    async function openInventory(inventory) {
        setSelectedInventory(null);
        setDetailError("");
        setDetailLoading(true);

        try {
            const { data } = await axios.get(`/api/admin/packaging-inventories/${inventory.encrypted_id}`);
            setSelectedInventory(data.inventory);
            setCountDraft(Object.fromEntries(data.inventory.items.map((item) => [
                item.encrypted_id,
                item.counted_quantity === null ? "" : String(item.counted_quantity),
            ])));
        } catch (requestError) {
            setDetailError(requestErrorMessage(requestError));
        } finally {
            setDetailLoading(false);
        }
    }

    async function reloadSelectedInventory(encryptedId) {
        const { data } = await axios.get(`/api/admin/packaging-inventories/${encryptedId}`);
        setSelectedInventory(data.inventory);
        setCountDraft(Object.fromEntries(data.inventory.items.map((item) => [
            item.encrypted_id,
            item.counted_quantity === null ? "" : String(item.counted_quantity),
        ])));
        await loadInventories();
    }

    async function createInventory(event) {
        event.preventDefault();
        setSavingInventory(true);
        setError("");

        try {
            const { data } = await axios.post("/api/admin/packaging-inventories", inventoryForm);
            setInventoryModalOpen(false);
            setInventoryForm({ ...emptyInventoryForm, inventory_date: localDateInputValue() });
            await loadInventories();
            await openInventory(data.inventory);
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setSavingInventory(false);
        }
    }

    async function startInventory() {
        if (!selectedInventory) return;
        setActionLoading(true);
        setDetailError("");

        try {
            await axios.post(`/api/admin/packaging-inventories/${selectedInventory.encrypted_id}/start`);
            await reloadSelectedInventory(selectedInventory.encrypted_id);
        } catch (requestError) {
            setDetailError(requestErrorMessage(requestError));
        } finally {
            setActionLoading(false);
        }
    }

    async function saveCounts() {
        if (!selectedInventory) return;
        const items = selectedInventory.items
            .filter((item) => countDraft[item.encrypted_id] !== "")
            .map((item) => ({
                encrypted_id: item.encrypted_id,
                counted_quantity: Number(countDraft[item.encrypted_id]),
                notes: item.notes,
            }));

        if (items.length === 0) {
            setDetailError("Saisissez au moins une quantité comptée.");
            return;
        }

        setSavingCounts(true);
        setDetailError("");

        try {
            await axios.put(`/api/admin/packaging-inventories/${selectedInventory.encrypted_id}/counts`, { items });
            await reloadSelectedInventory(selectedInventory.encrypted_id);
        } catch (requestError) {
            setDetailError(requestErrorMessage(requestError));
        } finally {
            setSavingCounts(false);
        }
    }

    async function submitInventory() {
        if (!selectedInventory) return;
        setActionLoading(true);
        setDetailError("");

        try {
            await axios.post(`/api/admin/packaging-inventories/${selectedInventory.encrypted_id}/submit`);
            await reloadSelectedInventory(selectedInventory.encrypted_id);
        } catch (requestError) {
            setDetailError(requestErrorMessage(requestError));
        } finally {
            setActionLoading(false);
        }
    }

    async function validateInventory() {
        if (!selectedInventory) return;
        setActionLoading(true);
        setDetailError("");

        try {
            await axios.post(`/api/admin/packaging-inventories/${selectedInventory.encrypted_id}/validate`);
            await reloadSelectedInventory(selectedInventory.encrypted_id);
        } catch (requestError) {
            setDetailError(requestErrorMessage(requestError));
        } finally {
            setActionLoading(false);
        }
    }

    async function cancelInventory(event) {
        event.preventDefault();
        if (!selectedInventory) return;
        setActionLoading(true);
        setDetailError("");

        try {
            await axios.post(`/api/admin/packaging-inventories/${selectedInventory.encrypted_id}/cancel`, {
                cancellation_reason: cancelReason,
            });
            setCancelModalOpen(false);
            setCancelReason("");
            await reloadSelectedInventory(selectedInventory.encrypted_id);
        } catch (requestError) {
            setDetailError(requestErrorMessage(requestError));
        } finally {
            setActionLoading(false);
        }
    }

    function closeInventoryModal() {
        setSelectedInventory(null);
        setDetailError("");
        setCancelModalOpen(false);
    }

    const canSubmitInventory = selectedInventory
        && selectedInventory.items_count > 0
        && selectedInventory.counted_items_count === selectedInventory.items_count;

    return (
        <section className="space-y-6">
            <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Inventaires des emballages</h1>
                    <p className="mt-2 text-sm text-slate-600">Préparez les inventaires par dépôt, saisissez les comptages et validez les écarts.</p>
                </div>
                {abilities.create && <button type="button" onClick={() => setInventoryModalOpen(true)} className="rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-900">Nouvel inventaire</button>}
            </div>

            <div className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center">
                <input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Rechercher une référence ou un dépôt…" aria-label="Rechercher un inventaire" className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" />
                <select aria-label="Filtrer par dépôt" value={warehouseEncryptedId} onChange={(event) => { setWarehouseEncryptedId(event.target.value); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                    <option value="">Tous les dépôts</option>
                    {warehouses.map((warehouse) => <option key={warehouse.encrypted_id} value={warehouse.encrypted_id}>{warehouse.name}</option>)}
                </select>
                <select aria-label="Filtrer par statut" value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                    <option value="">Tous les statuts</option>
                    {statuses.map((inventoryStatus) => <option key={inventoryStatus.value} value={inventoryStatus.value}>{inventoryStatus.label}</option>)}
                </select>
                <select aria-label="Nombre de lignes" value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                    {[10, 20, 50, 100].map((count) => <option key={count} value={count}>{count} lignes</option>)}
                </select>
            </div>

            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[900px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Référence / date</th><th className="px-5 py-3">Dépôt</th><th className="px-5 py-3">Statut</th><th className="px-5 py-3">Comptages</th><th className="px-5 py-3">Créé par</th><th className="px-5 py-3 text-right">Action</th></tr></thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Chargement des inventaires…</td></tr>
                                : inventories.length === 0 ? <tr><td colSpan="6" className="px-5 py-12 text-center text-slate-500">Aucun inventaire trouvé.</td></tr>
                                    : inventories.map((inventory) => <tr key={inventory.encrypted_id}>
                                        <td className="px-5 py-4"><p className="font-semibold text-slate-900">{inventory.reference}</p><p className="mt-1 text-xs text-slate-500">{inventory.inventory_date ? dateFormatter.format(new Date(`${inventory.inventory_date}T00:00:00`)) : "Date inconnue"}</p></td>
                                        <td className="px-5 py-4"><p className="font-medium text-slate-900">{inventory.warehouse.name}</p><p className="mt-1 text-xs text-slate-500">{inventory.warehouse.code ?? "—"}</p></td>
                                        <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${inventoryStatusClass(inventory.status)}`}>{inventory.status_label}</span></td>
                                        <td className="px-5 py-4 tabular-nums text-slate-700">{numberFormatter.format(inventory.counted_items_count)} / {numberFormatter.format(inventory.items_count)}</td>
                                        <td className="px-5 py-4 text-slate-600">{inventory.created_by}</td>
                                        <td className="px-5 py-4 text-right"><button type="button" onClick={() => openInventory(inventory)} className="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Ouvrir</button></td>
                                    </tr>)}
                        </tbody>
                    </table>
                </div>
                <div className="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600">
                    <span>{meta.total} inventaire(s) · page {meta.current_page} sur {meta.last_page}</span>
                    <div className="flex gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div>
                </div>
            </div>

            {inventoryModalOpen && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget && !savingInventory) setInventoryModalOpen(false); }}>
                <section role="dialog" aria-modal="true" aria-labelledby="inventory-create-title" className="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl">
                    <h2 id="inventory-create-title" className="text-xl font-semibold text-slate-950">Nouvel inventaire</h2>
                    <p className="mt-1 text-sm text-slate-500">Les quantités attendues seront reprises du stock actuel du dépôt.</p>
                    <form onSubmit={createInventory} className="mt-5 space-y-4">
                        <label className="block space-y-1.5 text-sm font-medium text-slate-700">Dépôt<select required value={inventoryForm.warehouse_encrypted_id} onChange={(event) => setInventoryForm((current) => ({ ...current, warehouse_encrypted_id: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"><option value="">Sélectionner un dépôt</option>{warehouses.map((warehouse) => <option key={warehouse.encrypted_id} value={warehouse.encrypted_id}>{warehouse.name}</option>)}</select></label>
                        <label className="block space-y-1.5 text-sm font-medium text-slate-700">Date de l’inventaire<input required type="date" value={inventoryForm.inventory_date} onChange={(event) => setInventoryForm((current) => ({ ...current, inventory_date: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal" /></label>
                        <label className="block space-y-1.5 text-sm font-medium text-slate-700">Notes<textarea rows="3" maxLength="10000" value={inventoryForm.notes} onChange={(event) => setInventoryForm((current) => ({ ...current, notes: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal" /></label>
                        {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
                        <div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" disabled={savingInventory} onClick={() => setInventoryModalOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="submit" disabled={savingInventory} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{savingInventory ? "Création…" : "Créer l’inventaire"}</button></div>
                    </form>
                </section>
            </div>}

            {detailLoading && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"><div className="rounded-xl bg-white px-6 py-4 text-sm text-slate-600 shadow-xl">Chargement de l’inventaire…</div></div>}

            {detailError && !detailLoading && !selectedInventory && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="presentation">
                <section role="alertdialog" aria-modal="true" aria-labelledby="inventory-detail-error-title" className="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
                    <h2 id="inventory-detail-error-title" className="text-lg font-semibold text-slate-950">Impossible d’ouvrir l’inventaire</h2>
                    <p className="mt-2 text-sm text-rose-700">{detailError}</p>
                    <div className="mt-5 flex justify-end gap-3">
                        <button type="button" onClick={closeInventoryModal} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Fermer</button>
                    </div>
                </section>
            </div>}

            {selectedInventory && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-3 sm:p-5" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget && !actionLoading && !savingCounts) closeInventoryModal(); }}>
                <section role="dialog" aria-modal="true" aria-labelledby="inventory-detail-title" className="max-h-[94vh] w-full max-w-6xl overflow-hidden rounded-2xl bg-white shadow-xl">
                    <div className="flex items-start justify-between gap-4 border-b border-slate-100 p-5 sm:p-6"><div><div className="flex flex-wrap items-center gap-3"><h2 id="inventory-detail-title" className="text-xl font-semibold text-slate-950">{selectedInventory.reference}</h2><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${inventoryStatusClass(selectedInventory.status)}`}>{selectedInventory.status_label}</span></div><p className="mt-2 text-sm text-slate-500">{selectedInventory.warehouse.name} · {selectedInventory.inventory_date}</p></div><button type="button" onClick={closeInventoryModal} aria-label="Fermer" className="rounded-lg px-2 py-1 text-2xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-700">×</button></div>
                    <div className="max-h-[calc(94vh-180px)] overflow-auto p-5 sm:p-6">
                        {detailError && <p role="alert" className="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{detailError}</p>}
                        {selectedInventory.notes && <p className="mb-4 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-600">{selectedInventory.notes}</p>}
                        {selectedInventory.status === "CANCELLED" && selectedInventory.cancellation_reason && <p className="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">Motif d’annulation : {selectedInventory.cancellation_reason}</p>}
                        {selectedInventory.status === "VALIDATED" && <p className="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Validé par {selectedInventory.validated_by ?? "—"} le {selectedInventory.validated_at ? dateFormatter.format(new Date(selectedInventory.validated_at)) : "—"}. Les écarts ont été reportés au stock.</p>}
                        <div className="mb-4 flex flex-wrap items-center justify-between gap-2"><p className="text-sm font-medium text-slate-700">Comptages saisis : {numberFormatter.format(selectedInventory.counted_items_count)} / {numberFormatter.format(selectedInventory.items_count)}</p>{selectedInventory.status === "IN_PROGRESS" && <p className="text-xs text-slate-500">Saisissez zéro si aucun emballage n’a été trouvé.</p>}</div>
                        <div className="overflow-x-auto rounded-xl border border-slate-200"><table className="w-full min-w-[760px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-4 py-3">Emballage</th><th className="px-4 py-3">État</th><th className="px-4 py-3 text-right">Attendu</th><th className="px-4 py-3 text-right">Compté</th><th className="px-4 py-3 text-right">Écart</th><th className="px-4 py-3">Saisi par</th></tr></thead><tbody className="divide-y divide-slate-100">{selectedInventory.items.map((item) => {
                            const draftValue = countDraft[item.encrypted_id] ?? "";
                            const variance = draftValue === "" ? item.variance : Number(draftValue) - item.expected_quantity;

                            return <tr key={item.encrypted_id}><td className="px-4 py-3"><p className="font-medium text-slate-900">{item.packaging.name}</p><p className="mt-1 text-xs text-slate-500">{item.packaging.code ?? "—"}{item.packaging.size ? ` · ${item.packaging.size}` : ""}</p></td><td className="px-4 py-3 text-slate-700">{item.condition_label}</td><td className="px-4 py-3 text-right tabular-nums">{numberFormatter.format(item.expected_quantity)}</td><td className="px-4 py-3 text-right">{selectedInventory.status === "IN_PROGRESS" && abilities.count ? <input type="number" min="0" step="1" aria-label={`Quantité comptée : ${item.packaging.name}, ${item.condition_label}`} value={draftValue} onChange={(event) => setCountDraft((current) => ({ ...current, [item.encrypted_id]: event.target.value }))} className="w-28 rounded-lg border border-slate-300 px-2 py-1.5 text-right tabular-nums" /> : <span className="tabular-nums">{item.counted_quantity === null ? "—" : numberFormatter.format(item.counted_quantity)}</span>}</td><td className={`px-4 py-3 text-right font-medium tabular-nums ${variance === null || variance === 0 ? "text-slate-500" : variance > 0 ? "text-emerald-700" : "text-rose-700"}`}>{variance === null ? "—" : variance > 0 ? `+${numberFormatter.format(variance)}` : numberFormatter.format(variance)}</td><td className="px-4 py-3 text-slate-600">{item.counted_by ?? "—"}</td></tr>;
                        })}</tbody></table></div>
                    </div>
                    <div className="flex flex-wrap justify-end gap-2 border-t border-slate-100 p-4 sm:p-5">
                        {abilities.cancel && !["VALIDATED", "CANCELLED"].includes(selectedInventory.status) && <button type="button" disabled={actionLoading} onClick={() => { setCancelReason(""); setCancelModalOpen(true); }} className="mr-auto rounded-lg border border-rose-200 px-4 py-2 text-sm font-medium text-rose-700 hover:bg-rose-50">Annuler l’inventaire</button>}
                        {selectedInventory.status === "DRAFT" && abilities.update && <button type="button" disabled={actionLoading} onClick={startInventory} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 disabled:opacity-50">{actionLoading ? "Démarrage…" : "Démarrer le comptage"}</button>}
                        {selectedInventory.status === "IN_PROGRESS" && abilities.count && <button type="button" disabled={savingCounts || actionLoading} onClick={saveCounts} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50">{savingCounts ? "Enregistrement…" : "Enregistrer les comptages"}</button>}
                        {selectedInventory.status === "IN_PROGRESS" && abilities.update && <button type="button" disabled={!canSubmitInventory || actionLoading || savingCounts} onClick={submitInventory} className="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700 disabled:opacity-50">Soumettre à validation</button>}
                        {selectedInventory.status === "PENDING_VALIDATION" && abilities.validate && <button type="button" disabled={actionLoading} onClick={validateInventory} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-50">{actionLoading ? "Validation…" : "Valider et appliquer les écarts"}</button>}
                    </div>
                </section>
            </div>}

            {cancelModalOpen && selectedInventory && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget && !actionLoading) setCancelModalOpen(false); }}>
                <section role="dialog" aria-modal="true" aria-labelledby="inventory-cancel-title" className="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
                    <h2 id="inventory-cancel-title" className="text-xl font-semibold text-slate-950">Annuler l’inventaire</h2>
                    <p className="mt-1 text-sm text-slate-500">Cette action est définitive et ne modifie pas le stock.</p>
                    <form onSubmit={cancelInventory} className="mt-5 space-y-4"><label className="block space-y-1.5 text-sm font-medium text-slate-700">Motif d’annulation<textarea required minLength="3" maxLength="10000" rows="3" value={cancelReason} onChange={(event) => setCancelReason(event.target.value)} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal" /></label><div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" disabled={actionLoading} onClick={() => setCancelModalOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Retour</button><button type="submit" disabled={actionLoading} className="rounded-lg bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800 disabled:opacity-60">Confirmer l’annulation</button></div></form>
                </section>
            </div>}
        </section>
    );
}
