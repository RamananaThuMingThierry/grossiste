import React, { useCallback, useEffect, useState } from "react";
import axios from "axios";

const blankBrand = {
    code: "",
    name: "",
    slug: "",
    description: "",
    is_active: true,
    logo: null,
};

function requestErrorMessage(error) {
    const validationErrors = error.response?.data?.errors;

    return validationErrors
        ? Object.values(validationErrors).flat().join(" ")
        : error.response?.data?.message || "Une erreur est survenue. Réessayez.";
}

export function BrandsPage() {
    const [brands, setBrands] = useState([]);
    const [abilities, setAbilities] = useState({});
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [search, setSearch] = useState("");
    const [status, setStatus] = useState("");
    const [trashed, setTrashed] = useState(false);
    const [page, setPage] = useState(1);
    const [perPage, setPerPage] = useState(10);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const [modalOpen, setModalOpen] = useState(false);
    const [editingBrand, setEditingBrand] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [form, setForm] = useState(blankBrand);
    const [logoPreview, setLogoPreview] = useState("");

    const loadBrands = useCallback(async () => {
        setLoading(true);
        setError("");

        try {
            const { data } = await axios.get("/api/admin/brands", {
                params: {
                    search,
                    status: status || undefined,
                    trashed: trashed ? 1 : 0,
                    per_page: perPage,
                    page,
                },
            });
            setBrands(data.data ?? []);
            setAbilities(data.abilities ?? {});
            setMeta(data.meta ?? { current_page: 1, last_page: 1, total: 0 });
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setLoading(false);
        }
    }, [page, perPage, search, status, trashed]);

    useEffect(() => {
        loadBrands();
    }, [loadBrands]);

    useEffect(() => {
        if (!form.logo) {
            setLogoPreview("");

            return undefined;
        }

        const previewUrl = URL.createObjectURL(form.logo);
        setLogoPreview(previewUrl);

        return () => URL.revokeObjectURL(previewUrl);
    }, [form.logo]);

    function openCreateModal() {
        setEditingBrand(null);
        setForm(blankBrand);
        setError("");
        setModalOpen(true);
    }

    function openEditModal(brand) {
        setEditingBrand(brand);
        setForm({
            code: brand.code,
            name: brand.name,
            slug: brand.slug,
            description: brand.description ?? "",
            is_active: brand.is_active,
            logo: null,
        });
        setError("");
        setModalOpen(true);
    }

    async function submitBrand(event) {
        event.preventDefault();
        setSaving(true);
        setError("");

        try {
            const payload = new FormData();
            Object.entries(form).forEach(([key, value]) => {
                if (key !== "logo" && value !== null) {
                    payload.append(key, key === "is_active" ? (value ? "1" : "0") : String(value));
                }
            });
            if (form.logo) payload.append("logo", form.logo);

            if (editingBrand) {
                payload.append("encrypted_id", editingBrand.encrypted_id);
                payload.append("_method", "PUT");
            }

            await axios.post("/api/admin/brands", payload);
            setModalOpen(false);
            await loadBrands();
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        } finally {
            setSaving(false);
        }
    }

    async function deleteBrand() {
        if (!deleteTarget) return;

        try {
            await axios.delete("/api/admin/brands", { data: { encrypted_id: deleteTarget.encrypted_id } });
            setDeleteTarget(null);
            await loadBrands();
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        }
    }

    async function restoreBrand(brand) {
        try {
            await axios.post("/api/admin/brands/restore", { encrypted_id: brand.encrypted_id });
            await loadBrands();
        } catch (requestError) {
            setError(requestErrorMessage(requestError));
        }
    }

    return (
        <section className="space-y-6">
            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-slate-950">Marques</h1>
                    <p className="mt-2 text-sm text-slate-600">Gérez les marques associées aux produits.</p>
                </div>
                {abilities.create && !trashed && <button type="button" onClick={openCreateModal} className="rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900">Ajouter une marque</button>}
            </div>

            <div className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center">
                <input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Rechercher par code, nom ou slug…" aria-label="Rechercher une marque" className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15" />
                <select aria-label="Filtrer par statut" value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="">Tous les statuts</option><option value="active">Actives</option><option value="inactive">Inactives</option></select>
                <select aria-label="État des marques" value={trashed ? "deleted" : "active"} onChange={(event) => { setTrashed(event.target.value === "deleted"); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="active">Actives</option><option value="deleted">Supprimées</option></select>
                <select aria-label="Nombre de lignes" value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }} className="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">{[10, 20, 50, 100].map((count) => <option key={count} value={count}>{count} lignes</option>)}</select>
            </div>

            {error && <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p>}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[760px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Logo</th><th className="px-5 py-3">Marque</th><th className="px-5 py-3">Code</th><th className="px-5 py-3">Statut</th><th className="px-5 py-3 text-right">Actions</th></tr></thead>
                        <tbody className="divide-y divide-slate-100">
                            {loading ? <tr><td colSpan="5" className="px-5 py-12 text-center text-slate-500">Chargement des marques…</td></tr> : brands.length === 0 ? <tr><td colSpan="5" className="px-5 py-12 text-center text-slate-500">Aucune marque trouvée.</td></tr> : brands.map((brand) => (
                                <tr key={brand.encrypted_id}>
                                    <td className="px-5 py-3">{brand.logo_url ? <img src={brand.logo_url} alt={`Logo ${brand.name}`} className="h-12 w-12 rounded-lg border border-slate-200 object-contain" /> : <span className="flex h-12 w-12 items-center justify-center rounded-lg bg-slate-100 text-xs text-slate-400">—</span>}</td>
                                    <td className="px-5 py-4"><p className="font-semibold text-slate-900">{brand.name}</p><p className="mt-1 text-xs text-slate-500">{brand.slug}</p></td>
                                    <td className="px-5 py-4 text-slate-700">{brand.code}</td>
                                    <td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${brand.is_active ? "bg-emerald-50 text-emerald-800" : "bg-slate-100 text-slate-600"}`}>{brand.is_active ? "Active" : "Inactive"}</span></td>
                                    <td className="px-5 py-4"><div className="flex justify-end gap-1.5">{trashed ? abilities.restore && <button type="button" onClick={() => restoreBrand(brand)} className="rounded-md px-2 py-1 font-semibold text-emerald-700 hover:bg-emerald-50">Restaurer</button> : <>{abilities.update && <button type="button" onClick={() => openEditModal(brand)} className="rounded-md px-2 py-1 font-semibold text-blue-700 hover:bg-blue-50">Modifier</button>}{abilities.delete && <button type="button" onClick={() => setDeleteTarget(brand)} className="rounded-md px-2 py-1 font-semibold text-red-700 hover:bg-red-50">Supprimer</button>}</>}</div></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div className="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-600"><span>{meta.total} marque(s) · page {meta.current_page} sur {meta.last_page}</span><div className="flex gap-2"><button type="button" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Précédent</button><button type="button" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} className="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-40">Suivant</button></div></div>
            </div>

            {modalOpen && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"><form onSubmit={submitBrand} className="max-h-[92vh] w-full max-w-2xl space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-xl"><div><h2 className="text-xl font-semibold text-slate-950">{editingBrand ? "Modifier la marque" : "Ajouter une marque"}</h2><p className="mt-1 text-sm text-slate-500">Le slug est généré automatiquement s’il n’est pas renseigné.</p></div>
                <div className="grid gap-4 sm:grid-cols-2"><label className="space-y-1.5 text-sm font-medium text-slate-700">Code<input required maxLength="50" value={form.code} onChange={(event) => setForm((current) => ({ ...current, code: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Nom<input required maxLength="255" value={form.name} onChange={(event) => setForm((current) => ({ ...current, name: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="space-y-1.5 text-sm font-medium text-slate-700">Slug<input maxLength="255" value={form.slug} onChange={(event) => setForm((current) => ({ ...current, slug: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><div className="space-y-2"><label htmlFor="brand-logo" className="block text-sm font-medium text-slate-700">Logo de la marque</label><input id="brand-logo" type="file" accept="image/*" onChange={(event) => setForm((current) => ({ ...current, logo: event.target.files?.[0] ?? null }))} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" /><p className="text-xs text-slate-500">Image, 2 Mo maximum.</p>{(logoPreview || editingBrand?.logo_url) && <img src={logoPreview || editingBrand.logo_url} alt="Aperçu du logo" className="h-20 w-20 rounded-lg border border-slate-200 object-contain" />}</div></div>
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">Description<textarea rows="3" maxLength="10000" value={form.description} onChange={(event) => setForm((current) => ({ ...current, description: event.target.value }))} className="w-full rounded-lg border border-slate-300 px-3 py-2" /></label><label className="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" checked={form.is_active} onChange={(event) => setForm((current) => ({ ...current, is_active: event.target.checked }))} className="rounded border-slate-300 text-emerald-800 focus:ring-emerald-700" />Marque active</label>
                {error && <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}<div className="flex justify-end gap-3 border-t border-slate-100 pt-4"><button type="button" disabled={saving} onClick={() => setModalOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="submit" disabled={saving} className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{saving ? "Enregistrement…" : "Enregistrer"}</button></div></form></div>}

            {deleteTarget && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"><div role="alertdialog" aria-modal="true" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"><h2 className="text-lg font-semibold text-slate-950">Supprimer cette marque ?</h2><p className="mt-2 text-sm text-slate-600">La marque « {deleteTarget.name} » pourra être restaurée ultérieurement.</p>{error && <p role="alert" className="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}<div className="mt-6 flex justify-end gap-3"><button type="button" onClick={() => setDeleteTarget(null)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Annuler</button><button type="button" onClick={deleteBrand} className="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white">Supprimer</button></div></div></div>}
        </section>
    );
}
