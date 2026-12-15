import React from "react";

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
