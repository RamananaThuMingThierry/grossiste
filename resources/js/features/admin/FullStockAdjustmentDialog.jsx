import React, { useEffect, useId, useRef, useState } from "react";
import axios from "axios";
import { formatStockDate, StockOperationStatus } from "./ProductStockInventoryDialog";
import { formatQuantity } from "./StockQuantityVariation";
import { requestErrorMessage } from "./requestErrorMessage";

const endpoint = "/api/admin/categories/products/adjustments/full";
const inputClass = "w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900";
const primaryClass = "rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-50";
const secondaryClass = "rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50";
const validQuantity = /^\d{1,12}([.,]\d{1,6})?$/;

export function FullStockAdjustmentDialog({ adjustmentId = null, warehouses = [], onClose, onSaved }) {
    const dialogRef = useRef(null);
    const titleId = useId();
    const [adjustment, setAdjustment] = useState(null);
    const [warehouseId, setWarehouseId] = useState(warehouses.length === 1 ? warehouses[0].encrypted_id : "");
    const [products, setProducts] = useState([]);
    const [quantities, setQuantities] = useState({});
    const [type, setType] = useState("CORRECTION");
    const [saving, setSaving] = useState(false);
    const [loading, setLoading] = useState(Boolean(adjustmentId));
    const [error, setError] = useState("");
    const [message, setMessage] = useState("");
    const [cancelling, setCancelling] = useState(false);
    const [productSearch, setProductSearch] = useState("");
    const [productPage, setProductPage] = useState(1);
    const editable = !adjustment || (adjustment.status === "DRAFT" && !cancelling);
    const canManage = adjustment && ["DRAFT", "PENDING_VALIDATION"].includes(adjustment.status);

    useEffect(() => {
        const dialog = dialogRef.current;
        dialog.showModal();
        return () => dialog.close();
    }, []);

    useEffect(() => {
        if (!adjustmentId) return;
        axios.get(`${endpoint}/details`, { params: { adjustment_encrypted_id: adjustmentId } }).then(({ data }) => {
            setAdjustment(data.adjustment);
            setType(data.adjustment.type);
            setWarehouseId(data.adjustment.warehouse?.encrypted_id ?? "");
            setQuantities(Object.fromEntries(data.adjustment.items.map((item) => [item.id, item.quantity_after])));
        }).catch((requestError) => setError(requestErrorMessage(requestError, "Impossible de charger l’ajustement.")))
            .finally(() => setLoading(false));
    }, [adjustmentId]);

    useEffect(() => {
        if (!warehouseId || adjustmentId) return;
        axios.get(`${endpoint}/products`, { params: { warehouse_encrypted_id: warehouseId } }).then(({ data }) => {
            setProducts(data.products);
            setQuantities(Object.fromEntries(data.products.map((product) => [product.product_encrypted_id, product.quantity_before])));
        }).catch((requestError) => setError(requestErrorMessage(requestError, "Impossible de charger les produits de cet entrepôt.")));
    }, [warehouseId, adjustmentId]);

    async function save(fields, action) {
        if (saving) return;
        setSaving(true);
        setError("");
        setMessage("");
        try {
            const { data } = await axios({ method: adjustment ? "put" : "post", url: endpoint, data: { ...fields, ...(adjustment ? { adjustment_encrypted_id: adjustment.adjustment_encrypted_id, action } : {}) } });
            setAdjustment(data.adjustment);
            setQuantities(Object.fromEntries(data.adjustment.items.map((item) => [item.id, item.quantity_after])));
            setCancelling(false);
            setMessage(data.message);
            onSaved();
        } catch (requestError) {
            setError(requestErrorMessage(requestError, "Impossible d’enregistrer l’ajustement."));
        } finally {
            setSaving(false);
        }
    }

    function submitDraft(event, action) {
        event.preventDefault();
        const fields = Object.fromEntries(new FormData(event.currentTarget));
        let lines = adjustment
            ? adjustment.items.map((item) => ({ id: item.id, quantity_after: String(quantities[item.id] ?? "").replace(",", ".") }))
            : products.map((product) => ({ product_encrypted_id: product.product_encrypted_id, quantity_after: String(quantities[product.product_encrypted_id] ?? "").replace(",", ".") }));
        if (!adjustment) {
            lines = lines.filter((line, index) => Number(line.quantity_after) !== Number(products[index].quantity_before));
        }
        if (!lines.length) {
            setError("Modifiez la quantité d’au moins un produit pour créer l’ajustement.");
            return;
        }
        const invalid = lines.find((line) => !validQuantity.test(line.quantity_after));
        if (invalid) {
            setError("Renseignez une quantité valide pour chaque produit.");
            return;
        }
        save({ ...fields, items: lines }, action);
    }

    const rows = adjustment?.items ?? products.map((product) => ({
        id: product.product_encrypted_id, product, quantity_before: product.quantity_before,
        quantity_after: quantities[product.product_encrypted_id] ?? product.quantity_before,
    }));
    const searchTerm = productSearch.trim().toLocaleLowerCase("fr");
    const matchingRows = rows.filter((item) => `${item.product.name} ${item.product.code}`.toLocaleLowerCase("fr").includes(searchTerm));
    const pageCount = Math.max(1, Math.ceil(matchingRows.length / 25));
    const visibleRows = matchingRows.slice((productPage - 1) * 25, productPage * 25);

    return (
        <dialog ref={dialogRef} aria-labelledby={titleId} onCancel={(event) => { event.preventDefault(); if (!saving) onClose(); }} className="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-6xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-950/50">
            <div className="space-y-4" aria-busy={saving || loading}>
                <header className="flex flex-wrap items-start justify-between gap-3">
                    <div><h2 id={titleId} className="text-lg font-semibold text-slate-950">{adjustment ? `Ajustement ${adjustment.reference}` : "Nouvel ajustement groupé"}</h2>
                        {adjustment && <p className="mt-1 text-sm text-slate-600">{adjustment.warehouse?.name} · {formatStockDate(adjustment.adjustment_date)}</p>}</div>
                    <button type="button" onClick={onClose} disabled={saving} className={secondaryClass}>Fermer</button>
                </header>
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
                {message && <p role="status" className="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{message}</p>}
                {loading ? <p role="status" className="text-sm text-slate-600">Chargement…</p> : adjustmentId && !adjustment ? <p className="text-sm text-slate-600">Le dossier ne peut pas être affiché.</p> : (
                    <form onSubmit={(event) => submitDraft(event, adjustment ? "edit" : undefined)}>
                        <fieldset disabled={saving || !editable} className="space-y-4">
                            {!adjustment && <p className="text-sm text-slate-600">Le dossier regroupe tous les produits dont le suivi de stock est actif dans l’entrepôt sélectionné.</p>}
                            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                {!adjustment && <label className="space-y-1.5 text-sm font-medium text-slate-700">Entrepôt<select name="warehouse_encrypted_id" required value={warehouseId} onChange={(event) => { setWarehouseId(event.target.value); setProducts([]); setQuantities({}); }} className={inputClass}><option value="">Sélectionner un entrepôt</option>{warehouses.map((warehouse) => <option key={warehouse.code} value={warehouse.encrypted_id}>{warehouse.name} ({warehouse.code})</option>)}</select></label>}
                                <label className="space-y-1.5 text-sm font-medium text-slate-700">Type<select name="type" value={type} onChange={(event) => setType(event.target.value)} className={inputClass}><option value="CORRECTION">Correction</option><option value="DAMAGE">Détérioration</option><option value="LOSS">Perte</option></select></label>
                                <label className="space-y-1.5 text-sm font-medium text-slate-700">Date<input name="adjustment_date" type="date" required defaultValue={adjustment?.adjustment_date ?? new Date().toISOString().slice(0, 10)} className={inputClass} /></label>
                                <label className="space-y-1.5 text-sm font-medium text-slate-700">Motif<input name="reason" required maxLength={1000} defaultValue={adjustment?.reason ?? ""} className={inputClass} /></label>
                            </div>
                            <label className="block space-y-1.5 text-sm font-medium text-slate-700">Notes (facultatives)<textarea name="notes" rows={2} maxLength={10000} defaultValue={adjustment?.notes ?? ""} className={inputClass} /></label>
                            {adjustment && <StockOperationStatus status={adjustment.status} label={adjustment.status_label} />}
                            <div className="flex flex-wrap items-center justify-between gap-3"><input type="search" aria-label="Rechercher un produit dans l’ajustement" placeholder="Rechercher par nom ou code…" value={productSearch} onChange={(event) => { setProductSearch(event.target.value); setProductPage(1); }} className={`${inputClass} sm:max-w-sm`} /><span className="text-sm text-slate-600">{matchingRows.length} produit{matchingRows.length > 1 ? "s" : ""}</span></div>
                            <div className="overflow-x-auto rounded-lg border border-slate-200"><table className="w-full min-w-[700px] text-left text-sm"><thead className="bg-slate-50"><tr>{["Produit", "Disponible avant", "Disponible après", "Variation"].map((label) => <th key={label} className="px-3 py-2">{label}</th>)}</tr></thead>
                                <tbody className="divide-y divide-slate-100">{visibleRows.map((item) => {
                                    const current = quantities[item.id] ?? item.quantity_after;
                                    const delta = Number(String(current).replace(",", ".")) - Number(item.quantity_before);
                                    return <tr key={item.id}><th scope="row" className="px-3 py-2 font-medium text-slate-950">{item.product.name}<div className="text-xs text-slate-500">{item.product.code}{item.product.base_unit && ` · ${item.product.base_unit}`}</div></th>
                                        <td className="px-3 py-2 tabular-nums">{formatQuantity(item.quantity_before)}</td><td className="px-3 py-2">{editable ? <input aria-label={`Quantité après pour ${item.product.code}`} inputMode="decimal" maxLength={19} value={current ?? ""} onChange={(event) => setQuantities((state) => ({ ...state, [item.id]: event.target.value }))} className={`${inputClass} min-w-32 text-right tabular-nums`} /> : formatQuantity(current)}</td>
                                        <td className="px-3 py-2 tabular-nums">{Number.isFinite(delta) ? `${delta > 0 ? "+" : ""}${new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 6 }).format(delta)}` : "—"}</td></tr>;
                                })}{visibleRows.length === 0 && <tr><td colSpan={4} className="p-6 text-center text-slate-500">Aucun produit trouvé.</td></tr>}</tbody></table></div>
                            {pageCount > 1 && <nav aria-label="Pagination des produits de l’ajustement" className="flex items-center justify-between text-sm text-slate-600"><span>Page {productPage} sur {pageCount}</span><div className="flex gap-2"><button type="button" disabled={productPage === 1} onClick={() => setProductPage((page) => page - 1)} className={secondaryClass}>Précédent</button><button type="button" disabled={productPage === pageCount} onClick={() => setProductPage((page) => page + 1)} className={secondaryClass}>Suivant</button></div></nav>}
                            {editable && <div className="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4"><button type="submit" className={secondaryClass}>{adjustment ? "Enregistrer le brouillon" : "Créer le brouillon"}</button>{adjustment && <button type="button" onClick={(event) => submitDraft({ preventDefault: () => {}, currentTarget: event.currentTarget.form }, "submit")} className={primaryClass}>Soumettre pour validation</button>}</div>}
                        </fieldset>
                    </form>
                )}
                {canManage && !editable && <div className="space-y-3 border-t border-slate-100 pt-4">
                    {cancelling ? <form onSubmit={(event) => { event.preventDefault(); save({ cancellation_reason: new FormData(event.currentTarget).get("cancellation_reason") }, "cancel"); }} className="space-y-3"><textarea name="cancellation_reason" required maxLength={1000} rows={2} placeholder="Motif d’annulation" className={inputClass} /><div className="flex justify-end gap-2"><button type="button" onClick={() => setCancelling(false)} className={secondaryClass}>Retour</button><button className="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white">Confirmer l’annulation</button></div></form> : <div className="flex flex-wrap justify-end gap-2"><button type="button" onClick={() => setCancelling(true)} className="mr-auto rounded-lg px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Annuler l’ajustement</button>{adjustment.status === "PENDING_VALIDATION" && <><button type="button" onClick={() => save({}, "reopen")} className={secondaryClass}>Remettre en brouillon</button><button type="button" onClick={() => save({}, "validate")} className={primaryClass}>Valider et mettre à jour le stock</button></>}</div>}
                </div>}
            </div>
        </dialog>
    );
}
