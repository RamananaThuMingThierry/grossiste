import React, { useState } from "react";
import { CompanyTab } from "./CompanyTab";
import { PaymentMethodsTab } from "./PaymentMethodsTab";
import { PermissionsTab } from "./PermissionsTab";
import { RolesTab } from "./RolesTab";

const tabs = [
    { id: "company", label: "Général", description: "Informations de l’entreprise" },
    { id: "roles", label: "Rôles", description: "Accès et permissions" },
    { id: "permissions", label: "Permissions", description: "Catalogue des accès" },
    { id: "payment-methods", label: "Moyen de paiement", description: "Modes de règlement disponibles" },
];

export function SettingsPage() {
    const [activeTab, setActiveTab] = useState("company");

    return (
        <div className="space-y-6">
            <div>
                <h2 className="mt-2 text-2xl font-semibold tracking-tight text-slate-950">Paramétrage</h2>
                <p className="mt-2 text-sm text-slate-600">Gérez les informations de l’entreprise et les accès de votre équipe.</p>
            </div>

            <div className="border-b border-slate-200">
                <div className="flex gap-2 overflow-x-auto" role="tablist" aria-label="Sections du paramétrage">
                    {tabs.map((tab) => (
                        <button
                            key={tab.id}
                            id={`settings-tab-${tab.id}`}
                            type="button"
                            role="tab"
                            aria-selected={activeTab === tab.id}
                            aria-controls={`settings-panel-${tab.id}`}
                            onClick={() => setActiveTab(tab.id)}
                            className={`min-w-fit border-b-2 px-4 py-3 text-left transition ${
                                activeTab === tab.id
                                    ? "border-emerald-700 text-emerald-900"
                                    : "border-transparent text-slate-500 hover:text-slate-800"
                            }`}
                        >
                            <span className="block text-sm font-semibold">{tab.label}</span>
                            <span className="mt-0.5 hidden text-xs text-slate-500 sm:block">{tab.description}</span>
                        </button>
                    ))}
                </div>
            </div>

            <div
                id={`settings-panel-${activeTab}`}
                role="tabpanel"
                aria-labelledby={`settings-tab-${activeTab}`}
                tabIndex="0"
            >
                {activeTab === "company" && <CompanyTab />}
                {activeTab === "roles" && <RolesTab />}
                {activeTab === "permissions" && <PermissionsTab />}
                {activeTab === "payment-methods" && <PaymentMethodsTab />}
            </div>
        </div>
    );
}
