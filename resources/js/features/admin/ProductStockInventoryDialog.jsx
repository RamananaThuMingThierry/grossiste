import React, { useEffect, useRef, useState } from "react";
import axios from "axios";
import { requestErrorMessage } from "./requestErrorMessage";

const statusClasses = {
    DRAFT: "bg-slate-100 text-slate-700",
    IN_PROGRESS: "bg-blue-50 text-blue-800",
    PENDING_VALIDATION: "bg-amber-50 text-amber-900",
    VALIDATED: "bg-emerald-50 text-emerald-800",
    CANCELLED: "bg-red-50 text-red-800",
};
const fieldClass = "block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900";
const primaryClass = "rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60";
const secondaryClass = "rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60";
const quantityFormatter = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 6 });
const dateFormatter = new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeZone: "UTC" });

export function formatStockDate(value) {
    return dateFormatter.format(new Date(`${value}T00:00:00Z`));
}

export function StockOperationStatus({ status, label }) {
    return <span className={`inline-block rounded-full px-2.5 py-1 text-xs font-semibold ${statusClasses[status]}`}>{label}</span>;
}

export function CreateInventoryForm({ warehouses, saving, onSubmit, submitLabel = "Créer l’inventaire" }) {
    return (
        <form onSubmit={onSubmit}>
            <fieldset disabled={saving} className="space-y-4">
                <div className="grid gap-4 sm:grid-cols-2">
                    <label className="space-y-1.5 text-sm font-medium text-slate-700">
                        Entrepôt
                        <select name="warehouse_encrypted_id" defaultValue={warehouses.length === 1 ? warehouses[0].encrypted_id : ""} required className={fieldClass}>
                            <option value="" disabled>Sélectionner un entrepôt</option>
                            {warehouses.map((warehouse) => <option key={warehouse.code} value={warehouse.encrypted_id}>{warehouse.name} ({warehouse.code})</option>)}
                        </select>
                    </label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700">
                        Date de l’inventaire
                        <input name="inventory_date" type="date" required className={fieldClass} />
                    </label>
                </div>
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                    Nom (facultatif)
                    <input name="name" maxLength={255} className={fieldClass} />
                </label>
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                    Notes (facultatives)
                    <textarea name="notes" rows={2} maxLength={10000} className={fieldClass} />
                </label>
                <div className="flex justify-end border-t border-slate-100 pt-4">
                    <button type="submit" disabled={!warehouses.length} className={primaryClass}>{saving ? "Création…" : submitLabel}</button>
                </div>
            </fieldset>
        </form>
    );
}

function InventoryItemTable({ inventory, editing = false }) {
    const quantities = [
        ["Disponible", "counted_quantity", "Quantité disponible comptée", inventory.expected_quantity, inventory.counted_quantity, inventory.variance],
        ["Endommagé", "damaged_quantity", "Quantité endommagée comptée", inventory.expected_damaged_quantity, inventory.damaged_quantity, inventory.damaged_variance],
    ];

    return (
        <div className="overflow-x-auto rounded-lg border border-slate-200">
            <table aria-label="Quantités de l’article inventorié" className="w-full min-w-max text-left text-sm tabular-nums">
                <thead className="bg-slate-50 text-slate-700">
                    <tr>
                        <th scope="col" className="px-3 py-2">État</th>
                        <th scope="col" className="px-3 py-2 text-right">Attendu</th>
                        <th scope="col" className="px-3 py-2 text-right">Compté</th>
                        <th scope="col" className="px-3 py-2 text-right">Écart enregistré</th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-slate-100 text-slate-700">
                    {quantities.map(([state, name, label, expected, counted, variance]) => (
                        <tr key={name}>
                            <th scope="row" className="px-3 py-2 font-medium text-slate-950">{state}</th>
                            <td className="px-3 py-2 text-right">{expected == null ? "—" : quantityFormatter.format(expected)}</td>
                            <td className="px-3 py-2 text-right">
                                {editing ? (
                                    <input name={name} aria-label={label} inputMode="decimal" pattern="[0-9]{1,12}([.,][0-9]{1,6})?" title="Saisissez une quantité positive ou nulle, avec au plus six décimales." required defaultValue={counted ?? ""} className={`${fieldClass} ml-auto max-w-40 text-right`} />
                                ) : counted == null ? "—" : quantityFormatter.format(counted)}
                            </td>
                            <td className={`px-3 py-2 text-right font-medium ${variance < 0 ? "text-red-700" : variance > 0 ? "text-emerald-700" : "text-slate-700"}`}>
                                {variance == null ? "—" : `${variance > 0 ? "+" : ""}${quantityFormatter.format(variance)}`}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function InventoryCountForm({ inventory, saving, onSubmit }) {
    return (
        <form onSubmit={onSubmit}>
            <fieldset disabled={saving} className="space-y-4">
                <InventoryItemTable inventory={inventory} editing />
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                    Notes de comptage (facultatives)
                    <textarea name="notes" rows={2} maxLength={10000} defaultValue={inventory.count_notes ?? ""} className={fieldClass} />
                </label>
                <div className="flex flex-wrap justify-end gap-2">
                    <button type="submit" value="count" className={secondaryClass}>Enregistrer le comptage</button>
                    <button type="submit" value="submit" className={primaryClass}>Soumettre pour validation</button>
                </div>
            </fieldset>
        </form>
    );
}

export function ProductStockInventoryDialog({ initialInventory, warehouses = [], trackingEnabled, product, productId, onClose, onSaved }) {
    const dialogRef = useRef(null);
    const [inventory, setInventory] = useState(initialInventory);
    const [saving, setSaving] = useState(false);
    const [cancelling, setCancelling] = useState(false);
    const [error, setError] = useState("");
    const [message, setMessage] = useState("");
    const canCancel = Boolean(productId) && inventory?.single_product && inventory.type !== "FULL" && ["DRAFT", "IN_PROGRESS", "PENDING_VALIDATION"].includes(inventory.status);
    const canCount = canCancel && trackingEnabled && inventory.warehouse_available;
    const editingCount = canCount && inventory.status === "IN_PROGRESS" && !cancelling;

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
                url: "/api/admin/categories/products/inventories",
                data: { ...fields, product_encrypted_id: productId, inventory_encrypted_id: inventory?.inventory_encrypted_id },
            });
            setInventory(data.inventory);
            setCancelling(false);
            setMessage(data.message);
            onSaved(data.message);
        } catch (requestError) {
            setError(requestErrorMessage(requestError, "Impossible d’enregistrer l’inventaire."));
        } finally {
            setSaving(false);
        }
    }

    function submitCount(event) {
        event.preventDefault();
        const fields = Object.fromEntries(new FormData(event.currentTarget));
        save({
            ...fields,
            action: event.nativeEvent.submitter?.value ?? "count",
            counted_quantity: fields.counted_quantity.replace(",", "."),
            damaged_quantity: fields.damaged_quantity.replace(",", "."),
        });
    }

    return (
        <dialog ref={dialogRef} aria-labelledby="product-inventory-dialog-title" onCancel={(event) => {
            event.preventDefault();
            if (!saving) onClose();
        }} className="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-950/50">
            <div className="space-y-4" aria-busy={saving}>
                <header className="flex flex-wrap items-start justify-between gap-3">
                    <div className="min-w-0">
                        <h2 id="product-inventory-dialog-title" className="break-words text-lg font-semibold text-slate-950">{inventory?.name || inventory?.reference || "Nouvel inventaire"}</h2>
                        {inventory && <p className="mt-1 text-sm text-slate-600">{inventory.warehouse?.name} · {formatStockDate(inventory.inventory_date)}</p>}
                    </div>
                    <button type="button" onClick={onClose} disabled={saving} className={secondaryClass}>Fermer</button>
                </header>
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
                {message && <p role="status" className="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{message}</p>}
                {!inventory ? <CreateInventoryForm warehouses={warehouses} saving={saving} onSubmit={(event) => {
                    event.preventDefault();
                    save(Object.fromEntries(new FormData(event.currentTarget)));
                }} /> : (
                    <>
                        <StockOperationStatus status={inventory.status} label={inventory.status_label} />
                        {inventory.notes && <p className="whitespace-pre-wrap break-words text-sm text-slate-700">{inventory.notes}</p>}
                        <section aria-labelledby="product-inventory-item-title" className="space-y-3 border-t border-slate-100 pt-4">
                            <div>
                                <h3 id="product-inventory-item-title" className="text-sm font-semibold text-slate-950">Article inventorié</h3>
                                <p className="mt-1 break-words text-sm text-slate-700">{product.name} ({product.code}){product.base_unit && ` · ${product.base_unit}`}</p>
                            </div>
                            {editingCount ? <InventoryCountForm inventory={inventory} saving={saving} onSubmit={submitCount} /> : <InventoryItemTable inventory={inventory} />}
                            {!editingCount && inventory.count_notes && <p className="whitespace-pre-wrap break-words text-sm text-slate-700">Notes de comptage · {inventory.count_notes}</p>}
                        </section>
                        {inventory.cancellation_reason && <p className="whitespace-pre-wrap break-words text-sm text-slate-700">Motif d’annulation · {inventory.cancellation_reason}</p>}
                        {inventory.type === "FULL" && <p className="text-sm text-slate-600">Ouvrez cet inventaire depuis la liste des inventaires pour gérer son comptage complet.</p>}
                        {inventory.type !== "FULL" && !inventory.single_product && <p className="text-sm text-slate-600">Inventaire portant sur plusieurs produits.</p>}
                        {canCancel && !canCount && <p className="text-sm text-slate-600">{trackingEnabled ? "Cet entrepôt est indisponible pour le comptage." : "Le suivi de stock est désactivé pour ce produit."}</p>}
                        {cancelling ? (
                            <form onSubmit={(event) => {
                                event.preventDefault();
                                save({ action: "cancel", ...Object.fromEntries(new FormData(event.currentTarget)) });
                            }} className="space-y-3 border-t border-slate-100 pt-4">
                                <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                                    Motif d’annulation
                                    <textarea name="cancellation_reason" required rows={2} maxLength={1000} disabled={saving} className={fieldClass} />
                                </label>
                                <div className="flex flex-wrap justify-end gap-2">
                                    <button type="button" disabled={saving} onClick={() => setCancelling(false)} className={secondaryClass}>Retour</button>
                                    <button type="submit" disabled={saving} className="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800 disabled:opacity-60">Confirmer l’annulation</button>
                                </div>
                            </form>
                        ) : canCancel && (
                            <div className="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                                <button type="button" disabled={saving} onClick={() => setCancelling(true)} className="mr-auto rounded-lg px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50 disabled:opacity-60">Annuler l’inventaire</button>
                                {canCount && inventory.status === "DRAFT" && <button type="button" disabled={saving} onClick={() => save({ action: "start" })} className={primaryClass}>Démarrer le comptage</button>}
                                {canCount && inventory.status === "PENDING_VALIDATION" && <>
                                    <button type="button" disabled={saving} onClick={() => save({ action: "recount" })} className={secondaryClass}>Reprendre le comptage</button>
                                    <button type="button" disabled={saving} onClick={() => save({ action: "validate" })} className={primaryClass}>Valider et mettre à jour le stock</button>
                                </>}
                            </div>
                        )}
                    </>
                )}
            </div>
        </dialog>
    );
}
