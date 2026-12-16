import React from "react";
import { createBrowserRouter, Navigate } from "react-router-dom";
import { AdminLayout } from "../layouts/AdminLayout";
import { AdminDashboardPage } from "../features/admin/AdminDashboardPage";
import { UsersPage } from "../features/admin/UsersPage";
import { WarehousesPage } from "../features/admin/WarehousesPage";
import { CategoriesPage } from "../features/admin/CategoriesPage";
import { BrandsPage } from "../features/admin/BrandsPage";
import { UnitsPage } from "../features/admin/UnitsPage";
import { PackagingTypesPage } from "../features/admin/PackagingTypesPage";
import { PackagingsPage } from "../features/admin/PackagingsPage";
import { PackagingStockPage } from "../features/admin/PackagingStockPage";
import { PackagingMovementsPage } from "../features/admin/PackagingMovementsPage";
import { PackagingInventoriesPage } from "../features/admin/PackagingInventoriesPage";
import { PackagingDepositLedgerPage } from "../features/admin/PackagingDepositLedgerPage";
import { PackagingAlertsPage } from "../features/admin/PackagingAlertsPage";
import { PackagingDashboardPage } from "../features/admin/PackagingDashboardPage";
import { PackagingReportsPage } from "../features/admin/PackagingReportsPage";
import { CategoryDetailsPage } from "../features/admin/CategoryDetailsPage";
import { ProductManagerPage } from "../features/admin/ProductManagerPage";
import { ProductsPage } from "../features/admin/ProductsPage";
import { WarehouseDetailsPage } from "../features/admin/WarehouseDetailsPage";
import { SettingsPage } from "../features/admin/settings/SettingsPage";
import { AuditLogsPage } from "../features/admin/AuditLogsPage";
import { LoginPage } from "../features/auth/LoginPage";
import { AdminSectionPage } from "../features/admin/AdminSectionPage";

export const router = createBrowserRouter([
    {
        path: "/login",
        element: <LoginPage />,
    },
    {
        path: "/admin",
        element: <AdminLayout />,
        children: [
            {
                index: true,
                element: <Navigate to="/admin/dashboard" replace />,
            },
            {
                path: "dashboard",
                element: <AdminDashboardPage />,
            },
            {
                path: "settings",
                element: <SettingsPage />,
            },
            {
                path: "users",
                element: <UsersPage />,
            },
            {
                path: "audit-logs",
                element: <AuditLogsPage />,
            },
            {
                path: "warehouses/details",
                element: <WarehouseDetailsPage />,
            },
            {
                path: "warehouses",
                element: <WarehousesPage />,
            },
            {
                path: "categories/details",
                element: <CategoryDetailsPage />,
            },
            {
                path: "products",
                element: <ProductsPage />,
            },
            {
                path: "products/manage",
                element: <ProductManagerPage />,
            },
            {
                path: "categories",
                element: <CategoriesPage />,
            },
            {
                path: "brands",
                element: <BrandsPage />,
            },
            {
                path: "units",
                element: <UnitsPage />,
            },
            {
                path: "packaging-types",
                element: <PackagingTypesPage />,
            },
            {
                path: "emballages",
                element: <PackagingsPage />,
            },
            {
                path: "packaging/dashboard",
                element: <PackagingDashboardPage />,
            },
            {
                path: "packaging/stock",
                element: <PackagingStockPage />,
            },
            {
                path: "packaging/movements",
                element: <PackagingMovementsPage />,
            },
            {
                path: "packaging/inventories",
                element: <PackagingInventoriesPage />,
            },
            {
                path: "packaging/deposit-register",
                element: <PackagingDepositLedgerPage />,
            },
            {
                path: "packaging/alerts",
                element: <PackagingAlertsPage />,
            },
            {
                path: "packaging/reports",
                element: <PackagingReportsPage />,
            },
        ],
    },
    {
        path: "/",
        element: <Navigate to="/admin/dashboard" replace />,
    },
    {
        path: "*",
        element: <Navigate to="/admin/dashboard" replace />,
    },
]);
