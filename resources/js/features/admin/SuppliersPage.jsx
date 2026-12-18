import React, { useEffect, useState } from "react";
import axios from "axios";
import { useNavigate } from "react-router-dom";

const emptySupplier = {
    code: "",
    name: "",
    legal_name: "",
    type: "COMPANY",
    nif: "",
    stat: "",
    rcs: "",
    phone: "",
    email: "",
    website: "",
    currency: "MGA",
    description: "",
    notes: "",
    is_active: true,
    primary_contact: { first_name: "", last_name: "", position: "", phone: "", email: "" },
    primary_address: { address: "", city: "", region: "", country: "Madagascar" },
};

const supplierTypes = [
    { value: "COMPANY", label: "Entreprise" },
    { value: "INDIVIDUAL", label: "Personne physique" },
    { value: "OTHER", label: "Autre" },
];

export function SuppliersPage() {
    const navigate = useNavigate();
    const [suppliers, setSuppliers] = useState([]);
    const [abilities, setAbilities] = useState({ create: false, update: false, delete: false, restore: false });
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [status, setStatus] = useState("");
    const [showArchived, setShowArchived] = useState(false);
    const [page, setPage] = useState(1);
    const [reloadVersion, setReloadVersion] = useState(0);
    const [isLoading, setIsLoading] = useState(true);
    const [isSaving, setIsSaving] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);
    const [supplier, setSupplier] = useState(emptySupplier);
    const [editingId, setEditingId] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [feedback, setFeedback] = useState(null);
    const [validationErrors, setValidationErrors] = useState({});

    useEffect(() => {
        let isCurrent = true;
        const timeoutId = window.setTimeout(() => {
            setIsLoading(true);
            axios.get("/api/admin/suppliers", {
                params: {
                    search: search.trim() || undefined,
                    status: showArchived ? undefined : status || undefined,
                    trashed: showArchived ? 1 : undefined,
                    page,
                    per_page: 20,
                },
            }).then(({ data }) => {
                if (isCurrent) {
                    setSuppliers(data.data);
                    setMeta(data.meta);
                    setAbilities(data.abilities);
                }
            }).catch(() => {
                if (isCurrent) {
                    setFeedback({ type: "error", message: "Impossible de charger les fournisseurs." });
                }
            }).finally(() => {
                if (isCurrent) {
                    setIsLoading(false);
                }
            });
        }, 180);

        return () => {
            isCurrent = false;
            window.clearTimeout(timeoutId);
        };
    }, [search, status, showArchived, page, reloadVersion]);

    function openCreateModal() {
        setSupplier(emptySupplier);
        setEditingId(null);
        setValidationErrors({});
        setIsFormOpen(true);
    }

    function openEditModal(item) {
        setSupplier({ ...emptySupplier, ...item,
            primary_contact: { ...emptySupplier.primary_contact, ...(item.primary_contact ?? {}) },
            primary_address: { ...emptySupplier.primary_address, ...(item.primary_address ?? {}) },
        });
        setEditingId(item.encrypted_id);
        setValidationErrors({});
        setIsFormOpen(true);
    }

    function updateField(event) {
        const { name, value, checked, type } = event.target;
        setSupplier((current) => ({ ...current, [name]: type === "checkbox" ? checked : value }));
    }

    function updateNestedField(group, event) {
        const { name, value } = event.target;
        setSupplier((current) => ({ ...current, [group]: { ...current[group], [name]: value } }));
    }

    async function handleSubmit(event) {
        event.preventDefault();
        setIsSaving(true);
        setFeedback(null);
        setValidationErrors({});

        try {
            const payload = { ...supplier, ...(editingId ? { encrypted_id: editingId } : {}) };
            const { data } = editingId
                ? await axios.put("/api/admin/suppliers", payload)
                : await axios.post("/api/admin/suppliers", payload);
            setFeedback({ type: "success", message: data.message });
            setIsFormOpen(false);
            setReloadVersion((version) => version + 1);
        } catch (error) {
            setValidationErrors(error.response?.data?.errors ?? {});
            setFeedback({ type: "error", message: "Le fournisseur n’a pas pu être enregistré. Vérifiez les champs indiqués." });
        } finally {
            setIsSaving(false);
        }
    }

    async function archiveSupplier() {
        setIsDeleting(true);
        setFeedback(null);
        try {
            const { data } = await axios.delete("/api/admin/suppliers", { data: { encrypted_id: deleteTarget.encrypted_id } });
            setFeedback({ type: "success", message: data.message });
            setDeleteTarget(null);
            setReloadVersion((version) => version + 1);
        } catch {
            setFeedback({ type: "error", message: "Le fournisseur n’a pas pu être archivé." });
        } finally {
            setIsDeleting(false);
        }
    }

    async function restoreSupplier(item) {
        setFeedback(null);
        try {
            const { data } = await axios.post("/api/admin/suppliers/restore", { encrypted_id: item.encrypted_id });
            setFeedback({ type: "success", message: data.message });
            setReloadVersion((version) => version + 1);
        } catch {
            setFeedback({ type: "error", message: "Le fournisseur n’a pas pu être restauré." });
        }
    }

    if (isLoading && suppliers.length === 0) {
        return <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement des fournisseurs…</p>;
    }

    return (
        <div className="space-y-5">
            <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p className="text-sm font-medium text-emerald-800">Achats & fournisseurs</p>
                    <h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Fournisseurs</h1>
                    <p className="mt-2 text-sm text-slate-600">Gérez les coordonnées, contacts et adresses de vos fournisseurs.</p>
                </div>
                {abilities.create && !showArchived && <button type="button" onClick={openCreateModal} className="inline-flex h-10 items-center justify-center rounded-xl bg-emerald-800 px-4 text-sm font-semibold text-white hover:bg-emerald-900">Ajouter un fournisseur</button>}
            </div>

            {feedback && <p className={`rounded-xl px-4 py-3 text-sm ${feedback.type === "success" ? "bg-emerald-50 text-emerald-800" : "bg-rose-50 text-rose-800"}`} role={feedback.type === "error" ? "alert" : "status"}>{feedback.message}</p>}

            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-[minmax(16rem,1fr)_12rem_auto] sm:items-center sm:p-5">
                    <input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Rechercher par code, nom, téléphone…" aria-label="Rechercher un fournisseur" className="h-10 w-full rounded-xl border border-slate-300 px-3.5 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />
                    <select value={showArchived ? "" : status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} disabled={showArchived} aria-label="Filtrer par statut" className="h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm disabled:bg-slate-100">
                        <option value="">Tous les statuts</option><option value="active">Actifs</option><option value="inactive">Inactifs</option>
                    </select>
                    <label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" checked={showArchived} onChange={(event) => { setShowArchived(event.target.checked); setPage(1); }} className="h-4 w-4 rounded border-slate-300 accent-emerald-800" />Archives</label>
                </div>

                <div className="overflow-x-auto">
                    <table className="min-w-[850px] w-full text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr><th className="px-5 py-3 font-semibold">Fournisseur</th><th className="px-5 py-3 font-semibold">Contact</th><th className="px-5 py-3 font-semibold">Adresse</th><th className="px-5 py-3 font-semibold">Statut</th><th className="px-5 py-3 text-right font-semibold">Actions</th></tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {suppliers.map((item) => (
                                <tr key={item.encrypted_id} className="align-top">
                                    <td className="px-5 py-4"><p className="font-semibold text-slate-900">{item.name}</p><p className="mt-1 text-xs text-slate-500">{item.code} · {supplierTypes.find(({ value }) => value === item.type)?.label ?? item.type}</p>{item.legal_name && <p className="mt-1 text-xs text-slate-500">{item.legal_name}</p>}</td>
                                    <td className="px-5 py-4 text-slate-600">{item.primary_contact ? <><p className="font-medium text-slate-800">{[item.primary_contact.first_name, item.primary_contact.last_name].filter(Boolean).join(" ")}</p><p className="mt-1">{item.primary_contact.phone || item.phone || "—"}</p><p>{item.primary_contact.email || item.email || "—"}</p></> : <><p>{item.phone || "—"}</p><p>{item.email || ""}</p></>}</td>
                                    <td className="px-5 py-4 text-slate-600">{item.primary_address ? <>{item.primary_address.address && <p>{item.primary_address.address}</p>}<p>{[item.primary_address.city, item.primary_address.region].filter(Boolean).join(", ")}</p><p className="text-xs text-slate-500">{item.primary_address.country}</p></> : "—"}</td>
                                    <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${showArchived ? "bg-slate-100 text-slate-600" : item.is_active ? "bg-emerald-50 text-emerald-800" : "bg-amber-50 text-amber-800"}`}>{showArchived ? "Archivé" : item.is_active ? "Actif" : "Inactif"}</span></td>
                                    <td className="px-5 py-4"><div className="flex justify-end gap-1.5">{showArchived ? abilities.restore && <button type="button" onClick={() => restoreSupplier(item)} className="rounded-md px-2 py-1 font-semibold text-emerald-700 hover:bg-emerald-50">Restaurer</button> : <><button type="button" onClick={() => navigate({ pathname: "/admin/purchases/suppliers/details", search: new URLSearchParams({ encrypted_id: item.encrypted_id }).toString() })} className="rounded-md px-2 py-1 font-semibold text-emerald-800 hover:bg-emerald-50">Détails</button>{abilities.update && <button type="button" onClick={() => openEditModal(item)} className="rounded-md px-2 py-1 font-semibold text-blue-700 hover:bg-blue-50">Modifier</button>}{abilities.delete && <button type="button" onClick={() => setDeleteTarget(item)} className="rounded-md px-2 py-1 font-semibold text-rose-700 hover:bg-rose-50">Archiver</button>}</>}</div></td>
                                </tr>
                            ))}
                            {suppliers.length === 0 && <tr><td colSpan="5" className="px-5 py-12 text-center text-sm text-slate-500">{isLoading ? "Chargement…" : showArchived ? "Aucun fournisseur archivé." : "Aucun fournisseur trouvé."}</td></tr>}
                        </tbody>
                    </table>
                </div>

                <div className="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600 sm:flex-row sm:items-center sm:justify-between">
                    <span>{meta.total} fournisseur{meta.total === 1 ? "" : "s"} · page {meta.current_page} sur {meta.last_page}</span>
                    <div className="flex gap-2"><button type="button" disabled={page <= 1 || isLoading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><button type="button" disabled={page >= meta.last_page || isLoading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div>
                </div>
            </section>

            {isFormOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4">
                    <form onSubmit={handleSubmit} role="dialog" aria-modal="true" aria-labelledby="supplier-form-title" className="my-auto max-h-[92vh] w-full max-w-4xl space-y-6 overflow-y-auto rounded-2xl bg-white p-5 shadow-2xl sm:p-7">
                        <div className="flex items-center justify-between gap-4 border-b border-slate-100 pb-4"><div><h2 id="supplier-form-title" className="text-xl font-semibold text-slate-950">{editingId ? "Modifier le fournisseur" : "Ajouter un fournisseur"}</h2><p className="mt-1 text-sm text-slate-500">Les champs marqués d’un astérisque sont obligatoires.</p></div><button type="button" disabled={isSaving} onClick={() => setIsFormOpen(false)} className="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Fermer</button></div>

                        <fieldset className="space-y-4"><legend className="font-semibold text-slate-900">Informations générales</legend><div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <SupplierInput name="code" label="Code fournisseur *" value={supplier.code} onChange={updateField} error={validationErrors.code?.[0]} required />
                            <SupplierInput name="name" label="Nom affiché *" value={supplier.name} onChange={updateField} error={validationErrors.name?.[0]} required />
                            <label className="space-y-1.5 text-sm font-medium text-slate-700">Type<select name="type" value={supplier.type} onChange={updateField} className={inputClass}>{supplierTypes.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}</select>{validationErrors.type?.[0] && <span className="block text-xs text-rose-700">{validationErrors.type[0]}</span>}</label>
                            <SupplierInput name="legal_name" label="Raison sociale" value={supplier.legal_name} onChange={updateField} error={validationErrors.legal_name?.[0]} />
                            <SupplierInput name="phone" label="Téléphone" value={supplier.phone} onChange={updateField} error={validationErrors.phone?.[0]} />
                            <SupplierInput name="email" label="E-mail" type="email" value={supplier.email} onChange={updateField} error={validationErrors.email?.[0]} />
                            <SupplierInput name="website" label="Site web" type="url" value={supplier.website} onChange={updateField} error={validationErrors.website?.[0]} />
                            <SupplierInput name="currency" label="Devise (code ISO) *" maxLength={3} value={supplier.currency} onChange={updateField} error={validationErrors.currency?.[0]} required />
                            {supplier.type === "COMPANY" && <><SupplierInput name="nif" label="NIF" value={supplier.nif} onChange={updateField} error={validationErrors.nif?.[0]} /><SupplierInput name="stat" label="STAT" value={supplier.stat} onChange={updateField} error={validationErrors.stat?.[0]} /><SupplierInput name="rcs" label="RCS" value={supplier.rcs} onChange={updateField} error={validationErrors.rcs?.[0]} /></>}
                        </div></fieldset>

                        <fieldset className="space-y-4"><legend className="font-semibold text-slate-900">Contact principal</legend><div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <SupplierNestedInput group="primary_contact" name="first_name" label="Prénom" value={supplier.primary_contact.first_name} onChange={updateNestedField} error={validationErrors["primary_contact.first_name"]?.[0]} />
                            <SupplierNestedInput group="primary_contact" name="last_name" label="Nom" value={supplier.primary_contact.last_name} onChange={updateNestedField} error={validationErrors["primary_contact.last_name"]?.[0]} />
                            <SupplierNestedInput group="primary_contact" name="position" label="Fonction" value={supplier.primary_contact.position} onChange={updateNestedField} error={validationErrors["primary_contact.position"]?.[0]} />
                            <SupplierNestedInput group="primary_contact" name="phone" label="Téléphone du contact" value={supplier.primary_contact.phone} onChange={updateNestedField} error={validationErrors["primary_contact.phone"]?.[0]} />
                            <SupplierNestedInput group="primary_contact" name="email" label="E-mail du contact" type="email" value={supplier.primary_contact.email} onChange={updateNestedField} error={validationErrors["primary_contact.email"]?.[0]} />
                        </div></fieldset>

                        <fieldset className="space-y-4"><legend className="font-semibold text-slate-900">Adresse principale</legend><div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <SupplierNestedInput group="primary_address" name="address" label="Adresse" value={supplier.primary_address.address} onChange={updateNestedField} error={validationErrors["primary_address.address"]?.[0]} />
                            <SupplierNestedInput group="primary_address" name="city" label="Ville" value={supplier.primary_address.city} onChange={updateNestedField} error={validationErrors["primary_address.city"]?.[0]} />
                            <SupplierNestedInput group="primary_address" name="region" label="Région" value={supplier.primary_address.region} onChange={updateNestedField} error={validationErrors["primary_address.region"]?.[0]} />
                            <SupplierNestedInput group="primary_address" name="country" label="Pays" value={supplier.primary_address.country} onChange={updateNestedField} error={validationErrors["primary_address.country"]?.[0]} />
                        </div></fieldset>

                        <div className="grid gap-4 sm:grid-cols-2"><SupplierTextarea name="description" label="Description" value={supplier.description} onChange={updateField} /><SupplierTextarea name="notes" label="Notes internes" value={supplier.notes} onChange={updateField} /></div>
                        <label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" name="is_active" checked={supplier.is_active} onChange={updateField} className="h-4 w-4 rounded border-slate-300 accent-emerald-800" />Fournisseur actif</label>
                        {feedback?.type === "error" && <p className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700" role="alert">{feedback.message}</p>}
                        <div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" disabled={isSaving} onClick={() => setIsFormOpen(false)} className="h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Annuler</button><button type="submit" disabled={isSaving} className="h-10 rounded-xl bg-emerald-800 px-4 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-60">{isSaving ? "Enregistrement…" : "Enregistrer"}</button></div>
                    </form>
                </div>
            )}

            {deleteTarget && (
                <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4"><section role="alertdialog" aria-modal="true" aria-labelledby="archive-supplier-title" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 id="archive-supplier-title" className="text-lg font-semibold text-slate-950">Archiver ce fournisseur ?</h2><p className="mt-2 text-sm leading-6 text-slate-600">« {deleteTarget.name} » sera retiré de la liste active. Vous pourrez le restaurer depuis les archives.</p><div className="mt-6 flex justify-end gap-3"><button type="button" disabled={isDeleting} onClick={() => setDeleteTarget(null)} className="h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700">Annuler</button><button type="button" disabled={isDeleting} onClick={archiveSupplier} className="h-10 rounded-xl bg-rose-700 px-4 text-sm font-semibold text-white disabled:opacity-60">{isDeleting ? "Archivage…" : "Archiver"}</button></div></section></div>
            )}
        </div>
    );
}

const inputClass = "mt-1.5 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10";

function SupplierInput({ name, label, value, onChange, error, type = "text", required = false, maxLength }) {
    return <label className="space-y-1.5 text-sm font-medium text-slate-700">{label}<input name={name} type={type} value={value ?? ""} onChange={onChange} required={required} maxLength={maxLength} className={inputClass} />{error && <span className="block text-xs text-rose-700">{error}</span>}</label>;
}

function SupplierNestedInput({ group, name, label, value, onChange, error, type = "text" }) {
    return <label className="space-y-1.5 text-sm font-medium text-slate-700">{label}<input name={name} type={type} value={value ?? ""} onChange={(event) => onChange(group, event)} className={inputClass} />{error && <span className="block text-xs text-rose-700">{error}</span>}</label>;
}

function SupplierTextarea({ name, label, value, onChange }) {
    return <label className="space-y-1.5 text-sm font-medium text-slate-700">{label}<textarea name={name} rows={3} value={value ?? ""} onChange={onChange} className="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" /></label>;
}
