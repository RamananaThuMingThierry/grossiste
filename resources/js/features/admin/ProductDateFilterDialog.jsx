import React, { useEffect, useId, useRef, useState } from "react";

export function ProductDateFilterDialog({ title, dateLabel, filters, onApply, onClose, children }) {
    const dialogRef = useRef(null);
    const titleId = useId();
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
            aria-labelledby={titleId}
            onCancel={(event) => {
                event.preventDefault();
                onClose();
            }}
            className="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-950/50"
        >
            <form onSubmit={submit} className="space-y-4">
                <h2 id={titleId} className="text-lg font-semibold text-slate-950">{title}</h2>
                {children}
                <fieldset className="grid gap-3 pt-1.5 sm:grid-cols-2">
                    <legend className="text-sm font-medium text-slate-700">{dateLabel}</legend>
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
