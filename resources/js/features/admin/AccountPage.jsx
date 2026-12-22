import React, { useEffect, useState } from "react";
import axios from "axios";

const emptyAccount = { name: "", matricule: "", email: "", phone: "", avatar_url: null, status: "", roles: [], created_at: null, last_login_at: null };

export function AccountPage() {
    const [account, setAccount] = useState(emptyAccount);
    const [avatar, setAvatar] = useState(null);
    const [avatarPreview, setAvatarPreview] = useState(null);
    const [passwords, setPasswords] = useState({ current_password: "", new_password: "", new_password_confirmation: "" });
    const [errors, setErrors] = useState({});
    const [feedback, setFeedback] = useState(null);
    const [isLoading, setIsLoading] = useState(true);
    const [isSaving, setIsSaving] = useState(false);

    useEffect(() => {
        let isMounted = true;
        axios.get("/api/account/profile").then(({ data }) => {
            if (isMounted) setAccount({ ...emptyAccount, ...data.user });
        }).catch(() => {
            if (isMounted) setFeedback({ type: "error", message: "Impossible de charger les informations du compte." });
        }).finally(() => {
            if (isMounted) setIsLoading(false);
        });
        return () => { isMounted = false; };
    }, []);

    useEffect(() => {
        if (!avatar) {
            setAvatarPreview(null);
            return undefined;
        }
        const preview = URL.createObjectURL(avatar);
        setAvatarPreview(preview);
        return () => URL.revokeObjectURL(preview);
    }, [avatar]);

    async function handleSubmit(event) {
        event.preventDefault();
        setIsSaving(true);
        setErrors({});
        setFeedback(null);

        try {
            const payload = new FormData();
            Object.entries(account).forEach(([key, value]) => {
                if (["avatar_url", "roles", "status", "created_at", "last_login_at", "encrypted_id"].includes(key)) return;
                payload.append(key, value ?? "");
            });
            Object.entries(passwords).forEach(([key, value]) => {
                if (value) payload.append(key, value);
            });
            if (avatar) payload.append("avatar", avatar);
            payload.append("_method", "PUT");

            const { data } = await axios.post("/api/account/profile", payload);
            setAccount({ ...emptyAccount, ...data.user });
            window.dispatchEvent(new CustomEvent("account-profile-updated", { detail: data.user }));
            setAvatar(null);
            setPasswords({ current_password: "", new_password: "", new_password_confirmation: "" });
            setFeedback({ type: "success", message: data.message });
        } catch (error) {
            setErrors(error.response?.data?.errors ?? {});
            setFeedback({ type: "error", message: "Les informations n’ont pas pu être enregistrées. Vérifiez les champs indiqués." });
        } finally {
            setIsSaving(false);
        }
    }

    if (isLoading) return <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Chargement du compte…</p>;

    const imageUrl = avatarPreview || account.avatar_url;
    const initials = account.name.trim().split(/\s+/).map((part) => part[0]).slice(0, 2).join("").toUpperCase() || "?";

    return (
        <form onSubmit={handleSubmit} className="mx-auto max-w-4xl space-y-6">
            <header>
                <h2 className="text-2xl font-semibold tracking-tight text-slate-950">Mon compte</h2>
                <p className="mt-2 text-sm text-slate-600">Consultez et mettez à jour vos informations personnelles et votre sécurité.</p>
            </header>

            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div className="mb-6 border-b border-slate-100 pb-4">
                    <h3 className="font-semibold text-slate-950">Photo de profil</h3>
                    <p className="mt-1 text-sm text-slate-500">Image JPG, PNG ou WebP, 2 Mo maximum.</p>
                </div>
                <div className="flex flex-wrap items-center gap-5">
                    {imageUrl ? <img src={imageUrl} alt={`Photo de ${account.name}`} className="h-20 w-20 rounded-full border border-slate-200 object-cover" /> : <span aria-hidden="true" className="flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100 text-xl font-semibold text-emerald-900">{initials}</span>}
                    <label className="space-y-2 text-sm font-medium text-slate-700">
                        <span className="block">Changer la photo</span>
                        <input type="file" accept="image/jpeg,image/png,image/webp" onChange={(event) => setAvatar(event.target.files?.[0] ?? null)} className="block max-w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        {errors.avatar?.[0] && <span className="block text-xs text-rose-700">{errors.avatar[0]}</span>}
                    </label>
                </div>
            </section>

            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div className="mb-6 border-b border-slate-100 pb-4">
                    <h3 className="font-semibold text-slate-950">Informations personnelles</h3>
                    <p className="mt-1 text-sm text-slate-500">Rôle : {account.roles.join(", ") || "Aucun"} · Statut : {account.status || "—"}</p>
                </div>
                <div className="grid gap-5 sm:grid-cols-2">
                    <ProfileField label="Nom complet" name="name" value={account.name} onChange={(value) => setAccount((current) => ({ ...current, name: value }))} error={errors.name?.[0]} />
                    <ProfileField label="Matricule" name="matricule" value={account.matricule} onChange={(value) => setAccount((current) => ({ ...current, matricule: value }))} error={errors.matricule?.[0]} />
                    <ProfileField label="Adresse e-mail" name="email" type="email" value={account.email} onChange={(value) => setAccount((current) => ({ ...current, email: value }))} error={errors.email?.[0]} />
                    <ProfileField label="Téléphone" name="phone" type="tel" value={account.phone ?? ""} onChange={(value) => setAccount((current) => ({ ...current, phone: value }))} error={errors.phone?.[0]} />
                    <p className="text-xs text-slate-500">Compte créé le {account.created_at ? new Date(account.created_at).toLocaleDateString("fr-FR") : "—"}</p>
                    <p className="text-xs text-slate-500">Dernière connexion : {account.last_login_at ? new Date(account.last_login_at).toLocaleString("fr-FR") : "—"}</p>
                </div>
            </section>

            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div className="mb-6 border-b border-slate-100 pb-4">
                    <h3 className="font-semibold text-slate-950">Changer le mot de passe</h3>
                    <p className="mt-1 text-sm text-slate-500">Laissez ces champs vides pour conserver votre mot de passe actuel.</p>
                </div>
                <div className="grid gap-5 sm:grid-cols-2">
                    <ProfileField label="Mot de passe actuel" name="current_password" type="password" value={passwords.current_password} onChange={(value) => setPasswords((current) => ({ ...current, current_password: value }))} error={errors.current_password?.[0]} autoComplete="current-password" />
                    <span className="hidden sm:block" />
                    <ProfileField label="Nouveau mot de passe" name="new_password" type="password" value={passwords.new_password} onChange={(value) => setPasswords((current) => ({ ...current, new_password: value }))} error={errors.new_password?.[0]} autoComplete="new-password" />
                    <ProfileField label="Confirmer le nouveau mot de passe" name="new_password_confirmation" type="password" value={passwords.new_password_confirmation} onChange={(value) => setPasswords((current) => ({ ...current, new_password_confirmation: value }))} autoComplete="new-password" />
                </div>
            </section>

            {feedback && <p className={`rounded-xl px-4 py-3 text-sm ${feedback.type === "success" ? "bg-emerald-50 text-emerald-800" : "bg-rose-50 text-rose-800"}`} role={feedback.type === "error" ? "alert" : "status"}>{feedback.message}</p>}
            <div className="flex justify-end">
                <button type="submit" disabled={isSaving} className="inline-flex h-11 items-center justify-center rounded-xl bg-emerald-800 px-5 text-sm font-semibold text-white transition hover:bg-emerald-900 disabled:cursor-wait disabled:opacity-50">{isSaving ? "Enregistrement…" : "Enregistrer les modifications"}</button>
            </div>
        </form>
    );
}

function ProfileField({ label, name, value, onChange, error, type = "text", autoComplete }) {
    return (
        <label className="space-y-2">
            <span className="block text-sm font-medium text-slate-700">{label}</span>
            <input name={name} type={type} value={value} onChange={(event) => onChange(event.target.value)} autoComplete={autoComplete} className="h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm outline-none transition focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10" />
            {error && <span className="block text-xs text-rose-700">{error}</span>}
        </label>
    );
}
