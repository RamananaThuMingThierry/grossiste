import React, { useEffect, useRef, useState } from "react";

export function ProductPriceFilterDialog({ filters, warehouses, historyOptions, onApply, onClose }) {
    const dialogRef = useRef(null);
    const [error, setError] = useState("");
    const fieldClass = "block w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-slate-900";

    useEffect(() => {
        const dialog = dialogRef.current;
        dialog.showModal();
        return () => dialog.close();
    }, []);

    function submit(event) {
        event.preventDefault();
        const nextFilters = Object.fromEntries(new FormData(event.currentTarget));

        if (nextFilters.date_from && nextFilters.date_to && nextFilters.date_from > nextFilters.date_to) {
            setError("La date de fin doit être égale ou postérieure à la date de début.");
            return;
        }

        onApply(nextFilters);
    }

    return (
        <dialog
            ref={dialogRef}
            aria-labelledby="product-price-filter-title"
            onCancel={(event) => {
                event.preventDefault();
                onClose();
            }}
            className="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-950/50"
        >
            <form onSubmit={submit} className="space-y-4">
                <h2 id="product-price-filter-title" className="text-lg font-semibold text-slate-950">
                    {historyOptions ? "Filtrer l’historique des prix" : "Filtrer les prix"}
                </h2>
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
                <fieldset className="grid gap-3 pt-1.5 sm:grid-cols-2">
                    <legend className="text-sm font-medium text-slate-700">Date d’effet</legend>
                    <label className="block space-y-1.5 text-sm text-slate-700">
                        Du
                        <input type="date" name="date_from" defaultValue={filters.date_from ?? ""} className={fieldClass} onChange={() => setError("")} />
                    </label>
                    <label className="block space-y-1.5 text-sm text-slate-700">
                        Au
                        <input type="date" name="date_to" defaultValue={filters.date_to ?? ""} className={fieldClass} onChange={() => setError("")} />
                    </label>
                </fieldset>
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
                <div className="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4">
                    <button type="button" onClick={() => onApply({})} className="mr-auto rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Réinitialiser</button>
                    <button type="button" onClick={onClose} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Annuler</button>
                    <button type="submit" className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">Appliquer</button>
                </div>
            </form>
        </dialog>
    );
}
