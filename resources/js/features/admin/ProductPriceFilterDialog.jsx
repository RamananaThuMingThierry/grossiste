import React from "react";
import { ProductDateFilterDialog } from "./ProductDateFilterDialog";

export function ProductPriceFilterDialog({ filters, warehouses, historyOptions, onApply, onClose }) {
    const fieldClass = "block w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-slate-900";

    return (
        <ProductDateFilterDialog
            title={historyOptions ? "Filtrer l’historique des prix" : "Filtrer les prix"}
            dateLabel="Date d’effet"
            filters={filters}
            onApply={onApply}
            onClose={onClose}
        >
            {historyOptions ? (
                <>
                    <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                        Unité
                        <select name="unit_code" defaultValue={filters.unit_code ?? ""} className={fieldClass}>
                            <option value="">Toutes les unités</option>
                            {historyOptions.units.map((unit) => (
                                <option key={unit.code} value={unit.code}>{unit.name} ({unit.code})</option>
                            ))}
                        </select>
                    </label>
                    <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                        Utilisateur
                        <select name="user_encrypted_id" defaultValue={filters.user_encrypted_id ?? ""} className={fieldClass}>
                            <option value="">Tous les utilisateurs</option>
                            {historyOptions.users.map((user) => (
                                <option key={user.matricule} value={user.encrypted_id}>{user.name} ({user.matricule})</option>
                            ))}
                        </select>
                    </label>
                </>
            ) : (
                <>
                    <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                        Dépôt
                        <select name="warehouse_code" defaultValue={filters.warehouse_code ?? ""} className={fieldClass}>
                            <option value="">Tous les dépôts</option>
                            {warehouses.map((warehouse) => (
                                <option key={warehouse.code} value={warehouse.code}>{warehouse.name} ({warehouse.code})</option>
                            ))}
                        </select>
                    </label>
                    <label className="block space-y-1.5 text-sm font-medium text-slate-700">
                        Statut du tarif
                        <select name="status" defaultValue={filters.status ?? ""} className={fieldClass}>
                            <option value="">Tous les statuts</option>
                            <option value="active">Actif</option>
                            <option value="inactive">Inactif</option>
                        </select>
                    </label>
                </>
            )}
        </ProductDateFilterDialog>
    );
}
