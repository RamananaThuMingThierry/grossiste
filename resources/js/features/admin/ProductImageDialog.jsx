import React, { useEffect, useRef, useState } from "react";
import axios from "axios";
import { requestErrorMessage } from "./requestErrorMessage";

const endpoint = "/api/admin/categories/products/images";
const fieldClass = "w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900";

export function ProductImageDialog({ image, removing, unitOptions, productId, onClose, onSaved }) {
    const dialogRef = useRef(null);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const [isActive, setIsActive] = useState(image?.is_active ?? true);
    const [isPrimary, setIsPrimary] = useState(image?.is_primary ?? false);
    const assignedUnit = image?.product_unit;
    const availableUnit = unitOptions.find((unit) => unit.code === assignedUnit?.code);

    useEffect(() => {
        const dialog = dialogRef.current;
        dialog.showModal();
        return () => dialog.close();
    }, []);

    async function submit(event) {
        event.preventDefault();
        if (saving) return;

        const form = new FormData(event.currentTarget);
        setSaving(true);
        setError("");

        try {
            let response;
            if (removing) {
                response = await axios.delete(endpoint, {
                    data: { product_encrypted_id: productId, product_image_encrypted_id: image.encrypted_id },
                });
            } else {
                if (!form.get("image")?.name) form.delete("image");
                form.set("product_encrypted_id", productId);
                form.set("is_active", isActive ? "1" : "0");
                form.set("is_primary", isActive && isPrimary ? "1" : "0");
                if (image) {
                    form.set("_method", "PUT");
                    form.set("product_image_encrypted_id", image.encrypted_id);
                }

                response = await axios.post(endpoint, form);
            }

            dialogRef.current?.close();
            onSaved(response.data.message);
        } catch (requestError) {
            setError(requestErrorMessage(requestError, "Impossible d’enregistrer cette opération."));
        } finally {
            setSaving(false);
        }
    }

    return (
        <dialog ref={dialogRef} aria-labelledby="product-gallery-dialog-title" onCancel={(event) => {
            event.preventDefault();
            if (!saving) onClose();
        }} className="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-950/50">
            <form onSubmit={submit} className="space-y-4">
                <h2 id="product-gallery-dialog-title" className="text-lg font-semibold text-slate-950">
                    {removing ? "Supprimer l’image" : image ? "Modifier l’image" : "Ajouter une image"}
                </h2>
                {removing ? (
                    <p className="text-sm text-slate-600">
                        {image.original_name ? `Supprimer « ${image.original_name} » de ce produit ?` : "Supprimer cette image du produit ?"}
                    </p>
                ) : (
                    <fieldset disabled={saving} className="grid gap-4 text-sm text-slate-700 sm:grid-cols-2">
                        <div className="grid gap-2 sm:col-span-2">
                            {image && <img src={image.image_url} alt={image.alt_text || ""} className="h-24 w-32 rounded-lg border border-slate-200 bg-slate-50 object-contain" />}
                            <label className="grid gap-1.5">
                                {image ? "Remplacer le fichier (facultatif)" : "Fichier image"}
                                <input name="image" type="file" required={!image} accept="image/jpeg,image/png,image/webp,image/gif" aria-describedby="product-gallery-formats" className={fieldClass} />
                            </label>
                            <p id="product-gallery-formats" className="text-xs text-slate-500">JPEG, PNG, WebP ou GIF. 2 Mo maximum.</p>
                        </div>
                        <label className="grid gap-1.5 sm:col-span-2">Texte alternatif
                            <input name="alt_text" maxLength={255} defaultValue={image?.alt_text ?? ""} className={fieldClass} />
                        </label>
                        <label className="grid gap-1.5">Associer à
                            <select name="product_unit_encrypted_id" defaultValue={availableUnit?.encrypted_id ?? assignedUnit?.encrypted_id ?? ""} className={fieldClass}>
                                <option value="">Produit entier</option>
                                {assignedUnit && !availableUnit && <option value={assignedUnit.encrypted_id}>{assignedUnit.name} ({assignedUnit.code})</option>}
                                {unitOptions.map((unit) => <option key={unit.code} value={unit.encrypted_id}>{unit.name} ({unit.code})</option>)}
                            </select>
                        </label>
                        <label className="grid gap-1.5">Ordre d’affichage
                            <input name="sort_order" type="number" required min="0" max="4294967295" defaultValue={image?.sort_order ?? 0} className={fieldClass} />
                        </label>
                        <label className="flex items-center gap-2">
                            <input type="checkbox" checked={isActive} onChange={(event) => setIsActive(event.target.checked)} /> Active
                        </label>
                        <label className="flex items-center gap-2">
                            <input type="checkbox" checked={isActive && isPrimary} disabled={!isActive} onChange={(event) => setIsPrimary(event.target.checked)} /> Image principale
                        </label>
                    </fieldset>
                )}
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4">
                    <button type="button" disabled={saving} onClick={onClose} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 disabled:opacity-60">Annuler</button>
                    <button type="submit" disabled={saving} className={`rounded-lg px-4 py-2 text-sm font-semibold text-white disabled:opacity-60 ${removing ? "bg-red-700 hover:bg-red-800" : "bg-emerald-800 hover:bg-emerald-900"}`}>
                        {saving ? "En cours…" : removing ? "Supprimer" : "Enregistrer"}
                    </button>
                </div>
            </form>
        </dialog>
    );
}
