import React, { useEffect, useId, useRef, useState } from "react";
import axios from "axios";
import { CreateInventoryForm, formatStockDate, StockOperationStatus } from "./ProductStockInventoryDialog";
import { formatQuantity, StockQuantityVariation } from "./StockQuantityVariation";
import { requestErrorMessage } from "./requestErrorMessage";

const endpoint = "/api/admin/categories/products/inventories/full";
const pageSize = 25;
const validQuantity = /^\d{1,12}([.,]\d{1,6})?$/;
const fieldClass = "w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900";
const primaryClass = "rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-50";
const secondaryClass = "rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50";

function countValues(item) {
    return { counted_quantity: item.counted_quantity ?? "", damaged_quantity: item.damaged_quantity ?? "", notes: item.notes ?? "" };
}

function hasValidQuantities({ counted_quantity, damaged_quantity }) {
    return validQuantity.test(counted_quantity) && validQuantity.test(damaged_quantity);
}

function FullCountTable({ items, drafts, editing, onEdit }) {
    const [search, setSearch] = useState("");
    const [page, setPage] = useState(1);
    const searchTerm = search.trim().toLocaleLowerCase("fr");
    const matching = items.filter(({ product }) => `${product.name} ${product.code}`.toLocaleLowerCase("fr").includes(searchTerm));
    const lastPage = Math.max(1, Math.ceil(matching.length / pageSize));
    const visible = matching.slice((page - 1) * pageSize, page * pageSize);
    const columns = ["Produit", "Disponible attendu", "Disponible compté", "Endommagé attendu", "Endommagé compté", "Écart enregistré", "Notes"];

    function quantityCell(item, values, key, label) {
        return editing ? (
            <input
                aria-label={`${label} pour ${item.product.code}`}
                inputMode="decimal"
                maxLength={19}
                value={values[key]}
                onChange={(event) => onEdit(item, key, event.target.value)}
                className={`${fieldClass} min-w-28 text-right tabular-nums`}
            />
        ) : formatQuantity(values[key]);
    }

    return (
        <div className="space-y-3">
            <input type="search" aria-label="Rechercher un produit à inventorier" placeholder="Rechercher par nom ou code produit…" value={search} onChange={(event) => {
                setSearch(event.target.value);
                setPage(1);
            }} className={fieldClass} />
            <div className="overflow-x-auto rounded-lg border border-slate-200">
                <table aria-label="Produits de l’inventaire" className="w-full min-w-[900px] text-left text-sm">
                    <thead className="bg-slate-50 text-slate-700">
                        <tr>{columns.map((column) => <th key={column} scope="col" className="px-3 py-2">{column}</th>)}</tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 text-slate-700">
                        {visible.length === 0 && <tr><td colSpan={columns.length} className="p-6 text-center text-slate-500">Aucun produit trouvé.</td></tr>}
                        {visible.map((item) => {
                            const values = drafts[item.id] ?? countValues(item);

                            return (
                                <tr key={item.id}>
                                    <th scope="row" className="min-w-40 px-3 py-2 text-slate-950">
                                        {item.product.name}
                                        <div className="mt-1 font-mono text-xs font-normal text-slate-500">{item.product.code}{item.product.base_unit && ` · ${item.product.base_unit}`}</div>
                                    </th>
                                    <td className="px-3 py-2 tabular-nums">{formatQuantity(item.expected_quantity)}</td>
                                    <td className="px-3 py-2 tabular-nums">{quantityCell(item, values, "counted_quantity", "Quantité disponible comptée")}</td>
                                    <td className="px-3 py-2 tabular-nums">{formatQuantity(item.expected_damaged_quantity)}</td>
                                    <td className="px-3 py-2 tabular-nums">{quantityCell(item, values, "damaged_quantity", "Quantité endommagée comptée")}</td>
                                    <td className="px-3 py-2"><StockQuantityVariation quantity={item.variance} /></td>
                                    <td className="min-w-40 px-3 py-2">
                                        {editing ? <input aria-label={`Notes de comptage pour ${item.product.code}`} maxLength={10000} value={values.notes} onChange={(event) => onEdit(item, "notes", event.target.value)} className={fieldClass} /> : values.notes || "—"}
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>
            {lastPage > 1 && <nav aria-label="Pagination des produits à inventorier" className="flex flex-wrap items-center justify-between gap-2 text-sm text-slate-600">
                <span>Page {page} sur {lastPage}</span>
                <div className="flex gap-2">
                    <button type="button" disabled={page === 1} onClick={() => setPage(page - 1)} className={secondaryClass}>Précédent</button>
                    <button type="button" disabled={page === lastPage} onClick={() => setPage(page + 1)} className={secondaryClass}>Suivant</button>
                </div>
            </nav>}
        </div>
    );
}

export function FullStockInventoryDialog({ initialInventory = null, warehouses = [], readOnly = false, onClose, onSaved }) {
    const dialogRef = useRef(null);
    const titleId = useId();
    const [inventory, setInventory] = useState(initialInventory);
    const [drafts, setDrafts] = useState({});
    const [saving, setSaving] = useState(false);
    const [cancelling, setCancelling] = useState(false);
    const [error, setError] = useState("");
    const [message, setMessage] = useState("");
    const canCancel = !readOnly && ["DRAFT", "IN_PROGRESS", "PENDING_VALIDATION"].includes(inventory?.status);
    const canCount = canCancel && inventory.warehouse_available;
    const editing = canCount && inventory.status === "IN_PROGRESS" && !cancelling;
    const counted = inventory?.items.filter((item) => hasValidQuantities(drafts[item.id] ?? countValues(item))).length ?? 0;
    const complete = counted > 0 && counted === inventory?.items.length;

    useEffect(() => {
        const dialog = dialogRef.current;
        dialog.showModal();
        return () => dialog.close();
    }, []);

    async function save(fields) {
        if (saving) return;

        setSaving(true);
        setError("");
        setMessage("");
        try {
            const { data } = await axios({
                method: inventory ? "put" : "post",
                url: endpoint,
                data: { ...fields, inventory_encrypted_id: inventory?.inventory_encrypted_id },
            });
            setInventory(data.inventory);
            setDrafts({});
            setCancelling(false);
            setMessage(data.message);
            onSaved();
        } catch (requestError) {
            setError(requestErrorMessage(requestError, "Impossible d’enregistrer l’inventaire."));
        } finally {
            setSaving(false);
        }
    }

    function editCount(item, key, value) {
        setDrafts((current) => ({ ...current, [item.id]: { ...(current[item.id] ?? countValues(item)), [key]: value } }));
    }

    function saveCounts(action) {
        const changed = inventory.items.filter((item) => drafts[item.id]);
        const invalid = changed.find((item) => !hasValidQuantities(drafts[item.id]));
        if (invalid) {
            setError(`Vérifiez les deux quantités comptées pour ${invalid.product.name} (${invalid.product.code}).`);
            return;
        }

        save({
            action,
            counts: changed.map(({ id }) => ({
                ...drafts[id],
                id,
                counted_quantity: drafts[id].counted_quantity.replace(",", "."),
                damaged_quantity: drafts[id].damaged_quantity.replace(",", "."),
            })),
        });
    }

    return (
        <dialog ref={dialogRef} aria-labelledby={titleId} onCancel={(event) => {
            event.preventDefault();
            if (!saving) onClose();
        }} className={`m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] overflow-y-auto rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-950/50 ${inventory ? "max-w-6xl" : "max-w-2xl"}`}>
            <div className="space-y-4" aria-busy={saving}>
                <header className="flex flex-wrap items-start justify-between gap-3">
                    <div className="min-w-0">
                        <h2 id={titleId} className="wrap-break-word text-lg font-semibold text-slate-950">{inventory?.name || inventory?.reference || "Nouvel inventaire complet"}</h2>
                        {inventory && <p className="mt-1 text-sm text-slate-600">{inventory.warehouse?.name} · {formatStockDate(inventory.inventory_date)}</p>}
                    </div>
                    <button type="button" onClick={onClose} disabled={saving} className={secondaryClass}>Fermer</button>
                </header>

                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
                {message && <p role="status" className="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{message}</p>}
                {!inventory && (
                    <>
                        <p className="text-sm text-slate-600">Tous les produits suivis en stock seront ajoutés au comptage de cet entrepôt.</p>
                        {!warehouses.length && <p className="text-sm text-slate-600">Aucun entrepôt actif disponible.</p>}
                        <CreateInventoryForm warehouses={warehouses} saving={saving} submitLabel="Démarrer l’inventaire" onSubmit={(event) => {
                            event.preventDefault();
                            save(Object.fromEntries(new FormData(event.currentTarget)));
                        }} />
                    </>
                )}
                {inventory && (
                    <fieldset disabled={saving} className="min-w-0 space-y-4">
                        <div className="flex flex-wrap items-center gap-3">
                            <StockOperationStatus status={inventory.status} label={inventory.status_label} />
                            <span className="text-sm text-slate-600">{counted} / {inventory.items.length} produits comptés</span>
                        </div>
                        {inventory.notes && <p className="wrap-break-word text-sm whitespace-pre-wrap text-slate-700">{inventory.notes}</p>}
                        {canCancel && !canCount && <p className="text-sm text-slate-600">Cet entrepôt est indisponible pour le comptage.</p>}
                        {inventory.cancellation_reason && <p className="wrap-break-word text-sm text-slate-700">Motif d’annulation · {inventory.cancellation_reason}</p>}
                        <FullCountTable items={inventory.items} drafts={drafts} editing={editing} onEdit={editCount} />

                        {cancelling ? (
                            <form onSubmit={(event) => {
                                event.preventDefault();
                                save({ action: "cancel", ...Object.fromEntries(new FormData(event.currentTarget)) });
                            }} className="space-y-3 border-t border-slate-100 pt-4">
                                <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                                    Motif d’annulation
                                    <textarea name="cancellation_reason" required rows={2} maxLength={1000} className={fieldClass} />
                                </label>
                                <div className="flex flex-wrap justify-end gap-2">
                                    <button type="button" onClick={() => setCancelling(false)} className={secondaryClass}>Retour</button>
                                    <button type="submit" className="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800">Confirmer l’annulation</button>
                                </div>
                            </form>
                        ) : canCancel && (
                            <div className="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4">
                                <button type="button" onClick={() => setCancelling(true)} className="mr-auto rounded-lg px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Annuler l’inventaire</button>
                                {editing && <>
                                    <button type="button" disabled={Object.keys(drafts).length === 0} onClick={() => saveCounts("count")} className={secondaryClass}>Enregistrer le comptage</button>
                                    <button type="button" disabled={!complete} onClick={() => saveCounts("submit")} className={primaryClass}>Soumettre pour validation</button>
                                </>}
                                {canCount && inventory.status === "DRAFT" && <button type="button" onClick={() => save({ action: "start" })} className={primaryClass}>Démarrer le comptage</button>}
                                {canCount && inventory.status === "PENDING_VALIDATION" && <>
                                    <button type="button" onClick={() => save({ action: "recount" })} className={secondaryClass}>Reprendre le comptage</button>
                                    <button type="button" onClick={() => save({ action: "validate" })} className={primaryClass}>Valider et mettre à jour le stock</button>
                                </>}
                            </div>
                        )}
                    </fieldset>
                )}
            </div>
        </dialog>
    );
}
