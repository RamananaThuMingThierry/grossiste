import React, { useEffect, useState } from "react";
import axios from "axios";
import { NavLink, Outlet, useLocation, useNavigate } from "react-router-dom";
import { stockManagementSections } from "../router/stockManagementSections";

const navigationItems = [
    { to: "/admin/dashboard", label: "Tableau de bord", icon: "dashboard" },
    { to: "/admin/warehouses", label: "Entrepôts", icon: "warehouse" },
    { to: "/admin/categories", label: "Catégories", icon: "category" },
    { to: "/admin/users", label: "Utilisateurs", icon: "users" },
    { to: "/admin/audit-logs", label: "Journal d’activité", icon: "activity" },
    { to: "/admin/settings", label: "Paramétrage", icon: "settings" },
];

const catalogueItems = [
    { to: "/admin/categories", label: "Catégories" },
    { to: "/admin/brands", label: "Marques" },
    { to: "/admin/units", label: "Unités" },
    { to: "/admin/packaging-types", label: "Types d’emballages" },
    { to: "/admin/emballages", label: "Emballages" },
    { to: "/admin/products", label: "Produits" },
];

const stockManagementItems = stockManagementSections.map(({ path, label }) => ({
    to: `/admin/stocks/${path}`,
    label,
}));

const packagingManagementItems = [
    { to: "/admin/packaging/dashboard", label: "Tableau de bord" },
    { to: "/admin/packaging/stock", label: "Stock par dépôt" },
    { to: "/admin/packaging/movements", label: "Mouvements" },
    { to: "/admin/packaging/inventories", label: "Inventaires" },
    { to: "/admin/packaging/deposit-register", label: "Registre des consignes" },
    { to: "/admin/packaging/alerts", label: "Alertes et anomalies" },
    { to: "/admin/packaging/reports", label: "Rapports" },
];

const purchasingManagementItems = [
    { to: "/admin/purchases/dashboard", label: "Tableau de bord" },
    { to: "/admin/purchases/suppliers", label: "Fournisseurs" },
    { to: "/admin/purchases/orders", label: "Approvisionnements" },
    { to: "/admin/purchases/receipts", label: "Réceptions" },
    { to: "/admin/purchases/invoices", label: "Factures fournisseurs" },
    { to: "/admin/purchases/payments", label: "Règlements" },
    { to: "/admin/purchases/returns", label: "Retours fournisseurs" },
    { to: "/admin/purchases/credit-notes", label: "Avoirs fournisseurs" },
    { to: "/admin/purchases/reports", label: "Rapports" },
];

const commercialManagementItems = [
    { to: "/admin/sales/dashboard", label: "Tableau de bord" },
    { to: "/admin/sales/orders", label: "Commandes clients" },
    { to: "/admin/sales/deliveries", label: "Bons de livraison" },
    { to: "/admin/sales/invoices", label: "Factures clients" },
    { to: "/admin/sales/payments", label: "Règlements clients" },
    { to: "/admin/sales/returns", label: "Retours clients" },
    { to: "/admin/sales/credit-notes", label: "Avoirs clients" },
    { to: "/admin/sales/reports", label: "Rapports" },
];

const cashManagementItems = [
    { to: "/admin/cash/dashboard", label: "Tableau de bord" },
    { to: "/admin/cash/registers", label: "Caisses" },
    { to: "/admin/cash/sessions", label: "Sessions de caisse" },
    { to: "/admin/cash/movements", label: "Mouvements de caisse" },
    { to: "/admin/cash/counts", label: "Comptages" },
    { to: "/admin/cash/discrepancies", label: "Écarts de caisse" },
    { to: "/admin/cash/payment-summaries", label: "Récapitulatif des paiements" },
    { to: "/admin/cash/denominations", label: "Dénominations" },
    { to: "/admin/cash/movement-types", label: "Types de mouvement" },
    { to: "/admin/cash/register-users", label: "Accès aux caisses" },
];

const customerManagementItems = [
    { to: "/admin/customers/dashboard", label: "Tableau de bord" },
    { to: "/admin/customers/types", label: "Type" },
    { to: "/admin/customers/groups", label: "Groupes" },
    { to: "/admin/customers/list", label: "Clients" },
];

function NavigationIcon({ name, className = "h-5 w-5" }) {
    const iconPaths = {
        dashboard: (
            <>
                <rect x="3" y="3" width="7" height="7" rx="1.5" />
                <rect x="14" y="3" width="7" height="5" rx="1.5" />
                <rect x="14" y="12" width="7" height="9" rx="1.5" />
                <rect x="3" y="14" width="7" height="7" rx="1.5" />
            </>
        ),
        settings: (
            <>
                <circle cx="12" cy="12" r="3" />
                <path d="m19.4 15 .1.1a1.8 1.8 0 0 1-2.5 2.5l-.1-.1a1.8 1.8 0 0 0-3 .9v.2a1.8 1.8 0 0 1-3.6 0v-.2a1.8 1.8 0 0 0-3-.9l-.1.1a1.8 1.8 0 0 1-2.5-2.5l.1-.1a1.8 1.8 0 0 0-.9-3h-.2a1.8 1.8 0 0 1 0-3.6h.2a1.8 1.8 0 0 0 .9-3l-.1-.1a1.8 1.8 0 0 1 2.5-2.5l.1.1a1.8 1.8 0 0 0 3-.9v-.2a1.8 1.8 0 0 1 3.6 0v.2a1.8 1.8 0 0 0 3 .9l.1-.1a1.8 1.8 0 0 1 2.5 2.5l-.1.1a1.8 1.8 0 0 0 .9 3h.2a1.8 1.8 0 0 1 0 3.6h-.2a1.8 1.8 0 0 0-.9 3Z" />
            </>
        ),
        users: (
            <>
                <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                <circle cx="10" cy="7" r="4" />
                <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
            </>
        ),
        activity: (
            <>
                <path d="M3 12h4l3-8 4 16 3-8h4" />
            </>
        ),
        warehouse: (
            <>
                <path d="M3 10 12 4l9 6v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1Z" />
                <path d="M9 21v-7h6v7M7 10h.01M12 10h.01M17 10h.01" />
            </>
        ),
        category: (
            <>
                <path d="M4 5h7v7H4zM13 5h7v7h-7zM4 14h7v6H4zM13 14h7v6h-7z" />
            </>
        ),
        purchases: (
            <>
                <path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h7.6a2 2 0 0 0 1.9-1.4L21 9H6" />
                <circle cx="10" cy="20" r="1" />
                <circle cx="18" cy="20" r="1" />
            </>
        ),
        cash: (
            <>
                <rect x="3" y="6" width="18" height="13" rx="2" />
                <path d="M7 6V4h10v2m-7 7h4m3-1h.01" />
            </>
        ),
        logout: (
            <>
                <path d="M10 17l5-5-5-5M15 12H3" />
                <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" />
            </>
        ),
        menu: (
            <>
                <path d="M4 6h16M4 12h16M4 18h16" />
            </>
        ),
        sidebarOpen: (
            <>
                <rect x="3" y="4" width="18" height="16" rx="2" />
                <path d="M9 4v16m4-11 3 3-3 3" />
            </>
        ),
        sidebarClose: (
            <>
                <rect x="3" y="4" width="18" height="16" rx="2" />
                <path d="M9 4v16m7-11-3 3 3 3" />
            </>
        ),
        close: (
            <>
                <path d="m18 6-12 12M6 6l12 12" />
            </>
        ),
    };

    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.7"
            strokeLinecap="round"
            strokeLinejoin="round"
            className={className}
            aria-hidden="true"
        >
            {iconPaths[name]}
        </svg>
    );
}

function NavigationDropdown({ id, label, icon, items, isActive, onNavigate }) {
    const [isOpen, setIsOpen] = useState(isActive);

    useEffect(() => {
        if (isActive) setIsOpen(true);
    }, [isActive]);

    return (
        <>
            <button
                type="button"
                aria-expanded={isOpen}
                aria-controls={id}
                onClick={() => setIsOpen((open) => !open)}
                className={`flex w-full items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition ${isActive ? "bg-emerald-50 text-emerald-900 ring-1 ring-inset ring-emerald-100" : "text-slate-600 hover:bg-slate-50 hover:text-slate-950"}`}
            >
                <NavigationIcon name={icon} />
                <span className="flex-1 text-left">{label}</span>
                <svg viewBox="0 0 20 20" fill="currentColor" className={`h-4 w-4 transition-transform ${isOpen ? "rotate-180" : ""}`} aria-hidden="true"><path fillRule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clipRule="evenodd" /></svg>
            </button>
            <div id={id} hidden={!isOpen} className="ml-5 space-y-1 border-l border-slate-200 pl-3">
                {items.map((item) => (
                    <NavLink
                        key={item.to}
                        to={item.to}
                        onClick={onNavigate}
                        className={({ isActive }) => `block rounded-lg px-3 py-2.5 text-sm transition ${isActive ? "bg-emerald-50 font-semibold text-emerald-900" : "text-slate-600 hover:bg-slate-50 hover:text-slate-950"}`}
                    >
                        {item.label}
                    </NavLink>
                ))}
            </div>
        </>
    );
}

export function AdminLayout() {
    const navigate = useNavigate();
    const location = useLocation();
    const [user, setUser] = useState(null);
    const [company, setCompany] = useState(null);
    const [currentTime, setCurrentTime] = useState(() => new Date());
    const [isLoading, setIsLoading] = useState(true);
    const [isMobileSidebarOpen, setIsMobileSidebarOpen] = useState(false);
    const [isDesktopSidebarOpen, setIsDesktopSidebarOpen] = useState(true);
    const [isLogoutConfirmationOpen, setIsLogoutConfirmationOpen] = useState(false);
    const [isLoggingOut, setIsLoggingOut] = useState(false);
    const [errorMessage, setErrorMessage] = useState("");
    const isCatalogueRoute = catalogueItems.some(({ to }) => location.pathname === to || location.pathname.startsWith(`${to}/`));
    const isStockManagementRoute = location.pathname.startsWith("/admin/stocks/");
    const isPackagingManagementRoute = location.pathname.startsWith("/admin/packaging/");
    const isPurchasingManagementRoute = location.pathname.startsWith("/admin/purchases/");
    const isCommercialManagementRoute = location.pathname.startsWith("/admin/sales/");
    const isCashManagementRoute = location.pathname.startsWith("/admin/cash/");
    const isCustomerManagementRoute = location.pathname.startsWith("/admin/customers/");

    useEffect(() => {
        const updateAccount = (event) => setUser(event.detail);
        window.addEventListener("account-profile-updated", updateAccount);

        return () => {
            window.removeEventListener("account-profile-updated", updateAccount);
        };
    }, []);

    useEffect(() => {
        let isMounted = true;
        const loadCompany = () => axios.get("/api/admin/settings/company").then(({ data }) => {
            if (isMounted) setCompany(data.company);
        }).catch(() => {});
        loadCompany();
        const updateCompany = (event) => setCompany(event.detail);
        window.addEventListener("company-settings-updated", updateCompany);

        return () => {
            isMounted = false;
            window.removeEventListener("company-settings-updated", updateCompany);
        };
    }, []);

    useEffect(() => {
        const intervalId = window.setInterval(() => {
            setCurrentTime(new Date());
        }, 1000);

        return () => window.clearInterval(intervalId);
    }, []);

    useEffect(() => {
        let isMounted = true;

        axios
            .get("/api/account/profile")
            .then(({ data }) => {
                if (isMounted) {
                    setUser(data.user);
                }
            })
            .catch((error) => {
                if (!isMounted) {
                    return;
                }

                if ([401, 419].includes(error.response?.status)) {
                    navigate("/login", { replace: true });
                    return;
                }

                setErrorMessage("Impossible de charger votre session. Réessayez.");
            })
            .finally(() => {
                if (isMounted) {
                    setIsLoading(false);
                }
            });

        return () => {
            isMounted = false;
        };
    }, [navigate]);

    useEffect(() => {
        if (!isLogoutConfirmationOpen) {
            return undefined;
        }

        function handleEscape(event) {
            if (event.key === "Escape" && !isLoggingOut) {
                setIsLogoutConfirmationOpen(false);
                setErrorMessage("");
            }
        }

        window.addEventListener("keydown", handleEscape);

        return () => window.removeEventListener("keydown", handleEscape);
    }, [isLogoutConfirmationOpen, isLoggingOut]);

    async function handleLogout() {
        setIsLoggingOut(true);
        setErrorMessage("");

        try {
            await axios.post("/api/logout");
            navigate("/login", { replace: true });
        } catch {
            setErrorMessage("La déconnexion a échoué. Réessayez.");
            setIsLoggingOut(false);
        }
    }

    if (isLoading) {
        return (
            <main className="flex min-h-screen items-center justify-center bg-slate-100 text-sm font-medium text-slate-600">
                Chargement de votre espace…
            </main>
        );
    }

    if (!user) {
        return (
            <main className="flex min-h-screen flex-col items-center justify-center gap-4 bg-slate-100 px-6 text-center">
                <p className="text-sm text-slate-600" role="alert">{errorMessage}</p>
                <button
                    type="button"
                    onClick={() => window.location.reload()}
                    className="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900"
                >
                    Réessayer
                </button>
            </main>
        );
    }

    const userInitial = user.name?.trim()?.charAt(0)?.toUpperCase() ?? "U";
    const formattedDate = new Intl.DateTimeFormat("fr-FR", {
        weekday: "long",
        day: "2-digit",
        month: "long",
        year: "numeric",
    })
        .formatToParts(currentTime)
        .map(({ type, value }) =>
            ["weekday", "month"].includes(type)
                ? `${value.charAt(0).toLocaleUpperCase("fr-FR")}${value.slice(1)}`
                : value,
        )
        .join("");
    const formattedTime = new Intl.DateTimeFormat("fr-FR", {
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit",
        hourCycle: "h23",
    }).format(currentTime);
    const headerDate = `${formattedDate}, ${formattedTime}`;
    const sidebarToggleLabel = isDesktopSidebarOpen ? "Masquer la barre latérale" : "Afficher la barre latérale";

    return (
        <div className="min-h-screen bg-slate-100 text-slate-900">
            {isLogoutConfirmationOpen && (
                <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm">
                    <section
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="logout-dialog-title"
                        aria-describedby="logout-dialog-description"
                        className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl shadow-slate-950/20 sm:p-7"
                    >
                        <div className="flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-700">
                            <NavigationIcon name="logout" className="h-6 w-6" />
                        </div>
                        <h2 id="logout-dialog-title" className="mt-5 text-lg font-semibold text-slate-950">
                            Confirmer la déconnexion
                        </h2>
                        <p id="logout-dialog-description" className="mt-2 text-sm leading-6 text-slate-600">
                            Voulez-vous vraiment vous déconnecter de votre espace ?
                        </p>
                        {errorMessage && (
                            <p className="mt-4 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700" role="alert">
                                {errorMessage}
                            </p>
                        )}
                        <div className="mt-7 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                autoFocus
                                disabled={isLoggingOut}
                                onClick={() => {
                                    setIsLogoutConfirmationOpen(false);
                                    setErrorMessage("");
                                }}
                                className="inline-flex h-11 items-center justify-center rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-60"
                            >
                                Annuler
                            </button>
                            <button
                                type="button"
                                onClick={handleLogout}
                                disabled={isLoggingOut}
                                className="inline-flex h-11 items-center justify-center rounded-xl bg-rose-700 px-4 text-sm font-semibold text-white transition hover:bg-rose-800 disabled:cursor-wait disabled:opacity-70"
                            >
                                {isLoggingOut ? "Déconnexion…" : "Se déconnecter"}
                            </button>
                        </div>
                    </section>
                </div>
            )}

            {isMobileSidebarOpen && (
                <button
                    type="button"
                    aria-label="Fermer le menu"
                    onClick={() => setIsMobileSidebarOpen(false)}
                    className="fixed inset-0 z-40 bg-slate-950/50 md:hidden"
                />
            )}

            <aside
                id="admin-sidebar"
                className={`fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r border-slate-200 bg-white transition-[translate,visibility] duration-200 motion-reduce:transition-none ${
                    isMobileSidebarOpen ? "visible translate-x-0" : "invisible -translate-x-full"
                } ${isDesktopSidebarOpen ? "md:visible md:translate-x-0" : "md:invisible md:-translate-x-full"}`}
            >
                <div className="flex h-20 shrink-0 items-center gap-3 border-b border-slate-100 px-6">
                    <span className="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-emerald-800 text-white">
                        {company?.logo_url ? <img src={company.logo_url} alt="" className="h-full w-full object-contain" /> : <>
                        <svg viewBox="0 0 24 24" fill="none" className="h-5 w-5" aria-hidden="true">
                            <path d="M3.75 20.25V8.5L12 3.75l8.25 4.75v11.75H3.75Z" stroke="currentColor" strokeWidth="1.7" strokeLinejoin="round" />
                            <path d="M8 20.25v-7.5h8v7.5M8 9.25h.01M12 9.25h.01M16 9.25h.01" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" />
                        </svg>
                        </>}
                    </span>
                    <div>
                        <p className="max-w-40 truncate font-bold tracking-tight text-slate-950">{company?.name || "AntaStock"}</p>
                        <p className="text-[11px] font-medium uppercase tracking-[0.14em] text-slate-500">Administration</p>
                    </div>
                    <button
                        type="button"
                        onClick={() => setIsMobileSidebarOpen(false)}
                        className="ml-auto rounded-lg p-2 text-slate-500 hover:bg-slate-100 md:hidden"
                        aria-label="Fermer le menu"
                    >
                        <NavigationIcon name="close" />
                    </button>
                </div>

                <nav className="flex-1 space-y-1 overflow-y-auto px-4 py-6" aria-label="Navigation principale">
                    <p className="px-3 pb-3 text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-400">Menu principal</p>
                    {navigationItems.filter((item) => item.to !== "/admin/categories").slice(0, 2).map((item) => (
                        <NavLink
                            key={item.to}
                            to={item.to}
                            onClick={() => setIsMobileSidebarOpen(false)}
                            className={({ isActive }) =>
                                `flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition ${
                                    isActive
                                        ? "bg-emerald-50 text-emerald-900 ring-1 ring-inset ring-emerald-100"
                                        : "text-slate-600 hover:bg-slate-50 hover:text-slate-950"
                                }`
                            }
                        >
                            <NavigationIcon name={item.icon} />
                            {item.label}
                        </NavLink>
                    ))}

                    <NavigationDropdown
                        id="catalogues-navigation"
                        label="Catalogues"
                        icon="category"
                        items={catalogueItems}
                        isActive={isCatalogueRoute}
                        onNavigate={() => setIsMobileSidebarOpen(false)}
                    />
                    <NavigationDropdown
                        id="stock-management-navigation"
                        label="Gestion de stocks"
                        icon="warehouse"
                        items={stockManagementItems}
                        isActive={isStockManagementRoute}
                        onNavigate={() => setIsMobileSidebarOpen(false)}
                    />
                    <NavigationDropdown
                        id="packaging-management-navigation"
                        label="Gestion des emballages"
                        icon="category"
                        items={packagingManagementItems}
                        isActive={isPackagingManagementRoute}
                        onNavigate={() => setIsMobileSidebarOpen(false)}
                    />
                    <NavigationDropdown
                        id="purchasing-management-navigation"
                        label="Achats & fournisseurs"
                        icon="purchases"
                        items={purchasingManagementItems}
                        isActive={isPurchasingManagementRoute}
                        onNavigate={() => setIsMobileSidebarOpen(false)}
                    />
                    <NavigationDropdown
                        id="commercial-management-navigation"
                        label="Gestion commerciale"
                        icon="purchases"
                        items={commercialManagementItems}
                        isActive={isCommercialManagementRoute}
                        onNavigate={() => setIsMobileSidebarOpen(false)}
                    />
                    <NavigationDropdown
                        id="cash-management-navigation"
                        label="Gestion de caisse"
                        icon="cash"
                        items={cashManagementItems}
                        isActive={isCashManagementRoute}
                        onNavigate={() => setIsMobileSidebarOpen(false)}
                    />
                    <NavigationDropdown
                        id="customer-management-navigation"
                        label="Gestion des clients"
                        icon="users"
                        items={customerManagementItems}
                        isActive={isCustomerManagementRoute}
                        onNavigate={() => setIsMobileSidebarOpen(false)}
                    />
                    {navigationItems.filter((item) => item.to !== "/admin/categories").slice(2).map((item) => (
                        <NavLink
                            key={item.to}
                            to={item.to}
                            onClick={() => setIsMobileSidebarOpen(false)}
                            className={({ isActive }) =>
                                `flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition ${
                                    isActive
                                        ? "bg-emerald-50 text-emerald-900 ring-1 ring-inset ring-emerald-100"
                                        : "text-slate-600 hover:bg-slate-50 hover:text-slate-950"
                                }`
                            }
                        >
                            <NavigationIcon name={item.icon} />
                            {item.label}
                        </NavLink>
                    ))}

                </nav>

                <div className="mt-auto shrink-0 border-t border-slate-100 p-4">
                    {errorMessage && (
                        <p className="mb-3 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700" role="alert">
                            {errorMessage}
                        </p>
                    )}
                    <NavLink
                        to="/admin/account"
                        onClick={() => setIsMobileSidebarOpen(false)}
                        className={({ isActive }) => `mb-1 flex w-full items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition ${isActive ? "bg-emerald-50 text-emerald-900" : "text-slate-600 hover:bg-slate-50 hover:text-slate-950"}`}
                    >
                        <NavigationIcon name="users" />
                        Mon compte
                    </NavLink>
                    <button
                        type="button"
                        onClick={() => {
                            setErrorMessage("");
                            setIsLogoutConfirmationOpen(true);
                        }}
                        disabled={isLoggingOut}
                        className="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 disabled:cursor-wait disabled:opacity-60"
                    >
                        <NavigationIcon name="logout" />
                        {isLoggingOut ? "Déconnexion…" : "Se déconnecter"}
                    </button>
                </div>
            </aside>

            <div className={`flex min-h-screen flex-col md:transition-[padding] md:duration-200 motion-reduce:transition-none ${isDesktopSidebarOpen ? "md:pl-72" : ""}`}>
                <header className="sticky top-0 z-30 flex h-20 items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-8">
                    <div className="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            onClick={() => setIsMobileSidebarOpen(true)}
                            className="rounded-lg p-2 text-slate-600 hover:bg-slate-100 md:hidden"
                            aria-label="Ouvrir le menu"
                            aria-controls="admin-sidebar"
                            aria-expanded={isMobileSidebarOpen}
                        >
                            <NavigationIcon name="menu" />
                        </button>
                        <button
                            type="button"
                            onClick={() => setIsDesktopSidebarOpen((isOpen) => !isOpen)}
                            className="hidden size-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 md:inline-flex"
                            aria-label={sidebarToggleLabel}
                            title={sidebarToggleLabel}
                            aria-controls="admin-sidebar"
                            aria-expanded={isDesktopSidebarOpen}
                        >
                            <NavigationIcon name={isDesktopSidebarOpen ? "sidebarClose" : "sidebarOpen"} />
                        </button>
                        <p className="truncate text-sm font-semibold text-slate-800 sm:text-base" aria-label="Date et heure actuelles">
                            {headerDate}
                        </p>
                    </div>
                    <NavLink to="/admin/account" onClick={() => setIsMobileSidebarOpen(false)} className="ml-4 flex min-w-0 items-center gap-3 rounded-xl px-2 py-1.5 transition hover:bg-slate-100" aria-label="Ouvrir mon compte">
                        <div className="hidden text-right sm:block">
                            <p className="max-w-48 truncate text-sm font-semibold text-slate-800">{user.name}</p>
                            <p className="max-w-64 truncate text-xs text-slate-500">{user.email}</p>
                        </div>
                        {user.avatar_url ? <img src={user.avatar_url} alt={`Photo de ${user.name}`} className="h-10 w-10 shrink-0 rounded-full border border-slate-200 object-cover" /> : <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-800 text-sm font-semibold text-white" aria-hidden="true">{userInitial}</span>}
                    </NavLink>
                </header>

                <main className="flex flex-1 px-4 py-6 sm:px-8 sm:py-8">
                    <div className="content-fluid">
                        <Outlet context={{ user }} />
                    </div>
                </main>

                <footer className="border-t border-slate-200 bg-white px-4 py-4 text-center text-xs text-slate-500 sm:px-8">
                    © {new Date().getFullYear()} AntaStock · Espace d’administration
                </footer>
            </div>
        </div>
    );
}
