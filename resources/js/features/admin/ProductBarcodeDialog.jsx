import React, { useEffect, useRef, useState } from "react";
import axios from "axios";
import { requestErrorMessage } from "./requestErrorMessage";

const endpoint = "/api/admin/categories/products/barcodes";
const fieldClass = "w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900";

export function ProductBarcodeDialog({ barcode, action, unitOptions, productId, onClose, onSaved }) {
    const dialogRef = useRef(null);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const [isActive, setIsActive] = useState(barcode?.is_active ?? true);
    const [isPrimary, setIsPrimary] = useState(barcode?.is_primary ?? false);
    const assignedUnit = barcode?.product_unit;
    const availableUnit = unitOptions.find((unit) => unit.code === assignedUnit?.code);
    const modifying = action === "save";
    const archiving = action === "archive";
    const submitLabel = modifying ? "Enregistrer" : archiving ? "Archiver" : "Restaurer";

    useEffect(() => {
        const dialog = dialogRef.current;
        dialog.showModal();
        return () => dialog.close();
    }, []);

    async function submit(event) {
        event.preventDefault();
        if (saving) return;

        const fields = Object.fromEntries(new FormData(event.currentTarget));
        const identifiers = {
            product_encrypted_id: productId,
            product_barcode_encrypted_id: barcode?.encrypted_id,
        };
        setError("");
        setSaving(true);

        try {
            const { data } = await axios({
                url: action === "restore" ? `${endpoint}/restore` : endpoint,
                method: archiving ? "delete" : modifying && barcode ? "put" : "post",
                data: modifying ? {
                    ...fields,
                    ...identifiers,
                    is_active: isActive,
                    is_primary: isActive && isPrimary,
                } : identifiers,
            });

            dialogRef.current?.close();
            onSaved(data.message);
        } catch (requestError) {
            setError(requestErrorMessage(requestError, "Impossible d’enregistrer cette opération."));
        } finally {
            setSaving(false);
        }
    }

    return (
        <dialog ref={dialogRef} aria-labelledby="product-barcode-dialog-title" onCancel={(event) => {
            event.preventDefault();
            if (!saving) onClose();
        }} className="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-950/50">
            <form onSubmit={submit} className="space-y-4">
                <h2 id="product-barcode-dialog-title" className="text-lg font-semibold text-slate-950">
                    {modifying ? (barcode ? "Modifier le code-barres" : "Ajouter un code-barres") : `${submitLabel} le code-barres`}
                </h2>
                {modifying ? (
                    <fieldset disabled={saving} className="grid gap-4 text-sm text-slate-700 sm:grid-cols-2">
                        <label className="grid gap-1.5">Code-barres
                            <input name="barcode" type="text" required maxLength={100} defaultValue={barcode?.barcode ?? ""} autoComplete="off" className={fieldClass} />
                        </label>
                        <label className="grid gap-1.5">Type
                            <input name="type" maxLength={30} list="product-barcode-types" defaultValue={barcode?.type ?? ""} className={fieldClass} />
                            <datalist id="product-barcode-types">
                                <option value="EAN-13" />
                                <option value="EAN-8" />
                                <option value="UPC-A" />
                                <option value="Code 128" />
                            </datalist>
                        </label>
                        <label className="grid gap-1.5 sm:col-span-2">Associer à
                            <select name="product_unit_encrypted_id" defaultValue={availableUnit?.encrypted_id ?? assignedUnit?.encrypted_id ?? ""} className={fieldClass}>
                                <option value="">Produit entier</option>
                                {assignedUnit && !availableUnit && <option value={assignedUnit.encrypted_id}>{assignedUnit.name} ({assignedUnit.code})</option>}
                                {unitOptions.map((unit) => <option key={unit.code} value={unit.encrypted_id}>{unit.name} ({unit.code})</option>)}
                            </select>
                        </label>
                        <label className="flex items-center gap-2">
                            <input type="checkbox" checked={isActive} onChange={(event) => setIsActive(event.target.checked)} /> Actif
                        </label>
                        <label className="flex items-center gap-2">
                            <input type="checkbox" checked={isActive && isPrimary} disabled={!isActive} onChange={(event) => setIsPrimary(event.target.checked)} /> Code-barres principal
                        </label>
                    </fieldset>
                ) : (
                    <p className="text-sm text-slate-600">{submitLabel} le code-barres « {barcode.barcode} » ?</p>
                )}
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4">
                    <button type="button" disabled={saving} onClick={onClose} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 disabled:opacity-60">Annuler</button>
                    <button type="submit" disabled={saving} className={`rounded-lg px-4 py-2 text-sm font-semibold text-white disabled:opacity-60 ${archiving ? "bg-red-700 hover:bg-red-800" : "bg-emerald-800 hover:bg-emerald-900"}`}>
                        {saving ? "En cours…" : submitLabel}
                    </button>
                </div>
            </form>
        </dialog>
    );
}
