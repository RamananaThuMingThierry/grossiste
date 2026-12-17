import React from "react";
import { ProductDateFilterDialog } from "./ProductDateFilterDialog";

export function StockMovementFilterDialog({ filters, options, onApply, onClose }) {
    const fields = [
        {
            name: "warehouse_code",
            label: "Dépôt",
            allLabel: "Tous les dépôts",
            values: (options?.warehouses ?? []).map(({ code, name }) => ({ value: code, label: `${name} (${code})` })),
        },
        {
            name: "user_encrypted_id",
            label: "Utilisateur",
            allLabel: "Tous les utilisateurs",
            values: (options?.users ?? []).map(({ encrypted_id, name, matricule }) => ({ value: encrypted_id, label: `${name} (${matricule})` })),
        },
        {
            name: "type",
            label: "Type",
            allLabel: "Tous les types",
            values: options?.types ?? [],
        },
    ];

    return (
        <ProductDateFilterDialog title="Filtrer les mouvements" dateLabel="Date du mouvement" filters={filters} onApply={onApply} onClose={onClose}>
            <div className="grid grid-cols-1 gap-3">
                {fields.map(({ name, label, allLabel, values }) => (
                    <label key={name} className="grid min-w-0 gap-1.5 text-sm text-slate-700">
                        {label}
                        <select name={name} defaultValue={filters[name] ?? ""} className="block w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-slate-900">
                            <option value="">{allLabel}</option>
                            {values.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
                        </select>
                    </label>
                ))}
            </div>
        </ProductDateFilterDialog>
    );
}
