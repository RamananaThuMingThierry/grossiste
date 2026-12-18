<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Retour fournisseur {{ $supplierReturn->reference }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #172033; font: 13px/1.5 Arial, sans-serif; }
        main { max-width: 900px; margin: 32px auto; padding: 36px; background: #fff; }
        header { display: flex; justify-content: space-between; gap: 24px; padding-bottom: 24px; border-bottom: 2px solid #14532d; }
        .brand { display: flex; align-items: flex-start; gap: 14px; }
        .logo, .fallback { width: 72px; height: 72px; }
        .logo { object-fit: contain; }
        .fallback { display: grid; place-items: center; border-radius: 12px; background: #ecfdf5; color: #166534; }
        h1 { margin: 0; color: #14532d; font-size: 24px; }
        h2 { margin: 28px 0 10px; font-size: 14px; text-transform: uppercase; letter-spacing: .06em; }
        p { margin: 3px 0; }
        .muted { color: #64748b; }
        .document-heading { text-align: right; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 32px; margin: 24px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { padding: 9px 8px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: top; }
        th { background: #f8fafc; color: #475569; font-size: 10px; text-transform: uppercase; }
        .number { text-align: right; white-space: nowrap; }
        .totals { width: 310px; margin: 18px 0 0 auto; }
        .totals td { border: 0; padding: 5px 8px; }
        .grand-total td { border-top: 2px solid #14532d; color: #14532d; font-size: 16px; font-weight: bold; }
        .notes { margin-top: 24px; white-space: pre-wrap; }
        .signature { width: 250px; height: 115px; margin: 58px 0 0 auto; padding: 10px; border: 1px solid #94a3b8; text-align: center; }
        .signature span { color: #64748b; }
        .toolbar { position: fixed; top: 12px; right: 12px; }
        .toolbar button { padding: 10px 16px; border: 0; border-radius: 8px; background: #166534; color: #fff; font-weight: 700; cursor: pointer; }
        @media print { @page { size: A4; margin: 14mm; } body { print-color-adjust: exact; } main { max-width: none; margin: 0; padding: 0; } .toolbar { display: none; } }
        @media screen and (max-width: 620px) { main { margin: 0; padding: 20px; } header { flex-direction: column; } .document-heading { text-align: left; } }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">Enregistrer en PDF</button></div>
    <main>
        <header>
            <div class="brand">
                @if ($companyLogoUrl)
                    <img class="logo" src="{{ $companyLogoUrl }}" alt="Logo {{ $company?->name ?? 'entreprise' }}">
                @else
                    <div class="fallback" aria-label="Icône de l’entreprise">
                        <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5M9 9h.01M15 9h.01M9 12h.01M15 12h.01" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </div>
                @endif
                <div>
                    <h1>{{ $company?->name ?? 'Entreprise' }}</h1>
                    @if ($company?->legal_name)<p>{{ $company->legal_name }}</p>@endif
                    @if ($company?->address || $company?->city)<p>{{ $company->address }}{{ $company->address && $company->city ? ', ' : '' }}{{ $company->city }}</p>@endif
                    @if ($company?->phone)<p>{{ $company->phone }}</p>@endif
                    @if ($company?->email)<p>{{ $company->email }}</p>@endif
                    @if ($company?->nif)<p>NIF : {{ $company->nif }}</p>@endif
                    @if ($company?->stat)<p>STAT : {{ $company->stat }}</p>@endif
                    @if ($company?->rcs)<p>RCS : {{ $company->rcs }}</p>@endif
                </div>
            </div>
            <div class="document-heading">
                <h1>RETOUR FOURNISSEUR</h1>
                <p><strong>Référence : {{ $supplierReturn->reference }}</strong></p>
                <p class="muted">Statut : {{ $supplierReturn->status->label() }}</p>
            </div>
        </header>

        <section class="grid">
            <div><h2>Fournisseur</h2><p><strong>{{ $supplierReturn->supplier?->name ?? '—' }}</strong></p><p>{{ $supplierReturn->supplier?->code }}</p></div>
            <div><h2>Informations du retour</h2><p>Date : {{ $supplierReturn->return_date?->format('d/m/Y') ?? '—' }}</p><p>Réception : {{ $supplierReturn->goodsReceipt?->reference ?? '—' }}</p><p>Entrepôt : {{ $supplierReturn->warehouse?->name ?? '—' }}</p></div>
        </section>

        <table>
            <thead><tr><th>Produit</th><th>Référence</th><th class="number">Quantité retournée</th><th class="number">Coût unitaire</th><th class="number">Valeur estimée</th><th>Motif</th></tr></thead>
            <tbody>
                @foreach ($supplierReturn->items as $item)
                    <tr>
                        <td><strong>{{ $item->product_name ?: $item->description }}</strong></td>
                        <td>{{ $item->item_reference ?? '—' }}</td>
                        <td class="number">{{ rtrim(rtrim(number_format((float) $item->document_quantity, 6, ',', ' '), '0'), ',') }} {{ $item->document_unit }}</td>
                        <td class="number">{{ number_format((float) $item->unit_cost, 2, ',', ' ') }} {{ $supplierReturn->goodsReceipt?->purchaseOrder?->currency }}</td>
                        <td class="number"><strong>{{ number_format((float) $item->total_amount, 2, ',', ' ') }} {{ $supplierReturn->goodsReceipt?->purchaseOrder?->currency }}</strong></td>
                        <td>{{ $item->reason ?: $supplierReturn->reason }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals"><tbody><tr class="grand-total"><td>Valeur totale estimée</td><td class="number">{{ number_format((float) $supplierReturn->items->sum('total_amount'), 2, ',', ' ') }} {{ $supplierReturn->goodsReceipt?->purchaseOrder?->currency }}</td></tr></tbody></table>
        <section class="notes"><strong>Motif général</strong><p>{{ $supplierReturn->reason }}</p>@if ($supplierReturn->notes)<p><strong>Notes :</strong> {{ $supplierReturn->notes }}</p>@endif</section>
        <div class="signature"><strong>Signature et cachet</strong><br><span>Nom, date et signature</span></div>
    </main>
    <script>window.addEventListener('load', () => window.setTimeout(() => window.print(), 300));</script>
</body>
</html>
