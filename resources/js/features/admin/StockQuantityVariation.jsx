import React from "react";

const quantityFormatter = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 6 });

export function formatQuantity(quantity) {
    return quantity == null ? "—" : quantityFormatter.format(quantity);
}

export function StockQuantityVariation({ quantity }) {
    const color = quantity < 0 ? "text-red-700" : quantity > 0 ? "text-emerald-700" : "text-slate-700";

    return <span className={`whitespace-nowrap font-semibold tabular-nums ${color}`}>{quantity > 0 && "+"}{formatQuantity(quantity)}</span>;
}
