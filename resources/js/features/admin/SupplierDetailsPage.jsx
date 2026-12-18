import React, { useEffect, useState } from "react";
import axios from "axios";
import { Link, useSearchParams } from "react-router-dom";

const tabs = [
    { id: "information", label: "Informations" },
    { id: "contacts", label: "Contact" },
    { id: "addresses", label: "Adresse" },
    { id: "documents", label: "Documents" },
];

const supplierTypeLabels = { COMPANY: "Entreprise", INDIVIDUAL: "Personne physique", OTHER: "Autre" };
const emptyContact = { first_name: "", last_name: "", position: "", phone: "", secondary_phone: "", email: "", is_primary: false, is_active: true, notes: "" };
const emptyAddress = { label: "", type: "HEAD_OFFICE", address: "", city: "", district: "", region: "", postal_code: "", country: "Madagascar", is_primary: false, is_active: true };

export function SupplierDetailsPage() {
    const [searchParams] = useSearchParams();
    const [activeTab, setActiveTab] = useState("information");
    const [details, setDetails] = useState(null);
    const [isLoading, setIsLoading] = useState(true);
    const [errorMessage, setErrorMessage] = useState("");
    const [reloadVersion, setReloadVersion] = useState(0);
    const encryptedId = searchParams.get("encrypted_id");

    useEffect(() => {
        let isCurrent = true;

        if (!encryptedId) {
            setErrorMessage("Aucun fournisseur n’a été sélectionné.");
            setIsLoading(false);

            return () => {
                isCurrent = false;
            };
        }

        axios.get("/api/admin/suppliers/details", { params: { encrypted_id: encryptedId } })
            .then(({ data }) => {
                if (isCurrent) {
                    setDetails(data);
                }
            })
            .catch(() => {
                if (isCurrent) {
                    setErrorMessage("Impossible de charger les détails du fournisseur.");
                }
            })
            .finally(() => {
                if (isCurrent) {
                    setIsLoading(false);
                }
            });

        return () => {
            isCurrent = false;
        };
    }, [encryptedId, reloadVersion]);

    if (isLoading) {
        return <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement des détails du fournisseur…</p>;
    }

    if (!details) {
        return <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"><SupplierBreadcrumbs /><p className="text-sm text-rose-700" role="alert">{errorMessage}</p></section>;
    }

    const { supplier, contacts, addresses, documents, abilities } = details;

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <SupplierBreadcrumbs supplierName={supplier.name} />
                    <div className="mt-3 flex flex-wrap items-center gap-3">
                        <h1 className="text-2xl font-semibold tracking-tight text-slate-950">{supplier.name}</h1>
                        <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${supplier.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-600"}`}>{supplier.is_active ? "Actif" : "Inactif"}</span>
                    </div>
                    <p className="mt-1 text-sm text-slate-500">{supplier.code} · {supplierTypeLabels[supplier.type] ?? supplier.type}</p>
                </div>
            </div>

            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="border-b border-slate-200 px-4 sm:px-6">
                    <div className="flex gap-2 overflow-x-auto" role="tablist" aria-label="Informations du fournisseur">
                        {tabs.map((tab) => (
                            <button key={tab.id} id={`supplier-tab-${tab.id}`} type="button" role="tab" aria-selected={activeTab === tab.id} aria-controls={`supplier-panel-${tab.id}`} onClick={() => setActiveTab(tab.id)} className={`min-w-fit border-b-2 px-4 py-4 text-sm font-semibold transition ${activeTab === tab.id ? "border-emerald-700 text-emerald-900" : "border-transparent text-slate-500 hover:text-slate-800"}`}>
                                {tab.label}
                            </button>
                        ))}
                    </div>
                </div>

                <div id={`supplier-panel-${activeTab}`} role="tabpanel" aria-labelledby={`supplier-tab-${activeTab}`} tabIndex="0" className="p-5 sm:p-7">
                    {activeTab === "information" && <SupplierInformation supplier={supplier} />}
                    {activeTab === "contacts" && <ContactsTab contacts={contacts} abilities={abilities} supplierEncryptedId={supplier.encrypted_id} onChanged={() => setReloadVersion((version) => version + 1)} />}
                    {activeTab === "addresses" && <AddressesTab addresses={addresses} abilities={abilities} supplierEncryptedId={supplier.encrypted_id} onChanged={() => setReloadVersion((version) => version + 1)} />}
                    {activeTab === "documents" && <DocumentsTab documents={documents} abilities={abilities} supplierEncryptedId={supplier.encrypted_id} onChanged={() => setReloadVersion((version) => version + 1)} />}
                </div>
            </section>
        </div>
    );
}

function SupplierBreadcrumbs({ supplierName }) {
    return (
        <nav aria-label="Fil d’Ariane">
            <ol className="flex flex-wrap items-center gap-2 text-sm">
                <li><Link to="/admin/purchases/dashboard" className="font-medium text-slate-500 hover:text-emerald-800">Achats & fournisseurs</Link></li>
                <li aria-hidden="true" className="text-slate-300">/</li>
                <li><Link to="/admin/purchases/suppliers" className="font-medium text-slate-500 hover:text-emerald-800">Fournisseurs</Link></li>
                {supplierName && <><li aria-hidden="true" className="text-slate-300">/</li><li aria-current="page" className="font-semibold text-slate-900">{supplierName}</li></>}
            </ol>
        </nav>
    );
}

function SupplierInformation({ supplier }) {
    const fields = [
        ["Nom affiché", supplier.name], ["Raison sociale", supplier.legal_name], ["Code fournisseur", supplier.code],
        ["Type", supplierTypeLabels[supplier.type] ?? supplier.type], ["Téléphone", supplier.phone], ["E-mail", supplier.email],
        ["Site web", supplier.website], ["Devise", supplier.currency], ["NIF", supplier.nif], ["STAT", supplier.stat], ["RCS", supplier.rcs],
    ];

    return <div className="space-y-6"><div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">{fields.map(([label, value]) => <DetailField key={label} label={label} value={value} />)}</div>{supplier.description && <DetailField label="Description" value={supplier.description} />}{supplier.notes && <DetailField label="Notes internes" value={supplier.notes} />}</div>;
}

function ContactsTab({ contacts, abilities, supplierEncryptedId, onChanged }) {
    const [contactForm, setContactForm] = useState(emptyContact);
    const [editingContact, setEditingContact] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [isSaving, setIsSaving] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);
    const [feedback, setFeedback] = useState(null);
    const [validationErrors, setValidationErrors] = useState({});

    function openCreateModal() {
        setContactForm({ ...emptyContact, is_primary: contacts.length === 0 });
        setEditingContact(null);
        setValidationErrors({});
        setIsFormOpen(true);
    }

    function openEditModal(contact) {
        setContactForm({ ...emptyContact, ...contact });
        setEditingContact(contact);
        setValidationErrors({});
        setIsFormOpen(true);
    }

    function updateField(event) {
        const { name, value, checked, type } = event.target;
        setContactForm((current) => {
            const nextValue = type === "checkbox" ? checked : value;
            if (name === "is_active" && !checked) {
                return { ...current, is_active: false, is_primary: false };
            }
            if (name === "is_primary" && checked) {
                return { ...current, is_primary: true, is_active: true };
            }

            return { ...current, [name]: nextValue };
        });
    }

    async function saveContact(event) {
        event.preventDefault();
        setIsSaving(true);
        setFeedback(null);
        setValidationErrors({});

        try {
            const payload = {
                ...contactForm,
                supplier_encrypted_id: supplierEncryptedId,
                ...(editingContact ? { contact_encrypted_id: editingContact.encrypted_id } : {}),
            };
            const { data } = editingContact
                ? await axios.put("/api/admin/suppliers/contacts", payload)
                : await axios.post("/api/admin/suppliers/contacts", payload);
            setFeedback({ type: "success", message: data.message });
            setIsFormOpen(false);
            onChanged();
        } catch (error) {
            setValidationErrors(error.response?.data?.errors ?? {});
            setFeedback({ type: "error", message: "Le contact n’a pas pu être enregistré. Vérifiez les champs indiqués." });
        } finally {
            setIsSaving(false);
        }
    }

    async function deleteContact() {
        setIsDeleting(true);
        setFeedback(null);
        try {
            const { data } = await axios.delete("/api/admin/suppliers/contacts", {
                data: { supplier_encrypted_id: supplierEncryptedId, contact_encrypted_id: deleteTarget.encrypted_id },
            });
            setFeedback({ type: "success", message: data.message });
            setDeleteTarget(null);
            onChanged();
        } catch {
            setFeedback({ type: "error", message: "Le contact n’a pas pu être supprimé." });
        } finally {
            setIsDeleting(false);
        }
    }

    return (
        <div className="space-y-5">
            {feedback && <p className={`rounded-xl px-4 py-3 text-sm ${feedback.type === "success" ? "bg-emerald-50 text-emerald-800" : "bg-rose-50 text-rose-800"}`} role={feedback.type === "error" ? "alert" : "status"}>{feedback.message}</p>}
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div><h2 className="font-semibold text-slate-950">Contacts fournisseurs</h2><p className="mt-1 text-sm text-slate-500">Gérez les interlocuteurs associés à ce fournisseur.</p></div>
                {abilities.update_contacts && <button type="button" onClick={openCreateModal} className="h-10 rounded-xl bg-emerald-800 px-4 text-sm font-semibold text-white hover:bg-emerald-900">Ajouter un contact</button>}
            </div>

            {contacts.length === 0 ? <EmptyDetails message="Aucun contact n’est enregistré pour ce fournisseur." /> : (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {contacts.map((contact) => (
                        <article key={contact.encrypted_id} className="flex flex-col justify-between gap-5 rounded-xl border border-slate-200 p-5">
                            <div>
                                <div className="flex items-start justify-between gap-3"><h3 className="font-semibold text-slate-950">{[contact.first_name, contact.last_name].filter(Boolean).join(" ")}</h3>{contact.is_primary && <span className="rounded-full bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-800">Principal</span>}</div>
                                {contact.position && <p className="mt-1 text-sm text-slate-500">{contact.position}</p>}
                                <div className="mt-4 space-y-1 text-sm text-slate-600"><p>{contact.phone || "Téléphone non renseigné"}</p>{contact.secondary_phone && <p>{contact.secondary_phone}</p>}<p>{contact.email || "E-mail non renseigné"}</p></div>
                                <span className={`mt-4 inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${contact.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-500"}`}>{contact.is_active ? "Actif" : "Inactif"}</span>
                                {contact.notes && <p className="mt-3 text-sm text-slate-500">{contact.notes}</p>}
                            </div>
                            {(abilities.update_contacts || abilities.delete_contacts) && <div className="flex justify-end gap-2 border-t border-slate-100 pt-4">{abilities.update_contacts && <button type="button" onClick={() => openEditModal(contact)} className="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Modifier</button>}{abilities.delete_contacts && <button type="button" onClick={() => setDeleteTarget(contact)} className="rounded-lg border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Supprimer</button>}</div>}
                        </article>
                    ))}
                </div>
            )}

            {isFormOpen && <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4"><form onSubmit={saveContact} role="dialog" aria-modal="true" aria-labelledby="supplier-contact-form-title" className="my-auto max-h-[90vh] w-full max-w-2xl space-y-5 overflow-y-auto rounded-2xl bg-white p-5 shadow-2xl sm:p-7">
                <div className="flex items-center justify-between gap-4 border-b border-slate-100 pb-4"><div><h2 id="supplier-contact-form-title" className="text-lg font-semibold text-slate-950">{editingContact ? "Modifier le contact" : "Ajouter un contact"}</h2><p className="mt-1 text-sm text-slate-500">Le nom de famille est obligatoire.</p></div><button type="button" disabled={isSaving} onClick={() => setIsFormOpen(false)} className="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100">Fermer</button></div>
                <div className="grid gap-4 sm:grid-cols-2"><ContactInput name="first_name" label="Prénom" value={contactForm.first_name} onChange={updateField} error={validationErrors.first_name?.[0]} /><ContactInput name="last_name" label="Nom *" value={contactForm.last_name} onChange={updateField} error={validationErrors.last_name?.[0]} required /><ContactInput name="position" label="Fonction" value={contactForm.position} onChange={updateField} error={validationErrors.position?.[0]} /><ContactInput name="phone" label="Téléphone" value={contactForm.phone} onChange={updateField} error={validationErrors.phone?.[0]} /><ContactInput name="secondary_phone" label="Téléphone secondaire" value={contactForm.secondary_phone} onChange={updateField} error={validationErrors.secondary_phone?.[0]} /><ContactInput name="email" label="E-mail" type="email" value={contactForm.email} onChange={updateField} error={validationErrors.email?.[0]} /></div>
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">Notes<textarea name="notes" rows={3} value={contactForm.notes ?? ""} onChange={updateField} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />{validationErrors.notes?.[0] && <span className="block text-xs text-rose-700">{validationErrors.notes[0]}</span>}</label>
                <div className="flex flex-wrap gap-x-6 gap-y-3"><label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" name="is_primary" checked={contactForm.is_primary} onChange={updateField} className="h-4 w-4 rounded border-slate-300 accent-emerald-800" />Contact principal</label><label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" name="is_active" checked={contactForm.is_active} onChange={updateField} className="h-4 w-4 rounded border-slate-300 accent-emerald-800" />Contact actif</label></div>
                {feedback?.type === "error" && <p className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700" role="alert">{feedback.message}</p>}
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" disabled={isSaving} onClick={() => setIsFormOpen(false)} className="h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700">Annuler</button><button type="submit" disabled={isSaving} className="h-10 rounded-xl bg-emerald-800 px-4 text-sm font-semibold text-white disabled:opacity-60">{isSaving ? "Enregistrement…" : "Enregistrer"}</button></div>
            </form></div>}

            {deleteTarget && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4"><section role="alertdialog" aria-modal="true" aria-labelledby="delete-supplier-contact-title" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 id="delete-supplier-contact-title" className="text-lg font-semibold text-slate-950">Supprimer ce contact ?</h2><p className="mt-2 text-sm text-slate-600">Le contact « {[deleteTarget.first_name, deleteTarget.last_name].filter(Boolean).join(" ")} » sera supprimé.</p><div className="mt-6 flex justify-end gap-3"><button type="button" disabled={isDeleting} onClick={() => setDeleteTarget(null)} className="h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700">Annuler</button><button type="button" disabled={isDeleting} onClick={deleteContact} className="h-10 rounded-xl bg-rose-700 px-4 text-sm font-semibold text-white disabled:opacity-60">{isDeleting ? "Suppression…" : "Supprimer"}</button></div></section></div>}
        </div>
    );
}

function ContactInput({ name, label, value, onChange, error, type = "text", required = false }) {
    return <label className="space-y-1.5 text-sm font-medium text-slate-700">{label}<input name={name} type={type} value={value ?? ""} onChange={onChange} required={required} className="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />{error && <span className="block text-xs text-rose-700">{error}</span>}</label>;
}

function AddressesTab({ addresses, abilities, supplierEncryptedId, onChanged }) {
    const [addressForm, setAddressForm] = useState(emptyAddress);
    const [editingAddress, setEditingAddress] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [isSaving, setIsSaving] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);
    const [feedback, setFeedback] = useState(null);
    const [validationErrors, setValidationErrors] = useState({});

    function openCreateModal() {
        setAddressForm({ ...emptyAddress, is_primary: addresses.length === 0 });
        setEditingAddress(null);
        setValidationErrors({});
        setIsFormOpen(true);
    }

    function openEditModal(address) {
        setAddressForm({ ...emptyAddress, ...address });
        setEditingAddress(address);
        setValidationErrors({});
        setIsFormOpen(true);
    }

    function updateField(event) {
        const { name, value, checked, type } = event.target;
        setAddressForm((current) => {
            if (name === "is_active" && !checked) {
                return { ...current, is_active: false, is_primary: false };
            }
            if (name === "is_primary" && checked) {
                return { ...current, is_primary: true, is_active: true };
            }

            return { ...current, [name]: type === "checkbox" ? checked : value };
        });
    }

    async function saveAddress(event) {
        event.preventDefault();
        setIsSaving(true);
        setFeedback(null);
        setValidationErrors({});

        try {
            const payload = {
                ...addressForm,
                supplier_encrypted_id: supplierEncryptedId,
                ...(editingAddress ? { address_encrypted_id: editingAddress.encrypted_id } : {}),
            };
            const { data } = editingAddress
                ? await axios.put("/api/admin/suppliers/addresses", payload)
                : await axios.post("/api/admin/suppliers/addresses", payload);
            setFeedback({ type: "success", message: data.message });
            setIsFormOpen(false);
            onChanged();
        } catch (error) {
            setValidationErrors(error.response?.data?.errors ?? {});
            setFeedback({ type: "error", message: "L’adresse n’a pas pu être enregistrée. Vérifiez les champs indiqués." });
        } finally {
            setIsSaving(false);
        }
    }

    async function deleteAddress() {
        setIsDeleting(true);
        setFeedback(null);
        try {
            const { data } = await axios.delete("/api/admin/suppliers/addresses", {
                data: { supplier_encrypted_id: supplierEncryptedId, address_encrypted_id: deleteTarget.encrypted_id },
            });
            setFeedback({ type: "success", message: data.message });
            setDeleteTarget(null);
            onChanged();
        } catch {
            setFeedback({ type: "error", message: "L’adresse n’a pas pu être supprimée." });
        } finally {
            setIsDeleting(false);
        }
    }

    return (
        <div className="space-y-5">
            {feedback && <p className={`rounded-xl px-4 py-3 text-sm ${feedback.type === "success" ? "bg-emerald-50 text-emerald-800" : "bg-rose-50 text-rose-800"}`} role={feedback.type === "error" ? "alert" : "status"}>{feedback.message}</p>}
            <div className="flex flex-wrap items-center justify-between gap-3"><div><h2 className="font-semibold text-slate-950">Adresses fournisseurs</h2><p className="mt-1 text-sm text-slate-500">Gérez les adresses de siège, de facturation et d’entrepôt.</p></div>{abilities.update_addresses && <button type="button" onClick={openCreateModal} className="h-10 rounded-xl bg-emerald-800 px-4 text-sm font-semibold text-white hover:bg-emerald-900">Ajouter une adresse</button>}</div>

            {addresses.length === 0 ? <EmptyDetails message="Aucune adresse n’est enregistrée pour ce fournisseur." /> : (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {addresses.map((address) => (
                        <article key={address.encrypted_id} className="flex flex-col justify-between gap-5 rounded-xl border border-slate-200 p-5">
                            <div>
                                <div className="flex items-start justify-between gap-3"><div><h3 className="font-semibold text-slate-950">{address.label || addressTypeLabels[address.type] || address.type}</h3><p className="mt-1 text-xs text-slate-500">{addressTypeLabels[address.type] || address.type}</p></div>{address.is_primary && <span className="rounded-full bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-800">Principale</span>}</div>
                                <p className="mt-4 whitespace-pre-line text-sm text-slate-700">{address.address}</p>
                                <p className="mt-2 text-sm text-slate-600">{[address.city, address.district, address.region, address.postal_code].filter(Boolean).join(", ")}</p>
                                <p className="mt-1 text-sm text-slate-500">{address.country}</p>
                                <span className={`mt-4 inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${address.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-500"}`}>{address.is_active ? "Actif" : "Inactif"}</span>
                            </div>
                            {(abilities.update_addresses || abilities.delete_addresses) && <div className="flex justify-end gap-2 border-t border-slate-100 pt-4">{abilities.update_addresses && <button type="button" onClick={() => openEditModal(address)} className="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Modifier</button>}{abilities.delete_addresses && <button type="button" onClick={() => setDeleteTarget(address)} className="rounded-lg border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Supprimer</button>}</div>}
                        </article>
                    ))}
                </div>
            )}

            {isFormOpen && <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4"><form onSubmit={saveAddress} role="dialog" aria-modal="true" aria-labelledby="supplier-address-form-title" className="my-auto max-h-[90vh] w-full max-w-3xl space-y-5 overflow-y-auto rounded-2xl bg-white p-5 shadow-2xl sm:p-7">
                <div className="flex items-center justify-between gap-4 border-b border-slate-100 pb-4"><div><h2 id="supplier-address-form-title" className="text-lg font-semibold text-slate-950">{editingAddress ? "Modifier l’adresse" : "Ajouter une adresse"}</h2><p className="mt-1 text-sm text-slate-500">Renseignez l’adresse complète du fournisseur.</p></div><button type="button" disabled={isSaving} onClick={() => setIsFormOpen(false)} className="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100">Fermer</button></div>
                <div className="grid gap-4 sm:grid-cols-2"><AddressInput name="label" label="Libellé" value={addressForm.label} onChange={updateField} error={validationErrors.label?.[0]} /><label className="space-y-1.5 text-sm font-medium text-slate-700">Type<select name="type" value={addressForm.type} onChange={updateField} className={addressInputClass}>{Object.entries(addressTypeLabels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select>{validationErrors.type?.[0] && <span className="block text-xs text-rose-700">{validationErrors.type[0]}</span>}</label>
                    <label className="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">Adresse complète *<textarea name="address" required rows={3} value={addressForm.address} onChange={updateField} className="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />{validationErrors.address?.[0] && <span className="block text-xs text-rose-700">{validationErrors.address[0]}</span>}</label>
                    <AddressInput name="city" label="Ville" value={addressForm.city} onChange={updateField} error={validationErrors.city?.[0]} /><AddressInput name="district" label="District" value={addressForm.district} onChange={updateField} error={validationErrors.district?.[0]} /><AddressInput name="region" label="Région" value={addressForm.region} onChange={updateField} error={validationErrors.region?.[0]} /><AddressInput name="postal_code" label="Code postal" value={addressForm.postal_code} onChange={updateField} error={validationErrors.postal_code?.[0]} /><AddressInput name="country" label="Pays *" value={addressForm.country} onChange={updateField} error={validationErrors.country?.[0]} required /></div>
                <div className="flex flex-wrap gap-x-6 gap-y-3"><label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" name="is_primary" checked={addressForm.is_primary} onChange={updateField} className="h-4 w-4 rounded border-slate-300 accent-emerald-800" />Adresse principale</label><label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" name="is_active" checked={addressForm.is_active} onChange={updateField} className="h-4 w-4 rounded border-slate-300 accent-emerald-800" />Adresse active</label></div>
                {feedback?.type === "error" && <p className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700" role="alert">{feedback.message}</p>}
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" disabled={isSaving} onClick={() => setIsFormOpen(false)} className="h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700">Annuler</button><button type="submit" disabled={isSaving} className="h-10 rounded-xl bg-emerald-800 px-4 text-sm font-semibold text-white disabled:opacity-60">{isSaving ? "Enregistrement…" : "Enregistrer"}</button></div>
            </form></div>}

            {deleteTarget && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4"><section role="alertdialog" aria-modal="true" aria-labelledby="delete-supplier-address-title" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 id="delete-supplier-address-title" className="text-lg font-semibold text-slate-950">Supprimer cette adresse ?</h2><p className="mt-2 text-sm text-slate-600">L’adresse « {deleteTarget.label || addressTypeLabels[deleteTarget.type]} » sera supprimée.</p><div className="mt-6 flex justify-end gap-3"><button type="button" disabled={isDeleting} onClick={() => setDeleteTarget(null)} className="h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700">Annuler</button><button type="button" disabled={isDeleting} onClick={deleteAddress} className="h-10 rounded-xl bg-rose-700 px-4 text-sm font-semibold text-white disabled:opacity-60">{isDeleting ? "Suppression…" : "Supprimer"}</button></div></section></div>}
        </div>
    );
}

const addressInputClass = "mt-1.5 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10";

function AddressInput({ name, label, value, onChange, error, required = false }) {
    return <label className="space-y-1.5 text-sm font-medium text-slate-700">{label}<input name={name} value={value ?? ""} onChange={onChange} required={required} className={addressInputClass} />{error && <span className="block text-xs text-rose-700">{error}</span>}</label>;
}

const addressTypeLabels = { HEAD_OFFICE: "Siège social", BILLING: "Facturation", WAREHOUSE: "Entrepôt", OTHER: "Autre" };

function DocumentsTab({ documents, abilities, supplierEncryptedId, onChanged }) {
    const emptyForm = { type: "CONTRACT", name: "", reference: "", issued_at: "", expires_at: "", notes: "", file: null };
    const [documentForm, setDocumentForm] = useState(emptyForm);
    const [editingDocument, setEditingDocument] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [isSaving, setIsSaving] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);
    const [feedback, setFeedback] = useState(null);
    const [validationErrors, setValidationErrors] = useState({});

    function openCreateModal() {
        setDocumentForm({ ...emptyForm });
        setEditingDocument(null);
        setValidationErrors({});
        setIsFormOpen(true);
    }

    function openEditModal(document) {
        setDocumentForm({ ...emptyForm, ...document, file: null });
        setEditingDocument(document);
        setValidationErrors({});
        setIsFormOpen(true);
    }

    function updateDocumentField(event) {
        const { name, value, files } = event.target;
        setDocumentForm((current) => ({ ...current, [name]: name === "file" ? files?.[0] ?? null : value }));
    }

    async function saveDocument(event) {
        event.preventDefault();
        setIsSaving(true);
        setFeedback(null);
        setValidationErrors({});
        const payload = new FormData();
        payload.append("supplier_encrypted_id", supplierEncryptedId);
        if (editingDocument) {
            payload.append("_method", "PUT");
            payload.append("document_encrypted_id", editingDocument.encrypted_id);
        }
        Object.entries(documentForm).forEach(([key, value]) => {
            if (value !== null && value !== "") payload.append(key, value);
        });

        try {
            const { data } = await axios.post("/api/admin/suppliers/documents", payload);
            setFeedback({ type: "success", message: data.message });
            setIsFormOpen(false);
            onChanged();
        } catch (error) {
            setValidationErrors(error.response?.data?.errors ?? {});
            setFeedback({ type: "error", message: "Le document n’a pas pu être enregistré. Vérifiez les champs indiqués." });
        } finally {
            setIsSaving(false);
        }
    }

    async function deleteDocument() {
        setIsDeleting(true);
        setFeedback(null);
        try {
            const { data } = await axios.delete("/api/admin/suppliers/documents", {
                data: { supplier_encrypted_id: supplierEncryptedId, document_encrypted_id: deleteTarget.encrypted_id },
            });
            setFeedback({ type: "success", message: data.message });
            setDeleteTarget(null);
            onChanged();
        } catch {
            setFeedback({ type: "error", message: "Le document n’a pas pu être supprimé." });
        } finally {
            setIsDeleting(false);
        }
    }

    return (
        <div className="space-y-5">
            {feedback && <p className={`rounded-xl px-4 py-3 text-sm ${feedback.type === "success" ? "bg-emerald-50 text-emerald-800" : "bg-rose-50 text-rose-800"}`} role={feedback.type === "error" ? "alert" : "status"}>{feedback.message}</p>}
            <div className="flex flex-wrap items-center justify-between gap-3"><div><h2 className="font-semibold text-slate-950">Documents fournisseurs</h2><p className="mt-1 text-sm text-slate-500">Stockez les contrats, justificatifs et autres fichiers liés au fournisseur.</p></div>{abilities.update_documents && <button type="button" onClick={openCreateModal} className="h-10 rounded-xl bg-emerald-800 px-4 text-sm font-semibold text-white hover:bg-emerald-900">Ajouter un document</button>}</div>
            {documents.length === 0 ? <EmptyDetails message="Aucun document n’est enregistré pour ce fournisseur." /> : <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">{documents.map((document) => {
                const downloadQuery = new URLSearchParams({ supplier_encrypted_id: supplierEncryptedId, document_encrypted_id: document.encrypted_id });
                return <article key={document.encrypted_id} className="flex flex-col justify-between gap-5 rounded-xl border border-slate-200 p-5"><div><div className="flex items-start justify-between gap-3"><div><h3 className="font-semibold text-slate-950">{document.name}</h3><p className="mt-1 text-xs text-slate-500">{document.type}{document.reference ? ` · ${document.reference}` : ""}</p></div><span className="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800">{document.mime_type?.split("/").pop()?.toUpperCase() || "Fichier"}</span></div><p className="mt-3 truncate text-sm text-slate-500" title={document.original_name}>{document.original_name || "Fichier joint"}{document.size ? ` · ${formatFileSize(document.size)}` : ""}</p><dl className="mt-4 grid grid-cols-2 gap-3"><DetailField label="Émis le" value={document.issued_at} /><DetailField label="Expire le" value={document.expires_at} /></dl>{document.notes && <p className="mt-3 line-clamp-2 text-sm text-slate-600">{document.notes}</p>}</div><div className="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4"><a href={`/api/admin/suppliers/documents/download?${downloadQuery.toString()}`} className="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Télécharger</a>{abilities.update_documents && <button type="button" onClick={() => openEditModal(document)} className="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Modifier</button>}{abilities.delete_documents && <button type="button" onClick={() => setDeleteTarget(document)} className="rounded-lg border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Supprimer</button>}</div></article>;
            })}</div>}

            {isFormOpen && <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4"><form onSubmit={saveDocument} role="dialog" aria-modal="true" aria-labelledby="supplier-document-form-title" className="my-auto max-h-[90vh] w-full max-w-2xl space-y-5 overflow-y-auto rounded-2xl bg-white p-5 shadow-2xl sm:p-7">
                <div className="flex items-center justify-between gap-4 border-b border-slate-100 pb-4"><div><h2 id="supplier-document-form-title" className="text-lg font-semibold text-slate-950">{editingDocument ? "Modifier le document" : "Ajouter un document"}</h2><p className="mt-1 text-sm text-slate-500">Formats acceptés : PDF, images et documents Office (20 Mo maximum).</p></div><button type="button" disabled={isSaving} onClick={() => setIsFormOpen(false)} className="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100">Fermer</button></div>
                <div className="grid gap-4 sm:grid-cols-2"><DocumentInput name="name" label="Nom du document *" value={documentForm.name} onChange={updateDocumentField} error={validationErrors.name?.[0]} required /><DocumentInput name="type" label="Type *" value={documentForm.type} onChange={updateDocumentField} error={validationErrors.type?.[0]} required /><DocumentInput name="reference" label="Référence" value={documentForm.reference} onChange={updateDocumentField} error={validationErrors.reference?.[0]} /><DocumentInput name="issued_at" label="Date d’émission" type="date" value={documentForm.issued_at} onChange={updateDocumentField} error={validationErrors.issued_at?.[0]} /><DocumentInput name="expires_at" label="Date d’expiration" type="date" value={documentForm.expires_at} onChange={updateDocumentField} error={validationErrors.expires_at?.[0]} /><label className="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">{editingDocument ? "Remplacer le fichier (facultatif)" : "Fichier *"}<input name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" required={!editingDocument} onChange={updateDocumentField} className="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />{validationErrors.file?.[0] && <span className="block text-xs text-rose-700">{validationErrors.file[0]}</span>}</label><label className="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">Notes<textarea name="notes" rows={3} value={documentForm.notes ?? ""} onChange={updateDocumentField} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />{validationErrors.notes?.[0] && <span className="block text-xs text-rose-700">{validationErrors.notes[0]}</span>}</label></div>
                {feedback?.type === "error" && <p className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700" role="alert">{feedback.message}</p>}
                <div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" disabled={isSaving} onClick={() => setIsFormOpen(false)} className="h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700">Annuler</button><button type="submit" disabled={isSaving} className="h-10 rounded-xl bg-emerald-800 px-4 text-sm font-semibold text-white disabled:opacity-60">{isSaving ? "Enregistrement…" : "Enregistrer"}</button></div>
            </form></div>}

            {deleteTarget && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4"><section role="alertdialog" aria-modal="true" aria-labelledby="delete-supplier-document-title" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 id="delete-supplier-document-title" className="text-lg font-semibold text-slate-950">Supprimer ce document ?</h2><p className="mt-2 text-sm text-slate-600">Le document « {deleteTarget.name} » et son fichier seront supprimés.</p><div className="mt-6 flex justify-end gap-3"><button type="button" disabled={isDeleting} onClick={() => setDeleteTarget(null)} className="h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700">Annuler</button><button type="button" disabled={isDeleting} onClick={deleteDocument} className="h-10 rounded-xl bg-rose-700 px-4 text-sm font-semibold text-white disabled:opacity-60">{isDeleting ? "Suppression…" : "Supprimer"}</button></div></section></div>}
        </div>
    );
}

function DocumentInput({ name, label, value, onChange, error, type = "text", required = false }) {
    return <label className="space-y-1.5 text-sm font-medium text-slate-700">{label}<input name={name} type={type} value={value ?? ""} onChange={onChange} required={required} className="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />{error && <span className="block text-xs text-rose-700">{error}</span>}</label>;
}

function formatFileSize(size) {
    if (size < 1024) return `${size} o`;
    if (size < 1024 * 1024) return `${(size / 1024).toFixed(1)} Ko`;
    return `${(size / (1024 * 1024)).toFixed(1)} Mo`;
}

function DetailField({ label, value }) {
    return <div><dt className="text-xs font-semibold uppercase tracking-wide text-slate-400">{label}</dt><dd className="mt-1.5 break-words text-sm font-medium text-slate-800">{value || "—"}</dd></div>;
}

function EmptyDetails({ message }) {
    return <p className="rounded-xl border border-dashed border-slate-300 px-5 py-10 text-center text-sm text-slate-500">{message}</p>;
}
