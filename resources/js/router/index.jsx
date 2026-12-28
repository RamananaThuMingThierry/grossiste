import React from "react";
import { createBrowserRouter, Navigate } from "react-router-dom";
import { AdminLayout } from "../layouts/AdminLayout";
import { AdminDashboardPage } from "../features/admin/AdminDashboardPage";
import { UsersPage } from "../features/admin/UsersPage";
import { WarehousesPage } from "../features/admin/WarehousesPage";
import { CategoriesPage } from "../features/admin/CategoriesPage";
import { CustomerTypesPage } from "../features/admin/CustomerTypesPage";
import { CustomerGroupsPage } from "../features/admin/CustomerGroupsPage";
import { CustomersPage } from "../features/admin/CustomersPage";
import { CustomerDetailsPage } from "../features/admin/CustomerDetailsPage";
import { SalesOrdersPage } from "../features/admin/SalesOrdersPage";
import { SalesOrderFormPage } from "../features/admin/SalesOrderFormPage";
import { DeliveryNotesPage } from "../features/admin/DeliveryNotesPage";
import { DeliveryNoteFormPage } from "../features/admin/DeliveryNoteFormPage";
import { CustomerInvoicesPage } from "../features/admin/CustomerInvoicesPage";
import { CustomerInvoiceFormPage } from "../features/admin/CustomerInvoiceFormPage";
import { CustomerPaymentsPage } from "../features/admin/CustomerPaymentsPage";
import { CustomerPaymentFormPage } from "../features/admin/CustomerPaymentFormPage";
import { CustomerReturnsPage } from "../features/admin/CustomerReturnsPage";
import { CustomerReturnFormPage } from "../features/admin/CustomerReturnFormPage";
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
import { AccountPage } from "../features/admin/AccountPage";
import { AdminSectionPage } from "../features/admin/AdminSectionPage";
import { CashRegistersPage } from "../features/admin/CashRegistersPage";
import { CashRegisterUsersPage } from "../features/admin/CashRegisterUsersPage";
import { CashSessionsPage } from "../features/admin/CashSessionsPage";
import { CashSessionStartPage } from "../features/cashier/CashSessionStartPage";
import { CashierDashboardPage } from "../features/cashier/CashierDashboardPage";
import { CashierCheckoutPage } from "../features/cashier/CashierCheckoutPage";
import { CashierLayout } from "../layouts/CashierLayout";
import { CashSessionCountsPage } from "../features/admin/CashSessionCountsPage";
import { CashMovementTypesPage } from "../features/admin/CashMovementTypesPage";
import { CashDenominationsPage } from "../features/admin/CashDenominationsPage";
import { CashMovementsPage } from "../features/admin/CashMovementsPage";
import { SuppliersPage } from "../features/admin/SuppliersPage";
import { SupplierDetailsPage } from "../features/admin/SupplierDetailsPage";
import { PurchaseOrdersPage } from "../features/admin/PurchaseOrdersPage";
import { PurchaseOrderFormPage } from "../features/admin/PurchaseOrderFormPage";
import { PurchaseDashboardPage } from "../features/admin/PurchaseDashboardPage";
import { GoodsReceiptsPage } from "../features/admin/GoodsReceiptsPage";
import { GoodsReceiptFormPage } from "../features/admin/GoodsReceiptFormPage";
import { SupplierInvoicesPage } from "../features/admin/SupplierInvoicesPage";
import { SupplierInvoiceFormPage } from "../features/admin/SupplierInvoiceFormPage";
import { SupplierPaymentsPage } from "../features/admin/SupplierPaymentsPage";
import { SupplierPaymentFormPage } from "../features/admin/SupplierPaymentFormPage";
import { SupplierReturnsPage } from "../features/admin/SupplierReturnsPage";
import { SupplierReturnFormPage } from "../features/admin/SupplierReturnFormPage";
import { SupplierCreditNotesPage } from "../features/admin/SupplierCreditNotesPage";
import { SupplierCreditNoteFormPage } from "../features/admin/SupplierCreditNoteFormPage";
import { SupplierReportsPage } from "../features/admin/SupplierReportsPage";
import { stockManagementSections } from "./stockManagementSections";

export const router = createBrowserRouter([
    {
        path: "/login",
        element: <LoginPage />,
    },
    {
        path: "/cashier/session-start",
        element: <CashSessionStartPage />,
    },
    {
        path: "/cashier",
        element: <CashierLayout />,
        children: [
            { index: true, element: <Navigate to="/cashier/dashboard" replace /> },
            { path: "dashboard", element: <CashierDashboardPage /> },
            { path: "checkout", element: <CashierCheckoutPage /> },
            { path: "checkout/new", element: <CustomerPaymentFormPage /> },
            { path: "checkout/edit", element: <CustomerPaymentFormPage /> },
            { path: "transactions", element: <CashMovementsPage /> },
            { path: "orders", element: <SalesOrdersPage /> },
            { path: "orders/new", element: <SalesOrderFormPage /> },
            { path: "orders/edit", element: <SalesOrderFormPage /> },
            { path: "returns", element: <CustomerReturnsPage /> },
            { path: "returns/new", element: <CustomerReturnFormPage /> },
            { path: "returns/edit", element: <CustomerReturnFormPage /> },
            { path: "counts", element: <CashSessionCountsPage /> },
        ],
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
                path: "account",
                element: <AccountPage />,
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
                path: "cash",
                children: [
                    { index: true, element: <Navigate to="dashboard" replace /> },
                    { path: "dashboard", element: <AdminSectionPage title="Gestion de caisse · Tableau de bord" /> },
                    { path: "registers", element: <CashRegistersPage /> },
                    { path: "sessions", element: <CashSessionsPage /> },
                    { path: "movements", element: <CashMovementsPage /> },
                    { path: "counts", element: <CashSessionCountsPage /> },
                    { path: "discrepancies", element: <AdminSectionPage title="Écarts de caisse" /> },
                    { path: "payment-summaries", element: <AdminSectionPage title="Récapitulatif des paiements" /> },
                    { path: "denominations", element: <CashDenominationsPage /> },
                    { path: "movement-types", element: <CashMovementTypesPage /> },
                    { path: "register-users", element: <CashRegisterUsersPage /> },
                ],
            },
            {
                path: "purchases",
                children: [
                    { index: true, element: <Navigate to="/admin/purchases/dashboard" replace /> },
                    { path: "dashboard", element: <PurchaseDashboardPage /> },
                    { path: "suppliers/details", element: <SupplierDetailsPage /> },
                    { path: "suppliers", element: <SuppliersPage /> },
                    { path: "orders", element: <PurchaseOrdersPage /> },
                    { path: "orders/new", element: <PurchaseOrderFormPage /> },
                    { path: "orders/edit", element: <PurchaseOrderFormPage /> },
                    { path: "receipts", element: <GoodsReceiptsPage /> },
                    { path: "receipts/new", element: <GoodsReceiptFormPage /> },
                    { path: "receipts/edit", element: <GoodsReceiptFormPage /> },
                    { path: "invoices", element: <SupplierInvoicesPage /> },
                    { path: "invoices/new", element: <SupplierInvoiceFormPage /> },
                    { path: "invoices/edit", element: <SupplierInvoiceFormPage /> },
                    { path: "payments", element: <SupplierPaymentsPage /> },
                    { path: "payments/new", element: <SupplierPaymentFormPage /> },
                    { path: "payments/edit", element: <SupplierPaymentFormPage /> },
                    { path: "returns", element: <SupplierReturnsPage /> },
                    { path: "returns/new", element: <SupplierReturnFormPage /> },
                    { path: "returns/edit", element: <SupplierReturnFormPage /> },
                    { path: "credit-notes", element: <SupplierCreditNotesPage /> },
                    { path: "credit-notes/new", element: <SupplierCreditNoteFormPage /> },
                    { path: "credit-notes/edit", element: <SupplierCreditNoteFormPage /> },
                    { path: "reports", element: <SupplierReportsPage /> },
                ],
            },
            {
                path: "sales",
                children: [
                    { index: true, element: <Navigate to="dashboard" replace /> },
                    { path: "dashboard", element: <AdminSectionPage title="Gestion commerciale · Tableau de bord" /> },
                    { path: "orders", element: <SalesOrdersPage /> },
                    { path: "orders/new", element: <SalesOrderFormPage /> },
                    { path: "orders/edit", element: <SalesOrderFormPage /> },
                    { path: "deliveries", element: <DeliveryNotesPage /> },
                    { path: "deliveries/new", element: <DeliveryNoteFormPage /> },
                    { path: "deliveries/edit", element: <DeliveryNoteFormPage /> },
                    { path: "invoices", element: <CustomerInvoicesPage /> },
                    { path: "invoices/new", element: <CustomerInvoiceFormPage /> },
                    { path: "invoices/edit", element: <CustomerInvoiceFormPage /> },
                    { path: "payments", element: <CustomerPaymentsPage /> },
                    { path: "payments/new", element: <CustomerPaymentFormPage /> },
                    { path: "payments/edit", element: <CustomerPaymentFormPage /> },
                    { path: "returns", element: <CustomerReturnsPage /> },
                    { path: "returns/new", element: <CustomerReturnFormPage /> },
                    { path: "returns/edit", element: <CustomerReturnFormPage /> },
                    { path: "credit-notes", element: <AdminSectionPage title="Avoirs clients" /> },
                    { path: "reports", element: <AdminSectionPage title="Rapports commerciaux" /> },
                ],
            },
            {
                path: "customers",
                children: [
                    { index: true, element: <Navigate to="dashboard" replace /> },
                    { path: "dashboard", element: <AdminSectionPage title="Gestion des clients · Tableau de bord" /> },
                    { path: "types", element: <CustomerTypesPage /> },
                    { path: "groups", element: <CustomerGroupsPage /> },
                    { path: "list", element: <CustomersPage /> },
                    { path: "details", element: <CustomerDetailsPage /> },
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
