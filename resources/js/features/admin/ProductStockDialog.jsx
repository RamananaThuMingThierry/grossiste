import React, { useEffect, useRef, useState } from "react";
import axios from "axios";
import { requestErrorMessage } from "./requestErrorMessage";

const quantityFields = [
    ["quantity", "Quantité disponible", true],
    ["damaged_quantity", "Quantité endommagée", true],
    ["minimum_quantity", "Seuil minimum", true],
    ["maximum_quantity", "Seuil maximum", false],
];

export function ProductStockDialog({ stock, warehouses, productId, baseUnit, onClose, onSaved, onRefresh }) {
    const dialogRef = useRef(null);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState(null);

    useEffect(() => {
        const dialog = dialogRef.current;
        dialog.showModal();
        return () => dialog.close();
    }, []);

    async function save(event) {
        event.preventDefault();
        if (saving) return;

        const fields = new FormData(event.currentTarget);
        for (const [name] of quantityFields) {
            fields.set(name, fields.get(name).replace(",", "."));
        }

        setSaving(true);
        setError(null);
        try {
            const { data } = await axios({
                method: stock ? "put" : "post",
                url: "/api/admin/categories/products/stocks",
                data: {
                    ...Object.fromEntries(fields),
                    product_encrypted_id: productId,
                    stock_encrypted_id: stock?.encrypted_id,
                    stock_version: stock?.version,
                },
            });

            onSaved(data.message);
        } catch (requestError) {
            setError({
                message: requestErrorMessage(requestError, "Le stock n’a pas pu être enregistré."),
                stale: requestError.response?.status === 409,
            });
        } finally {
            setSaving(false);
        }
    }

    return (
        <dialog
            ref={dialogRef}
            aria-labelledby="product-stock-dialog-title"
            onCancel={(event) => {
                event.preventDefault();
                if (!saving) onClose();
            }}
            className="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-950/50"
        >
            <form onSubmit={save} className="space-y-4">
                <h2 id="product-stock-dialog-title" className="text-lg font-semibold text-slate-950">{stock ? "Modifier le stock" : "Initialiser un stock"}</h2>
                {stock && <p className="text-sm text-slate-600">{stock.warehouse.name} ({stock.warehouse.code})</p>}
                <fieldset disabled={saving || error?.stale} className="space-y-4">
                    {!stock && (
                        <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                            Entrepôt
                            <select name="warehouse_encrypted_id" defaultValue={warehouses.length === 1 ? warehouses[0].encrypted_id : ""} required className="w-full rounded-lg border border-slate-300 px-3 py-2">
                                <option value="" disabled>Sélectionner un entrepôt</option>
                                {warehouses.map((warehouse) => <option key={warehouse.code} value={warehouse.encrypted_id}>{warehouse.name} ({warehouse.code})</option>)}
                            </select>
                        </label>
                    )}
                    {baseUnit && <p className="text-sm text-slate-600">Unité de base&nbsp;: {baseUnit}</p>}
                    <div className="grid gap-4 sm:grid-cols-2">
                        {quantityFields.map(([name, label, required]) => (
                            <label key={name} className="block space-y-1.5 text-sm font-medium text-slate-700">
                                {label}
                                <input
                                    name={name}
                                    type="text"
                                    inputMode="decimal"
                                    pattern="[0-9]{1,12}([.,][0-9]{1,6})?"
                                    title="Saisissez une valeur positive ou nulle, avec au plus six décimales."
                                    required={required}
                                    defaultValue={stock?.[name] ?? (required ? "0" : "")}
                                    placeholder={required ? undefined : "Aucun maximum"}
                                    className="w-full rounded-lg border border-slate-300 px-3 py-2"
                                />
                            </label>
                        ))}
                    </div>
                    <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                        Motif
                        <textarea name="reason" rows={2} maxLength={1000} placeholder={stock ? "Requis si une quantité change" : "Facultatif"} className="w-full rounded-lg border border-slate-300 px-3 py-2" />
                    </label>
                </fieldset>
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error.message}</p>}
                <div className="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-4">
                    <button type="button" disabled={saving} onClick={onClose} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 disabled:opacity-60">Annuler</button>
                    {error?.stale ? (
                        <button type="button" onClick={onRefresh} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">Actualiser le stock</button>
                    ) : (
                        <button type="submit" disabled={saving} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60">
                            {saving ? "Enregistrement…" : "Enregistrer"}
                        </button>
                    )}
                </div>
            </form>
        </dialog>
    );
}
