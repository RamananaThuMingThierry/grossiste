import React, { useEffect, useRef, useState } from "react";
import axios from "axios";
import { requestErrorMessage } from "./requestErrorMessage";

const endpoint = "/api/admin/categories/products/packagings";
const fieldClass = "w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900";

export function ProductPackagingDialog({ association, removing, options, productId, onClose, onSaved }) {
    const dialogRef = useRef(null);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const [isActive, setIsActive] = useState(association?.is_active ?? true);
    const [isPrimary, setIsPrimary] = useState(association?.is_primary ?? false);
    const packaging = association?.packaging;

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
            product_packaging_encrypted_id: association?.encrypted_id,
        };
        setSaving(true);
        setError("");

        try {
            const { data } = await axios({
                url: endpoint,
                method: removing ? "delete" : association ? "put" : "post",
                data: removing ? identifiers : {
                    ...fields,
                    ...identifiers,
                    is_active: isActive,
                    is_primary: isActive && isPrimary,
                },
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
        <dialog ref={dialogRef} aria-labelledby="product-packaging-dialog-title" onCancel={(event) => {
            event.preventDefault();
            if (!saving) onClose();
        }} className="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-950/50">
            <form onSubmit={submit} className="space-y-4">
                <h2 id="product-packaging-dialog-title" className="text-lg font-semibold text-slate-950">
                    {removing ? "Retirer l’emballage" : association ? "Modifier l’association" : "Associer un emballage"}
                </h2>
                {removing ? (
                    <p className="text-sm text-slate-600">
                        {packaging ? `Retirer « ${packaging.name} » de ce produit ?` : "Retirer cet emballage du produit ?"}
                    </p>
                ) : (
                    <fieldset disabled={saving} className="grid gap-4 text-sm text-slate-700 sm:grid-cols-2">
                        <label className="grid gap-1.5 sm:col-span-2">Emballage du catalogue
                            <select name="packaging_encrypted_id" required defaultValue={packaging?.encrypted_id ?? ""} className={fieldClass}>
                                <option value="" disabled>Sélectionner un emballage</option>
                                {packaging && <option value={packaging.encrypted_id}>{packaging.name} ({packaging.code}){packaging.is_available ? "" : " · Indisponible"}</option>}
                                {options.map((option) => <option key={option.code} value={option.encrypted_id}>{option.name} ({option.code})</option>)}
                            </select>
                        </label>
                        <label className="grid gap-1.5 sm:col-span-2">Quantité par emballage
                            <input name="quantity_per_packaging" type="number" min="0.000001" max="999999999999.999999" step="0.000001" defaultValue={association?.quantity_per_packaging ?? ""} aria-describedby="product-packaging-quantity-help" className={fieldClass} />
                            <span id="product-packaging-quantity-help" className="text-xs text-slate-500">Quantité exprimée dans l’unité de base du produit.</span>
                        </label>
                        <label className="grid gap-1.5 sm:col-span-2">Description
                            <textarea name="description" rows={3} maxLength={10000} defaultValue={association?.description ?? ""} className={fieldClass} />
                        </label>
                        <label className="flex items-center gap-2">
                            <input type="checkbox" checked={isActive} onChange={(event) => setIsActive(event.target.checked)} /> Association active
                        </label>
                        <label className="flex items-center gap-2">
                            <input type="checkbox" checked={isActive && isPrimary} disabled={!isActive} onChange={(event) => setIsPrimary(event.target.checked)} /> Emballage principal
                        </label>
                    </fieldset>
                )}
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4">
                    <button type="button" disabled={saving} onClick={onClose} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 disabled:opacity-60">Annuler</button>
                    <button type="submit" disabled={saving} className={`rounded-lg px-4 py-2 text-sm font-semibold text-white disabled:opacity-60 ${removing ? "bg-red-700 hover:bg-red-800" : "bg-emerald-800 hover:bg-emerald-900"}`}>
                        {saving ? "En cours…" : removing ? "Retirer" : "Enregistrer"}
                    </button>
                </div>
            </form>
        </dialog>
    );
}
