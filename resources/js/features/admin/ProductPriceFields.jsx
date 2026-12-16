import React from "react";

export function ProductPriceWarehouseField({ warehouses, required = false }) {
    const preferredWarehouse = warehouses.find((warehouse) => warehouse.is_main) ?? (warehouses.length === 1 ? warehouses[0] : null);

    return (
        <label className="block space-y-1.5 text-sm font-medium text-slate-700">
            Entrepôt des prix
            <select name="warehouse_encrypted_id" required={required} defaultValue={preferredWarehouse?.encrypted_id ?? ""} className="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="">Sélectionner un entrepôt</option>
                {warehouses.map((warehouse) => <option key={warehouse.code} value={warehouse.encrypted_id}>{warehouse.name} ({warehouse.code})</option>)}
            </select>
        </label>
    );
}

export function ProductPriceFields({ product, currency }) {
    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                Prix d’achat ({currency})
                <input type="number" name="purchase_price" min="0" max="9999999999999.99" step="0.01" defaultValue={product?.purchase_price ?? ""} className="w-full rounded-lg border border-slate-300 px-3 py-2" />
            </label>
            <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                Prix de vente de référence ({currency})
                <input type="number" name="reference_price" min="0" max="9999999999999.99" step="0.01" defaultValue={product?.reference_price ?? ""} className="w-full rounded-lg border border-slate-300 px-3 py-2" />
            </label>
        </div>
    );
}
