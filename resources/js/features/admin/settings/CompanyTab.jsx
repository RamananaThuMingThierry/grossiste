import React, { useEffect, useState } from "react";
import axios from "axios";

const emptyCompany = {
    name: "",
    legal_name: "",
    nif: "",
    stat: "",
    rcs: "",
    address: "",
    city: "",
    phone: "",
    email: "",
    website: "",
    logo: "",
    currency: "MGA",
    timezone: "Indian/Antananarivo",
};

const companyFields = [
    { name: "name", label: "Nom de l’entreprise", required: true },
    { name: "legal_name", label: "Raison sociale" },
    { name: "nif", label: "NIF" },
    { name: "stat", label: "STAT" },
    { name: "rcs", label: "RCS" },
    { name: "phone", label: "Téléphone", type: "tel" },
    { name: "email", label: "Adresse e-mail", type: "email" },
    { name: "website", label: "Site web", type: "url" },
    { name: "city", label: "Ville" },
    { name: "currency", label: "Devise (code ISO)", required: true },
    { name: "timezone", label: "Fuseau horaire", required: true },
];

export function CompanyTab() {
    const [company, setCompany] = useState(emptyCompany);
    const [canUpdate, setCanUpdate] = useState(false);
    const [isLoading, setIsLoading] = useState(true);
    const [isSaving, setIsSaving] = useState(false);
    const [feedback, setFeedback] = useState(null);
    const [validationErrors, setValidationErrors] = useState({});
    const [logoFile, setLogoFile] = useState(null);
    const [logoPreview, setLogoPreview] = useState("");

    useEffect(() => {
        let isMounted = true;

        axios
            .get("/api/admin/settings/company")
            .then(({ data }) => {
                if (!isMounted) {
                    return;
                }

                setCompany({ ...emptyCompany, ...(data.company ?? {}) });
                setCanUpdate(data.can_update);
            })
            .catch(() => {
                if (isMounted) {
                    setFeedback({ type: "error", message: "Impossible de charger les informations de l’entreprise." });
                }
            })
            .finally(() => {
                if (isMounted) {
                    setIsLoading(false);
                }
            });

        return () => {
            isMounted = false;
        };
    }, []);

    useEffect(() => {
        if (!logoFile) {
            setLogoPreview("");
            return undefined;
        }

        const previewUrl = URL.createObjectURL(logoFile);
        setLogoPreview(previewUrl);
        return () => URL.revokeObjectURL(previewUrl);
    }, [logoFile]);

    function updateField(event) {
        const { name, value } = event.target;
        setCompany((currentCompany) => ({ ...currentCompany, [name]: name === "currency" ? value.toUpperCase() : value }));
    }

    async function handleSubmit(event) {
        event.preventDefault();
        setIsSaving(true);
        setFeedback(null);
        setValidationErrors({});

        try {
            const payload = new FormData();
            Object.entries(company).forEach(([key, value]) => {
                if (key !== "logo" && key !== "logo_url") {
                    payload.append(key, value ?? "");
                }
            });
            if (logoFile) {
                payload.append("logo", logoFile);
            }
            payload.append("_method", "PUT");

            const { data } = await axios.post("/api/admin/settings/company", payload);
            setCompany({ ...emptyCompany, ...data.company });
            setLogoFile(null);
            window.dispatchEvent(new CustomEvent("company-settings-updated", { detail: data.company }));
            setFeedback({ type: "success", message: data.message });
        } catch (error) {
            setValidationErrors(error.response?.data?.errors ?? {});
            setFeedback({
                type: "error",
                message: "Les informations n’ont pas pu être enregistrées. Vérifiez les champs indiqués.",
            });
        } finally {
            setIsSaving(false);
        }
    }

    if (isLoading) {
        return <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement des informations…</p>;
    }

    return (
        <form onSubmit={handleSubmit} className="space-y-6">
            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div className="mb-6 border-b border-slate-100 pb-4">
                    <h3 className="font-semibold text-slate-950">Identité de l’entreprise</h3>
                    <p className="mt-1 text-sm text-slate-500">Nom commercial et informations légales.</p>
                </div>
                <div className="grid gap-5 sm:grid-cols-2">
                    {companyFields.slice(0, 5).map((field) => (
                        <CompanyInput key={field.name} field={field} value={company[field.name] ?? ""} onChange={updateField} error={validationErrors[field.name]?.[0]} disabled={!canUpdate} />
                    ))}
                </div>
            </section>

            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div className="mb-6 border-b border-slate-100 pb-4">
                    <h3 className="font-semibold text-slate-950">Coordonnées et paramètres régionaux</h3>
                    <p className="mt-1 text-sm text-slate-500">Coordonnées visibles dans l’application et préférences locales.</p>
                </div>
                <div className="grid gap-5 sm:grid-cols-2">
                    {companyFields.slice(5).map((field) => (
                        <CompanyInput key={field.name} field={field} value={company[field.name] ?? ""} onChange={updateField} error={validationErrors[field.name]?.[0]} disabled={!canUpdate} />
                    ))}
                    <label className="space-y-2 sm:col-span-2">
                        <span className="block text-sm font-medium text-slate-700">Logo de l’entreprise</span>
                        <input type="file" accept="image/*" onChange={(event) => setLogoFile(event.target.files?.[0] ?? null)} disabled={!canUpdate} className="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm disabled:cursor-not-allowed disabled:bg-slate-50" />
                        <span className="block text-xs text-slate-500">Image, 2 Mo maximum.</span>
                        {(logoPreview || company.logo_url) && <img src={logoPreview || company.logo_url} alt="Aperçu du logo de l’entreprise" className="h-20 w-20 rounded-lg border border-slate-200 bg-white object-contain p-2" />}
                        {validationErrors.logo?.[0] && <span className="block text-xs text-rose-700">{validationErrors.logo[0]}</span>}
                    </label>
                    <label className="space-y-2 sm:col-span-2">
                        <span className="block text-sm font-medium text-slate-700">Adresse</span>
                        <textarea
                            name="address"
                            value={company.address ?? ""}
                            onChange={updateField}
                            rows={3}
                            disabled={!canUpdate}
                            className="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10"
                        />
                        {validationErrors.address?.[0] && <span className="block text-xs text-rose-700">{validationErrors.address[0]}</span>}
                    </label>
                </div>
            </section>

            {feedback && (
                <p className={`rounded-xl px-4 py-3 text-sm ${feedback.type === "success" ? "bg-emerald-50 text-emerald-800" : "bg-rose-50 text-rose-800"}`} role={feedback.type === "error" ? "alert" : "status"}>
                    {feedback.message}
                </p>
            )}

            <div className="flex justify-end">
                <button
                    type="submit"
                    disabled={!canUpdate || isSaving}
                    className="inline-flex h-11 items-center justify-center rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white transition hover:bg-emerald-900 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {isSaving ? "Enregistrement…" : "Enregistrer les informations"}
                </button>
            </div>
        </form>
    );
}

function CompanyInput({ field, value, onChange, error, disabled }) {
    return (
        <label className="space-y-2">
            <span className="block text-sm font-medium text-slate-700">
                {field.label}{field.required ? " *" : ""}
            </span>
            <input
                name={field.name}
                type={field.type ?? "text"}
                value={value}
                onChange={onChange}
                required={field.required}
                maxLength={field.name === "currency" ? 3 : undefined}
                disabled={disabled}
                className="h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm outline-none transition focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10 disabled:cursor-not-allowed disabled:bg-slate-50"
            />
            {error && <span className="block text-xs text-rose-700">{error}</span>}
        </label>
    );
}
