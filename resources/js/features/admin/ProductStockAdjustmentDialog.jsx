import React, { useEffect, useRef, useState } from "react";
import axios from "axios";
import { formatStockDate, StockOperationStatus } from "./ProductStockInventoryDialog";
import { requestErrorMessage } from "./requestErrorMessage";

const fieldClass = "block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900";
const primaryClass = "rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60";
const secondaryClass = "rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60";
const quantityFormatter = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 6 });

function AdjustmentForm({ adjustment, warehouses, types, saving, onSubmit }) {
    const [warehouseId, setWarehouseId] = useState(warehouses.length === 1 ? warehouses[0].encrypted_id : "");
    const [type, setType] = useState(adjustment?.type ?? types[0]?.value ?? "");
    const available = adjustment?.quantity_before ?? warehouses.find((warehouse) => warehouse.encrypted_id === warehouseId)?.available_quantity;

    return (
        <form onSubmit={onSubmit}>
            <fieldset disabled={saving} className="space-y-4">
                <div className="grid gap-4 sm:grid-cols-2">
                    {!adjustment && (
                        <label className="space-y-1.5 text-sm font-medium text-slate-700">
                            Entrepôt
                            <select name="warehouse_encrypted_id" value={warehouseId} onChange={(event) => setWarehouseId(event.target.value)} required className={fieldClass}>
                                <option value="" disabled>Sélectionner un entrepôt</option>
                                {warehouses.map((warehouse) => <option key={warehouse.code} value={warehouse.encrypted_id}>{warehouse.name} ({warehouse.code})</option>)}
                            </select>
                        </label>
                    )}
                    <label className="space-y-1.5 text-sm font-medium text-slate-700">
                        Type d’ajustement
                        <select name="type" value={type} onChange={(event) => setType(event.target.value)} required className={fieldClass}>
                            {types.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
                        </select>
                    </label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700">
                        Date d’ajustement
                        <input name="adjustment_date" type="date" required defaultValue={adjustment?.adjustment_date ?? ""} className={fieldClass} />
                    </label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700">
                        Quantité disponible après ajustement
                        <input name="quantity_after" inputMode="decimal" pattern="[0-9]{1,12}([.,][0-9]{1,6})?" title="Saisissez une quantité positive ou nulle, avec au plus six décimales." required defaultValue={adjustment?.quantity_after ?? ""} className={fieldClass} />
                        {available != null && <span className="block text-xs font-normal text-slate-600">Disponible avant ajustement · {quantityFormatter.format(available)}</span>}
                    </label>
                </div>
                {type === "DAMAGE" && <p className="text-sm text-slate-600">La quantité retirée du disponible sera transférée vers le stock endommagé.</p>}
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                    Motif
                    <textarea name="reason" rows={2} maxLength={1000} required defaultValue={adjustment?.reason ?? ""} className={fieldClass} />
                </label>
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                    Notes (facultatives)
                    <textarea name="notes" rows={2} maxLength={10000} defaultValue={adjustment?.notes ?? ""} className={fieldClass} />
                </label>
                <div className="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4">
                    {adjustment ? <>
                        <button type="submit" value="edit" className={secondaryClass}>Enregistrer le brouillon</button>
                        <button type="submit" value="submit" className={primaryClass}>Soumettre pour validation</button>
                    </> : <button type="submit" className={primaryClass}>Créer le brouillon</button>}
                </div>
            </fieldset>
        </form>
    );
}

function AdjustmentSummary({ adjustment }) {
    const amounts = [
        ["Disponible avant", adjustment.quantity_before],
        ["Disponible après", adjustment.quantity_after],
        ["Variation", adjustment.variance],
    ];

    return (
        <>
            <dl className="grid grid-cols-2 gap-3 rounded-lg bg-slate-50 p-3 sm:grid-cols-3">
                {amounts.map(([label, quantity]) => (
                    <div key={label}>
                        <dt className="text-xs text-slate-600">{label}</dt>
                        <dd className="mt-1 break-words text-sm font-semibold tabular-nums text-slate-950">{label === "Variation" && quantity > 0 ? "+" : ""}{quantityFormatter.format(quantity)}</dd>
                    </div>
                ))}
            </dl>
            <dl className="space-y-2 text-sm text-slate-700">
                <div><dt className="font-semibold">Motif</dt><dd className="whitespace-pre-wrap break-words">{adjustment.reason}</dd></div>
                {adjustment.notes && <div><dt className="font-semibold">Notes</dt><dd className="whitespace-pre-wrap break-words">{adjustment.notes}</dd></div>}
                {adjustment.item_reason && <div><dt className="font-semibold">Motif de la ligne</dt><dd className="whitespace-pre-wrap break-words">{adjustment.item_reason}</dd></div>}
                {adjustment.item_notes && <div><dt className="font-semibold">Notes de la ligne</dt><dd className="whitespace-pre-wrap break-words">{adjustment.item_notes}</dd></div>}
                {adjustment.cancellation_reason && <div><dt className="font-semibold">Motif d’annulation</dt><dd className="whitespace-pre-wrap break-words">{adjustment.cancellation_reason}</dd></div>}
            </dl>
        </>
    );
}

export function ProductStockAdjustmentDialog({ initialAdjustment, warehouses, types, product, productId, onClose, onSaved }) {
    const dialogRef = useRef(null);
    const [adjustment, setAdjustment] = useState(initialAdjustment);
    const [saving, setSaving] = useState(false);
    const [cancelling, setCancelling] = useState(false);
    const [message, setMessage] = useState("");
    const [error, setError] = useState("");
    const canCancel = adjustment?.can_manage && ["DRAFT", "PENDING_VALIDATION"].includes(adjustment.status);
    const canChange = canCancel && product.track_stock && adjustment.warehouse_available;
    const editing = !adjustment || (canChange && adjustment.status === "DRAFT" && !cancelling);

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
                method: adjustment ? "put" : "post",
                url: "/api/admin/categories/products/adjustments",
                data: { ...fields, product_encrypted_id: productId, adjustment_encrypted_id: adjustment?.adjustment_encrypted_id },
            });
            setAdjustment(data.adjustment);
            setCancelling(false);
            setMessage(data.message);
            onSaved(data.message);
        } catch (requestError) {
            setError(requestErrorMessage(requestError, "Impossible d’enregistrer l’ajustement."));
        } finally {
            setSaving(false);
        }
    }

    function submitDraft(event) {
        event.preventDefault();
        const fields = Object.fromEntries(new FormData(event.currentTarget));
        save({
            ...fields,
            quantity_after: fields.quantity_after.replace(",", "."),
            action: adjustment ? (event.nativeEvent.submitter?.value || "edit") : undefined,
        });
    }

    return (
        <dialog ref={dialogRef} aria-labelledby="product-adjustment-dialog-title" onCancel={(event) => {
            event.preventDefault();
            if (!saving) onClose();
        }} className="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-950/50">
            <div className="space-y-4" aria-busy={saving}>
                <header className="flex flex-wrap items-start justify-between gap-3">
                    <div className="min-w-0">
                        <h2 id="product-adjustment-dialog-title" className="break-words text-lg font-semibold text-slate-950">{adjustment ? `Ajustement ${adjustment.reference}` : "Nouvel ajustement"}</h2>
                        <p className="mt-1 break-words text-sm text-slate-700">{product.name} ({product.code}){product.base_unit && ` · ${product.base_unit}`}</p>
                        {adjustment && <p className="mt-1 text-sm text-slate-600">{adjustment.warehouse?.name} · {formatStockDate(adjustment.adjustment_date)}</p>}
                    </div>
                    <button type="button" onClick={onClose} disabled={saving} className={secondaryClass}>Fermer</button>
                </header>
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
                {message && <p role="status" className="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{message}</p>}
                {adjustment && <div className="flex flex-wrap items-center gap-2">
                    <StockOperationStatus status={adjustment.status} label={adjustment.status_label} />
                    <span className="text-sm text-slate-600">{adjustment.type_label}{adjustment.inventory_reference && ` · ${adjustment.inventory_reference}`}</span>
                </div>}
                {canCancel && !canChange && <p className="text-sm text-slate-600">{product.track_stock ? "Cet entrepôt est indisponible pour l’ajustement du stock." : "Le suivi de stock est désactivé pour ce produit."}</p>}
                {editing ? (
                    <AdjustmentForm key={adjustment?.id ?? "new"} adjustment={adjustment} warehouses={warehouses} types={types} saving={saving} onSubmit={submitDraft} />
                ) : <AdjustmentSummary adjustment={adjustment} />}
                {cancelling ? (
                    <form onSubmit={(event) => {
                        event.preventDefault();
                        save({ ...Object.fromEntries(new FormData(event.currentTarget)), action: "cancel" });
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
                        <button type="button" disabled={saving} onClick={() => setCancelling(true)} className="mr-auto rounded-lg px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50 disabled:opacity-60">Annuler l’ajustement</button>
                        {canChange && adjustment.status === "PENDING_VALIDATION" && <>
                            <button type="button" disabled={saving} onClick={() => save({ action: "reopen" })} className={secondaryClass}>Remettre en brouillon</button>
                            <button type="button" disabled={saving} onClick={() => save({ action: "validate" })} className={primaryClass}>Valider et mettre à jour le stock</button>
                        </>}
                    </div>
                )}
            </div>
        </dialog>
    );
}
