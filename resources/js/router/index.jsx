import React from "react";
import { createBrowserRouter, Navigate } from "react-router-dom";
import { AdminLayout } from "../layouts/AdminLayout";
import { AdminDashboardPage } from "../features/admin/AdminDashboardPage";
import { UsersPage } from "../features/admin/UsersPage";
import { WarehousesPage } from "../features/admin/WarehousesPage";
import { CategoriesPage } from "../features/admin/CategoriesPage";
import { CategoryDetailsPage } from "../features/admin/CategoryDetailsPage";
import { WarehouseDetailsPage } from "../features/admin/WarehouseDetailsPage";
import { SettingsPage } from "../features/admin/settings/SettingsPage";
import { AuditLogsPage } from "../features/admin/AuditLogsPage";
import { LoginPage } from "../features/auth/LoginPage";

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
                path: "categories",
                element: <CategoriesPage />,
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
