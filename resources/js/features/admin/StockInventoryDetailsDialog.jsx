import React, { useEffect, useId, useRef, useState } from "react";
import axios from "axios";
import { FullStockInventoryDialog } from "./FullStockInventoryDialog";
import { ProductStockInventoryDialog } from "./ProductStockInventoryDialog";
import { requestErrorMessage } from "./requestErrorMessage";

function InventoryLoadingDialog({ error, onClose }) {
    const dialogRef = useRef(null);
    const titleId = useId();

    useEffect(() => {
        const dialog = dialogRef.current;
        dialog.showModal();
        return () => dialog.close();
    }, []);

    return (
        <dialog ref={dialogRef} aria-labelledby={titleId} onCancel={(event) => {
            event.preventDefault();
            onClose();
        }} className="m-auto w-[calc(100%-2rem)] max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-950/50">
            <div className="flex items-center justify-between gap-3">
                <h2 id={titleId} className="text-lg font-semibold text-slate-950">Détail de l’inventaire</h2>
                <button type="button" onClick={onClose} className="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Fermer</button>
            </div>
            {error ? <p role="alert" className="text-sm text-red-700">{error}</p> : <p role="status" className="text-sm text-slate-600">Chargement de l’inventaire…</p>}
        </dialog>
    );
}

export function StockInventoryDetailsDialog({ inventoryId, onClose, onSaved }) {
    const [details, setDetails] = useState(null);
    const [error, setError] = useState("");

    useEffect(() => {
        const controller = new AbortController();
        axios.get("/api/admin/categories/products/inventories/details", {
            params: { inventory_encrypted_id: inventoryId },
            signal: controller.signal,
        }).then(({ data }) => {
            if (!controller.signal.aborted) setDetails(data);
        }).catch((requestError) => {
            if (!controller.signal.aborted) setError(requestErrorMessage(requestError, "Impossible d’ouvrir l’inventaire."));
        });

        return () => controller.abort();
    }, [inventoryId]);

    if (!details) return <InventoryLoadingDialog error={error} onClose={onClose} />;

    if (details.entry) {
        return <ProductStockInventoryDialog
            initialInventory={details.entry}
            trackingEnabled={details.entry.product.track_stock}
            product={details.entry.product}
            productId={details.entry.product.encrypted_id}
            onClose={onClose}
            onSaved={onSaved}
        />;
    }

    return <FullStockInventoryDialog
        initialInventory={details.inventory}
        readOnly={details.inventory.type !== "FULL"}
        onClose={onClose}
        onSaved={onSaved}
    />;
}
