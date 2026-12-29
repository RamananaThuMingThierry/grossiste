import React, { useEffect, useMemo, useState } from "react";
import axios from "axios";

const money = (value, currency = "MGA") => new Intl.NumberFormat("fr-FR", { style: "currency", currency, maximumFractionDigits: 2 }).format(Number(value || 0));
const paymentIcon = (method) => ({ CASH: "▣", MOBILE_MONEY: "▰", BANK_TRANSFER: "⇄", CHEQUE: "▤", CARD: "▱", OTHER: "•••" })[method.type] ?? "¤";

export function CashierCheckoutPage() {
    const [products, setProducts] = useState([]);
    const [categoryOptions, setCategoryOptions] = useState([]);
    const [customers, setCustomers] = useState([]);
    const [customerTypes, setCustomerTypes] = useState([]);
    const [customerId, setCustomerId] = useState("");
    const [customerSearch, setCustomerSearch] = useState("");
    const [customerFormOpen, setCustomerFormOpen] = useState(false);
    const [newCustomerName, setNewCustomerName] = useState("");
    const [newCustomerPhone, setNewCustomerPhone] = useState("");
    const [newCustomerTypeId, setNewCustomerTypeId] = useState("");
    const [customerSaving, setCustomerSaving] = useState(false);
    const [methods, setMethods] = useState([]);
    const [cart, setCart] = useState([]);
    const [category, setCategory] = useState("all");
    const [subcategory, setSubcategory] = useState("all");
    const [search, setSearch] = useState("");
    const [discount, setDiscount] = useState("0");
    const [vatRate, setVatRate] = useState("0");
    const [received, setReceived] = useState("");
    const [methodId, setMethodId] = useState("");
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const [notice, setNotice] = useState("");
    const [freeCheckoutOpen, setFreeCheckoutOpen] = useState(false);
    const [freeReason, setFreeReason] = useState("");
    const [freeAmount, setFreeAmount] = useState("");

    useEffect(() => {
        let active = true;
        Promise.allSettled([
            axios.get("/api/admin/categories/products/stocks", { params: { per_page: 100, status: "active" } }),
            axios.get("/api/admin/categories", { params: { per_page: 100, status: "active" } }),
            axios.get("/api/admin/customer-payments/options"),
            axios.get("/api/admin/customers", { params: { status: "active", per_page: 100 } }),
        ]).then(([productResult, categoryResult, methodResult, customerResult]) => {
            if (!active) return;
            if (productResult.status === "fulfilled") setProducts(productResult.value.data.data ?? []);
            else setError(productResult.reason.response?.data?.message || "Impossible de charger les produits.");
            if (categoryResult.status === "fulfilled") setCategoryOptions((categoryResult.value.data.data ?? []).flatMap((item) => [item, ...(item.children ?? [])]));
            else setError((current) => current || categoryResult.reason.response?.data?.message || "Impossible de charger les catégories.");
            if (customerResult.status === "fulfilled") {
                const customerData = customerResult.value.data;
                setCustomers(customerData.data ?? []);
                const types = customerData.options?.types ?? [];
                setCustomerTypes(types);
                setNewCustomerTypeId(types[0]?.encrypted_id ?? "");
            } else setError((current) => current || customerResult.reason.response?.data?.message || "Impossible de charger les clients.");
            if (methodResult.status === "fulfilled") {
                const availableMethods = methodResult.value.data.payment_methods ?? [];
                setMethods(availableMethods);
                const cash = availableMethods.find((item) => item.type === "CASH" || `${item.code} ${item.name}`.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLocaleLowerCase("fr").includes("espece"));
                setMethodId((cash ?? availableMethods[0])?.encrypted_id ?? "");
            } else setError((current) => current || methodResult.reason.response?.data?.message || "Impossible de charger les moyens de paiement.");
        }).finally(() => { if (active) setLoading(false); });
        return () => { active = false; };
    }, []);

    const categories = useMemo(() => categoryOptions.filter((item) => !item.parent_code), [categoryOptions]);
    const categoryParents = useMemo(() => new Map(categoryOptions.map((item) => [item.code, item.parent_code])), [categoryOptions]);
    const selectedCustomer = customers.find((item) => item.encrypted_id === customerId);
    const matchingCustomers = customerSearch.trim()
        ? customers.filter((item) => `${item.name} ${item.code} ${item.phone ?? ""}`.toLocaleLowerCase("fr").includes(customerSearch.toLocaleLowerCase("fr"))).slice(0, 4)
        : [];
    const shownProducts = products.filter((item) => {
        const categoryMatches = category === "all"
            || (subcategory !== "all"
                ? item.category?.code === subcategory
                : item.category?.code === category || categoryParents.get(item.category?.code) === category);
        return categoryMatches && `${item.name} ${item.code}`.toLocaleLowerCase("fr").includes(search.toLocaleLowerCase("fr"));
    });
    const productSubtotal = cart.filter((item) => !item.is_packaging_line).reduce((sum, item) => sum + item.price * item.quantity, 0);
    const consignmentTotal = cart.filter((item) => item.is_packaging_line).reduce((sum, item) => sum + item.price * item.quantity, 0);
    const subtotal = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
    const discountAmount = Math.min(subtotal, Math.max(0, Number(discount) || 0));
    const taxable = subtotal - discountAmount;
    const tax = taxable * (Number(vatRate) / 100);
    const total = taxable + tax;
    const change = Math.max(0, (Number(received) || 0) - total);

    function addProduct(product, unit) {
        const price = Number(unit.price ?? (unit.is_base ? product.reference_price : 0));
        const cartId = `${product.encrypted_id}:${unit.encrypted_id}`;
        const conversionFactor = Number(unit.conversion_factor) || 1;
        const packagings = (product.packagings ?? [])
            .filter((packaging) => packaging.is_deposit_required && Number(packaging.deposit_amount) > 0)
            .map((packaging) => {
                const quantityPerPackaging = Number(packaging.quantity_per_packaging) || 1;
                const quantityPerUnit = Math.max(0, Math.round(conversionFactor / quantityPerPackaging));
                return {
                    ...packaging,
                    quantity_per_unit: quantityPerUnit,
                };
            })
            .filter((packaging) => packaging.quantity_per_unit > 0);
        setCart((current) => {
            const existing = current.find((item) => item.encrypted_id === cartId);
            const next = existing
                ? current.map((item) => item.encrypted_id === cartId ? { ...item, quantity: item.quantity + 1 } : item)
                : [...current, { encrypted_id: cartId, name: product.name, unit_name: unit.name, image: unit.image?.url || product.image?.url, image_alt: unit.image?.alt_text || product.image?.alt_text || product.name, price, quantity: 1 }];

            return packagings.reduce((items, packaging) => {
                const packagingId = `packaging:${cartId}:${packaging.encrypted_id}`;
                const existingPackaging = items.find((item) => item.encrypted_id === packagingId);
                if (existingPackaging) {
                    return items.map((item) => item.encrypted_id === packagingId
                        ? { ...item, quantity: item.quantity + packaging.quantity_per_unit }
                        : item);
                }

                return [...items, {
                    encrypted_id: packagingId,
                    parent_cart_id: cartId,
                    name: packaging.name,
                    unit_name: "Emballage consigné",
                    image: packaging.image_url,
                    price: Number(packaging.deposit_amount),
                    quantity: packaging.quantity_per_unit,
                    quantity_per_product_unit: packaging.quantity_per_unit,
                    is_packaging_line: true,
                }];
            }, next);
        });
    }

    function updateQuantity(id, quantity) {
        setCart((current) => {
            const selectedItem = current.find((item) => item.encrypted_id === id);
            const nextQuantity = Math.max(selectedItem?.is_packaging_line ? 0 : 1, Math.floor(Number(quantity) || 0));
            return current.map((item) => {
                if (item.encrypted_id === id) return { ...item, quantity: nextQuantity };
                if (item.is_packaging_line && item.parent_cart_id === id) {
                    return { ...item, quantity: nextQuantity * item.quantity_per_product_unit };
                }
                return item;
            });
        });
    }

    function removeCartItem(itemToRemove) {
        setCart((current) => current.filter((item) => item.encrypted_id !== itemToRemove.encrypted_id
            && (itemToRemove.is_packaging_line || item.parent_cart_id !== itemToRemove.encrypted_id)));
    }

    function checkout() {
        setNotice("Le panier est prêt. L’enregistrement d’une vente comptoir nécessite une API de caisse dédiée, absente du projet.");
    }

    function appendFreeAmount(value) {
        setFreeAmount((current) => {
            if (value === ".") {
                return current.includes(".") ? current : `${current || "0"}.`;
            }

            if (current.includes(".") && current.split(".")[1].length + value.length > 2) {
                return current;
            }

            return `${current}${value}`.replace(/^0+(?=\d)/, "");
        });
    }

    function addFreeLine(event) {
        event.preventDefault();
        const amount = Number(freeAmount);
        if (!freeReason.trim() || !Number.isFinite(amount) || amount <= 0) return;
        setCart((current) => [...current, {
            encrypted_id: `free-${Date.now()}`,
            name: freeReason.trim(),
            image: null,
            price: amount,
            quantity: 1,
            is_free_checkout: true,
        }]);
        setFreeReason("");
        setFreeAmount("");
        setFreeCheckoutOpen(false);
    }

    async function createCustomer(event) {
        event.preventDefault();
        if (!newCustomerName.trim() || !newCustomerTypeId) return;
        setCustomerSaving(true);
        setError("");
        try {
            const { data } = await axios.post("/api/admin/customers", {
                customer_type_encrypted_id: newCustomerTypeId,
                code: `CLI-${Date.now().toString().slice(-8)}`,
                name: newCustomerName.trim(),
                phone: newCustomerPhone.trim() || null,
                currency: "MGA",
                is_active: true,
            });
            setCustomers((current) => [data.customer, ...current]);
            setCustomerId(data.customer.encrypted_id);
            setCustomerSearch("");
            setNewCustomerName("");
            setNewCustomerPhone("");
            setCustomerFormOpen(false);
        } catch (requestError) {
            setError(requestError.response?.data?.message || "Impossible d’ajouter ce client.");
        } finally {
            setCustomerSaving(false);
        }
    }

    return <section className="space-y-5">
        {error && <p role="alert" className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</p>}
        {notice && <p role="status" className="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">{notice}</p>}
        <div className="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_520px]">
            <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div className="flex flex-wrap items-center justify-between gap-3"><h2 className="text-sm font-semibold text-slate-800">Catalogue des produits</h2><button type="button" onClick={() => setFreeCheckoutOpen(true)} className="inline-flex h-10 items-center gap-2 rounded-lg border border-emerald-700 px-4 text-sm font-semibold text-emerald-800 hover:bg-emerald-50"><span aria-hidden="true">▦</span>Encaissement libre</button></div>
                <input aria-label="Rechercher un produit" type="search" value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Rechercher un produit…" className="h-11 w-full rounded-xl border border-slate-300 px-3 text-sm outline-none focus:border-emerald-700" />
                <nav aria-label="Catégories de produits" className="category-scroll flex items-start gap-2 overflow-x-auto pb-1">
                    <button type="button" aria-pressed={category === "all"} onClick={() => { setCategory("all"); setSubcategory("all"); }} className={`flex h-14 shrink-0 items-center gap-2 rounded-xl border px-3 text-sm transition ${category === "all" ? "border-emerald-700 bg-emerald-50 font-semibold text-emerald-950 ring-1 ring-emerald-700" : "border-slate-200 bg-white text-slate-700 hover:border-emerald-300"}`}><span className="flex h-8 w-8 items-center justify-center overflow-hidden rounded-lg bg-emerald-100 text-xs font-bold text-emerald-800">T</span><span>Tous</span></button>
                    {categories.map((item) => {
                        const itemChildren = categoryOptions.filter((child) => child.parent_code === item.code);
                        const isSelected = category === item.code;
                        return <div key={item.code} className="w-fit min-w-40 max-w-64 shrink-0 self-start">
                            <button type="button" aria-pressed={isSelected} onClick={() => { setCategory(item.code); setSubcategory("all"); }} className={`flex h-14 w-full items-center gap-2 rounded-xl border px-3 text-left text-sm transition ${isSelected ? "border-emerald-700 bg-emerald-50 font-semibold text-emerald-950 ring-1 ring-emerald-700" : "border-slate-200 bg-white text-slate-700 hover:border-emerald-300"}`}>
                                {item.image_url ? <img src={item.image_url} alt="" className="h-8 w-8 rounded-lg object-cover" /> : <span aria-hidden="true" className="h-8 w-8 shrink-0 rounded-lg bg-slate-100" />}
                                <span className="min-w-0 flex-1 truncate">{item.name}</span>
                                {itemChildren.length > 0 && <span aria-hidden="true" className="text-xs">⌄</span>}
                            </button>
                            {isSelected && itemChildren.length > 0 && <select aria-label={`Sous-catégorie de ${item.name}`} value={subcategory} onChange={(event) => setSubcategory(event.target.value)} className="mt-2 h-10 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-700 shadow-sm"><option value="all">Toutes les sous-catégories</option>{itemChildren.map((child) => <option key={child.code} value={child.code}>{child.name}</option>)}</select>}
                        </div>;
                    })}
                </nav>
                {loading ? <p className="py-12 text-center text-sm text-slate-500">Chargement du catalogue…</p> : <div className="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6 2xl:grid-cols-8">{shownProducts.flatMap((product) => {
                    const units = product.units?.length ? product.units : [{ encrypted_id: "base", name: "Unité", conversion_factor: 1, price: product.reference_price, is_base: true }];
                    return units.map((unit) => {
                        const conversionFactor = Number(unit.conversion_factor) || 1;
                        const stock = product.stock_quantity === null || product.stock_quantity === undefined ? null : Number(product.stock_quantity) / conversionFactor;
                        const price = Number(unit.price ?? (unit.is_base ? product.reference_price : 0));
                        const cartId = `${product.encrypted_id}:${unit.encrypted_id}`;
                        const quantity = cart.find((item) => item.encrypted_id === cartId)?.quantity ?? 0;
                        return <button key={cartId} type="button" onClick={() => addProduct(product, unit)} disabled={price <= 0 || (stock !== null && stock <= 0)} aria-label={`Ajouter ${product.name}, unité ${unit.name}, au panier${quantity > 0 ? `, quantité actuelle ${quantity}` : ""}`} className="relative overflow-hidden rounded-lg border border-slate-200 bg-white text-left transition hover:border-emerald-500 hover:shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                            {quantity > 0 && <span className="absolute right-2 top-2 z-10 flex h-7 min-w-7 items-center justify-center rounded-full bg-emerald-800 px-2 text-xs font-bold text-white shadow" aria-label={`${quantity} au panier`}>{quantity}</span>}
                            {(unit.image?.url || product.image?.url) ? <img src={unit.image?.url || product.image.url} alt={unit.image?.alt_text || product.image?.alt_text || product.name} className="h-24 w-full bg-slate-50 object-cover" /> : <div className="flex h-24 items-center justify-center bg-slate-50 text-2xl text-slate-300" aria-hidden="true">▧</div>}
                            <span className="block space-y-1.5 p-2"><span className="line-clamp-2 block min-h-8 text-xs font-semibold leading-4 text-slate-900" title={product.name}>{product.name}</span><span className="block truncate text-[11px] font-medium text-emerald-800">{unit.name}{unit.symbol ? ` · ${unit.symbol}` : ""}</span><span className="block text-[11px] text-slate-500">Stock : {stock === null ? "—" : new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 2 }).format(stock)}</span><span className="block truncate text-xs font-semibold text-emerald-900">{money(price)}</span></span>
                        </button>;
                    });
                })}{shownProducts.length === 0 && <p className="col-span-full py-12 text-center text-sm text-slate-500">{error ? "Catalogue indisponible." : "Aucun produit trouvé."}</p>}</div>}
            </section>
            <aside className="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 xl:sticky xl:top-24">
                <section className="space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                    <div className="flex items-center justify-between gap-3"><div><p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Client</p><p className="text-sm font-semibold text-slate-950">{selectedCustomer?.name ?? "Divers"}</p></div><button type="button" onClick={() => setCustomerFormOpen((open) => !open)} className="shrink-0 rounded-lg border border-emerald-700 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-50">{customerFormOpen ? "Fermer" : "+ Nouveau client"}</button></div>
                    <div className="flex items-end gap-2"><label className="block min-w-0 flex-1 space-y-1.5 text-xs font-medium text-slate-600">Rechercher un client<input aria-label="Rechercher un client" type="search" value={customerSearch} onChange={(event) => setCustomerSearch(event.target.value)} placeholder="Nom, code ou téléphone…" className="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm font-normal outline-none focus:border-emerald-700" /></label>{matchingCustomers.length > 0 && <button type="button" onClick={() => { setCustomerSearch(""); setCustomerId(""); }} className="h-10 shrink-0 rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 hover:bg-white">Réinitialiser la liste</button>}</div>
                    {matchingCustomers.length > 0 ? <div className="grid gap-2 sm:grid-cols-2">{matchingCustomers.map((item) => <button key={item.encrypted_id} type="button" aria-pressed={customerId === item.encrypted_id} onClick={() => setCustomerId((current) => current === item.encrypted_id ? "" : item.encrypted_id)} className={`flex min-w-0 items-center gap-3 rounded-xl border p-2.5 text-left transition ${customerId === item.encrypted_id ? "border-emerald-700 bg-emerald-50 ring-1 ring-emerald-700" : "border-slate-200 hover:border-emerald-300"}`}>
                        {item.image_url ? <img src={item.image_url} alt="" className="h-10 w-10 shrink-0 rounded-full object-cover" /> : <span aria-hidden="true" className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-sm font-semibold text-emerald-900">{item.name.trim().charAt(0).toUpperCase()}</span>}
                        <span className="min-w-0"><span className="block truncate text-sm font-semibold text-slate-900">{item.name}</span><span className="mt-0.5 block truncate text-xs text-slate-500">{item.phone || "Téléphone non renseigné"}</span></span>
                    </button>)}</div> : customerSearch.trim() && <p className="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">Aucun client trouvé.</p>}
                </section>
                <div className="flex items-center justify-between"><h2 className="text-lg font-semibold text-slate-950">Panier de vente</h2><div className="flex items-center gap-2"><span className="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-900">{cart.filter((item) => !item.is_packaging_line).reduce((sum, item) => sum + item.quantity, 0)} article(s)</span><button type="button" disabled={!cart.length} onClick={() => setCart([])} className="h-8 rounded-lg border border-rose-200 px-3 text-xs font-semibold text-rose-700 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40">Vider</button></div></div>
                <div className="overflow-x-auto rounded-xl border border-slate-200"><div className="min-w-[470px]"><div className="grid grid-cols-[minmax(130px,1fr)_64px_90px_100px_28px] gap-2 bg-slate-50 px-3 py-2 text-[10px] font-semibold uppercase tracking-wide text-slate-500"><span>Article</span><span className="text-center">Qté</span><span className="text-right">PU (Ar)</span><span className="text-right">Montant (Ar)</span><span /></div>
                    {cart.length === 0 ? <p className="px-3 py-9 text-center text-sm text-slate-500">Ajoutez des produits pour commencer.</p> : <div className="max-h-64 divide-y divide-slate-100 overflow-y-auto">{cart.map((item) => <div key={item.encrypted_id} className={`grid grid-cols-[minmax(130px,1fr)_64px_90px_100px_28px] items-center gap-2 px-3 py-2.5 ${item.is_packaging_line ? "bg-amber-50/50" : ""}`}><div className="flex min-w-0 items-center gap-2">{item.image ? <img src={item.image} alt={item.image_alt ?? ""} className="h-8 w-8 shrink-0 rounded-md object-cover" /> : <div className="h-8 w-8 shrink-0 rounded-md bg-slate-100" />}<span className="min-w-0 text-xs font-medium text-slate-800" title={`${item.name}${item.unit_name ? ` · ${item.unit_name}` : ""}`}><span className="block truncate">{item.name}</span>{item.unit_name && <span className={`block text-[10px] ${item.is_packaging_line ? "font-semibold text-amber-800" : "text-slate-500"}`}>{item.unit_name}</span>}</span></div><input aria-label={`Quantité ${item.name} ${item.unit_name ?? ""}`} type="number" min={item.is_packaging_line ? "0" : "1"} step="1" value={item.quantity} onChange={(event) => updateQuantity(item.encrypted_id, event.target.value)} className="h-8 w-full rounded-md border border-slate-300 px-1 text-center text-xs" /><span className="text-right text-xs tabular-nums">{new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 2 }).format(item.price)}</span><span className="text-right text-xs font-semibold tabular-nums">{new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 2 }).format(item.price * item.quantity)}</span><button type="button" aria-label={`Retirer ${item.name}`} onClick={() => removeCartItem(item)} className="rounded px-1 text-lg leading-6 text-rose-700">×</button></div>)}</div>}</div></div>
                <div className="space-y-3 border-t border-slate-200 pt-4"><div className="flex justify-between text-sm"><span className="text-slate-600">Sous-total</span><span>{money(subtotal)}</span></div><label className="flex items-center justify-between gap-3 text-sm"><span className="text-slate-600">Remise</span><input aria-label="Remise" type="number" min="0" max={subtotal} value={discount} onChange={(event) => setDiscount(event.target.value)} className="h-9 w-28 rounded-lg border border-slate-300 px-2 text-right" /></label><label className="flex items-center justify-between gap-3 text-sm"><span className="text-slate-600">TVA</span><select value={vatRate} onChange={(event) => setVatRate(event.target.value)} className="h-9 rounded-lg border border-slate-300 bg-white px-2"><option value="0">0 %</option><option value="20">20 %</option></select></label><div className="flex justify-between text-sm"><span className="text-slate-600">Montant TVA</span><span>{money(tax)}</span></div><div className="flex justify-between border-t border-slate-200 pt-3 font-bold text-slate-950"><span>Total à payer</span><span>{money(total)}</span></div></div>
                <section className="rounded-xl border border-slate-200 p-3"><h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">Détail par nature</h3><div className="mt-3 space-y-2 text-xs"><div className="flex justify-between gap-2"><span>Produit</span><span className="font-semibold tabular-nums">{money(productSubtotal)}</span></div><div className="flex justify-between gap-2"><span>Consignations (emballages)</span><span className="font-semibold tabular-nums">{money(consignmentTotal)}</span></div></div></section>
                <section className="space-y-2"><h3 className="text-sm font-medium text-slate-700">Moyen de paiement</h3>{methods.length ? <div className="grid grid-cols-2 gap-2">{methods.map((item) => <button key={item.encrypted_id} type="button" aria-pressed={methodId === item.encrypted_id} onClick={() => setMethodId(item.encrypted_id)} className={`flex min-h-16 items-center gap-3 rounded-xl border px-3 py-2 text-left transition ${methodId === item.encrypted_id ? "border-emerald-700 bg-emerald-50 text-emerald-950 ring-1 ring-emerald-700" : "border-slate-200 text-slate-700 hover:border-emerald-300"}`}><span aria-hidden="true" className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-lg font-semibold shadow-sm">{paymentIcon(item)}</span><span className="text-xs font-semibold leading-4">{item.name}</span></button>)}</div> : <p className="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">Aucun moyen de paiement disponible.</p>}</section>
                <label className="block space-y-1.5 text-sm font-medium text-slate-700">Montant reçu<input type="number" min="0" step="0.01" value={received} onChange={(event) => setReceived(event.target.value)} className="h-10 w-full rounded-lg border border-slate-300 px-3" /></label>
                <div className="grid grid-cols-2 gap-3"><div className="rounded-xl bg-slate-50 p-3"><p className="text-xs text-slate-500">Montant total</p><p className="mt-1 font-semibold">{money(total)}</p></div><div className="rounded-xl bg-emerald-50 p-3"><p className="text-xs text-emerald-800">Montant rendu</p><p className="mt-1 font-semibold text-emerald-950">{money(change)}</p></div></div>
                <button type="button" disabled={!cart.length || !methodId || Number(received) < total} onClick={checkout} className="h-12 w-full rounded-xl bg-emerald-800 text-sm font-bold text-white hover:bg-emerald-900 disabled:cursor-not-allowed disabled:opacity-40">Encaisser</button>
            </aside>
        </div>
        {freeCheckoutOpen && <div className="fixed inset-0 z-[75] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setFreeCheckoutOpen(false); }}><form role="dialog" aria-modal="true" aria-labelledby="cashier-free-checkout-title" onSubmit={addFreeLine} className="my-auto w-full max-w-md space-y-4 rounded-2xl bg-white p-5 shadow-2xl sm:p-6"><div><p className="text-sm font-semibold text-emerald-800">Saisie manuelle</p><h2 id="cashier-free-checkout-title" className="mt-1 text-xl font-semibold text-slate-950">Encaissement libre</h2></div><div className="space-y-2"><label htmlFor="cashier-free-amount" className="block text-sm font-medium text-slate-700">Montant (Ar)</label><input id="cashier-free-amount" required type="text" inputMode="decimal" value={freeAmount.replace(".", ",")} onChange={(event) => { const entered = event.target.value.replace(",", ".").replace(/[^0-9.]/g, ""); const [whole, ...fraction] = entered.split("."); setFreeAmount(fraction.length ? `${whole || "0"}.${fraction.join("").slice(0, 2)}` : whole); }} className="h-12 w-full rounded-lg border border-slate-300 px-3 text-right text-xl font-semibold tabular-nums outline-none focus:border-emerald-700" /><div className="grid grid-cols-3 gap-2">{[1000, 5000, 10000].map((amount) => <button key={amount} type="button" onClick={() => setFreeAmount((current) => String((Number(current) || 0) + amount))} className="h-9 rounded-lg bg-emerald-50 text-xs font-semibold text-emerald-900 hover:bg-emerald-100">+{new Intl.NumberFormat("fr-FR").format(amount)}</button>)}</div></div><div className="grid grid-cols-3 gap-2">{["1", "2", "3", "4", "5", "6", "7", "8", "9", "00", "0", "000", ".", "C", "⌫"].map((key) => <button key={key} type="button" disabled={key === "." && freeAmount.includes(".")} onClick={() => { if (key === "C") setFreeAmount(""); else if (key === "⌫") setFreeAmount((current) => current.slice(0, -1)); else appendFreeAmount(key); }} className={`h-11 rounded-lg border border-slate-200 text-sm font-semibold text-slate-800 hover:bg-slate-50 ${key === "C" || key === "⌫" ? "bg-slate-100" : "bg-white"} disabled:cursor-not-allowed disabled:opacity-40`}>{key}</button>)}</div><label className="block space-y-1.5 text-sm font-medium text-slate-700">Motif <span className="text-rose-700">(obligatoire)</span><input required maxLength="255" value={freeReason} onChange={(event) => setFreeReason(event.target.value)} placeholder="Ex. service, frais…" className="h-11 w-full rounded-lg border border-slate-300 px-3 font-normal outline-none focus:border-emerald-700" /></label><p className="-mt-2 text-xs text-slate-500">Veuillez renseigner le motif avant d’ajouter au panier.</p><div className="flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" onClick={() => setFreeCheckoutOpen(false)} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700">Annuler</button><button type="submit" disabled={!freeReason.trim() || Number(freeAmount) <= 0} className="h-10 rounded-lg bg-emerald-800 px-4 text-sm font-semibold text-white disabled:opacity-50">Ajouter au panier</button></div></form></div>}
        {customerFormOpen && <div className="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/50 p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget && !customerSaving) setCustomerFormOpen(false); }}><form role="dialog" aria-modal="true" aria-labelledby="cashier-new-customer-title" onSubmit={createCustomer} className="w-full max-w-md space-y-4 rounded-2xl bg-white p-5 shadow-2xl sm:p-6"><div><p className="text-sm font-semibold text-emerald-800">Client</p><h2 id="cashier-new-customer-title" className="mt-1 text-xl font-semibold text-slate-950">Nouveau client</h2></div><label className="block space-y-1.5 text-sm font-medium text-slate-700">Nom<input autoFocus required maxLength="255" value={newCustomerName} onChange={(event) => setNewCustomerName(event.target.value)} className="h-11 w-full rounded-lg border border-slate-300 px-3 font-normal outline-none focus:border-emerald-700" /></label><label className="block space-y-1.5 text-sm font-medium text-slate-700">Téléphone<input type="tel" maxLength="30" value={newCustomerPhone} onChange={(event) => setNewCustomerPhone(event.target.value)} className="h-11 w-full rounded-lg border border-slate-300 px-3 font-normal outline-none focus:border-emerald-700" /></label>{!customerTypes.length && <p role="alert" className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">Aucun type de client actif n’est disponible.</p>}<div className="flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" disabled={customerSaving} onClick={() => setCustomerFormOpen(false)} className="h-10 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 disabled:opacity-50">Annuler</button><button type="submit" disabled={customerSaving || !customerTypes.length} className="h-10 rounded-lg bg-emerald-800 px-4 text-sm font-semibold text-white disabled:opacity-50">{customerSaving ? "Enregistrement…" : "Enregistrer"}</button></div></form></div>}
    </section>;
}
