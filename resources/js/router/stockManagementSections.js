export const stockManagementSections = [
    { path: "dashboard", label: "Tableau de bord" },
    { path: "by-warehouse", label: "Stock par dépôt", productTab: "stock", showWarehouseStock: true },
    { path: "movements", label: "Mouvements" },
    { path: "inventories", label: "Inventaires" },
    { path: "adjustments", label: "Ajustements", productTab: "adjustments", instructions: "Choisissez un produit pour consulter ou gérer ses ajustements de stock." },
    { path: "transfers", label: "Transferts entre dépôts" },
    { path: "alerts", label: "Alertes" },
    { path: "reports", label: "Rapports" },
];
