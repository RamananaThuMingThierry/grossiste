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
import { StockInventoriesPage } from "../features/admin/StockInventoriesPage";
import { StockAdjustmentsPage } from "../features/admin/StockAdjustmentsPage";
import { StockAlertsPage } from "../features/admin/StockAlertsPage";
import { StockReportsPage } from "../features/admin/StockReportsPage";
import { StockMovementsPage } from "../features/admin/StockMovementsPage";
import { WarehouseDetailsPage } from "../features/admin/WarehouseDetailsPage";
import { SettingsPage } from "../features/admin/settings/SettingsPage";
import { AuditLogsPage } from "../features/admin/AuditLogsPage";
import { LoginPage } from "../features/auth/LoginPage";
import { AdminSectionPage } from "../features/admin/AdminSectionPage";
import { SuppliersPage } from "../features/admin/SuppliersPage";
import { SupplierDetailsPage } from "../features/admin/SupplierDetailsPage";
import { PurchaseOrdersPage } from "../features/admin/PurchaseOrdersPage";
import { PurchaseOrderFormPage } from "../features/admin/PurchaseOrderFormPage";
import { GoodsReceiptsPage } from "../features/admin/GoodsReceiptsPage";
import { GoodsReceiptFormPage } from "../features/admin/GoodsReceiptFormPage";
import { stockManagementSections } from "./stockManagementSections";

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
                path: "stocks",
                children: [
                    { index: true, element: <Navigate to="dashboard" replace /> },
                    {
                        path: "inventories/new",
                        element: <Navigate to="/admin/stocks/inventories" replace />,
                    },
                    ...stockManagementSections.map(({ path, label, productTab, instructions, showWarehouseStock }) => {
                        if (path === "movements") return { path, element: <StockMovementsPage /> };
                        if (path === "inventories") return { path, element: <StockInventoriesPage /> };
                        if (path === "adjustments") return { path, element: <StockAdjustmentsPage /> };
                        if (path === "alerts") return { path, element: <StockAlertsPage /> };
                        if (path === "reports") return { path, element: <StockReportsPage /> };

                        return {
                            path,
                            element: productTab
                                ? <ProductsPage key={path} title={label} managementTab={productTab} instructions={instructions} showWarehouseStock={showWarehouseStock} />
                                : <AdminSectionPage title={label} />,
                        };
                    }),
                ],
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
            {
                path: "purchases",
                children: [
                    { index: true, element: <Navigate to="/admin/purchases/dashboard" replace /> },
                    { path: "dashboard", element: <AdminSectionPage title="Achats et fournisseurs · Tableau de bord" /> },
                    { path: "suppliers/details", element: <SupplierDetailsPage /> },
                    { path: "suppliers", element: <SuppliersPage /> },
                    { path: "orders", element: <PurchaseOrdersPage /> },
                    { path: "orders/new", element: <PurchaseOrderFormPage /> },
                    { path: "orders/edit", element: <PurchaseOrderFormPage /> },
                    { path: "receipts", element: <GoodsReceiptsPage /> },
                    { path: "receipts/new", element: <GoodsReceiptFormPage /> },
                    { path: "receipts/edit", element: <GoodsReceiptFormPage /> },
                    { path: "invoices", element: <AdminSectionPage title="Factures fournisseurs" /> },
                    { path: "payments", element: <AdminSectionPage title="Règlements fournisseurs" /> },
                    { path: "returns", element: <AdminSectionPage title="Retours fournisseurs" /> },
                    { path: "credit-notes", element: <AdminSectionPage title="Avoirs fournisseurs" /> },
                    { path: "reports", element: <AdminSectionPage title="Rapports fournisseurs" /> },
                ],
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
