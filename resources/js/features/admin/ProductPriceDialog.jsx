import React, { useEffect, useRef, useState } from "react";
import axios from "axios";
import { ProductPriceFields, ProductPriceWarehouseField } from "./ProductPriceFields";
import { requestErrorMessage } from "./requestErrorMessage";

export function ProductPriceDialog({ price, details, productId, onClose, onSaved }) {
    const dialogRef = useRef(null);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const units = details.price_unit_options;
    const baseUnit = units.find((unit) => unit.is_base);

    useEffect(() => {
        const dialog = dialogRef.current;
        dialog.showModal();
        return () => dialog.close();
    }, []);

    async function save(event) {
        event.preventDefault();
        if (saving) return;

        const fields = new FormData(event.currentTarget);
        setSaving(true);
        setError("");
        try {
            const { data } = await axios({
                method: price ? "put" : "post",
                url: "/api/admin/categories/products/prices",
                data: {
                    ...Object.fromEntries(fields),
                    product_encrypted_id: productId,
                    product_price_encrypted_id: price?.encrypted_id,
                    is_active: fields.has("is_active"),
                },
            });

            dialogRef.current?.close();
            onSaved(data.message);
        } catch (requestError) {
            setError(requestErrorMessage(requestError, "Les prix n’ont pas pu être enregistrés."));
        } finally {
            setSaving(false);
        }
    }

    return (
        <dialog ref={dialogRef} aria-labelledby="product-price-dialog-title" onCancel={(event) => {
            event.preventDefault();
            if (!saving) onClose();
        }} className="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-950/50">
            <form onSubmit={save} className="space-y-4">
                <h2 id="product-price-dialog-title" className="text-lg font-semibold text-slate-950">{price ? "Modifier le tarif" : "Ajouter un tarif"}</h2>
                {price ? (
                    <p className="text-sm text-slate-600">{price.product_unit?.name ?? "Unité"} · {price.warehouse?.name ?? "Entrepôt non renseigné"}</p>
                ) : null}
                <fieldset disabled={saving} className="space-y-4">
                    {!price && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                                Unité du produit
                                <select name="product_unit_encrypted_id" defaultValue={baseUnit?.encrypted_id ?? ""} className="w-full rounded-lg border border-slate-300 px-3 py-2">
                                    {!baseUnit && <option value="">{details.product.base_unit ?? "Unité de base"}</option>}
                                    {units.map((unit) => <option key={unit.code} value={unit.encrypted_id}>{unit.name} ({unit.code})</option>)}
                                </select>
                            </label>
                            <ProductPriceWarehouseField warehouses={details.price_warehouse_options} required />
                        </div>
                    )}
                    <ProductPriceFields product={price} currency={price?.currency ?? details.currency} />
                    <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                        Motif de la modification
                        <textarea name="reason" rows={2} maxLength={1000} className="w-full rounded-lg border border-slate-300 px-3 py-2" />
                    </label>
                    <label className="flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" name="is_active" defaultChecked={price?.is_active ?? true} /> Tarif actif
                    </label>
                </fieldset>
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4">
                    <button type="button" disabled={saving} onClick={onClose} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 disabled:opacity-60">Annuler</button>
                    <button type="submit" disabled={saving} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60">
                        {saving ? "Enregistrement…" : "Enregistrer les prix"}
                    </button>
                </div>
            </form>
        </dialog>
    );
}
