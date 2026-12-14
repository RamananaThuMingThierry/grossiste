import React from "react";
import { createBrowserRouter, Navigate } from "react-router-dom";
import { AdminLayout } from "../layouts/AdminLayout";
import { AdminDashboardPage } from "../features/admin/AdminDashboardPage";
import { UsersPage } from "../features/admin/UsersPage";
import { SettingsPage } from "../features/admin/settings/SettingsPage";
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
