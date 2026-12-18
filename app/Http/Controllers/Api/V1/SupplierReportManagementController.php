<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierReports\SupplierReportIndexRequest;
use App\Services\SupplierReportManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierReportManagementController extends Controller
{
    public function index(SupplierReportIndexRequest $request, SupplierReportManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        $report = $service->report($filters, (int) ($filters['per_page'] ?? 10));
        $rows = $report['rows'];

        return response()->json([
            'data' => collect($rows->items())->map(fn (object $row): array => $this->rowPayload($row))->values(),
            'meta' => [
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'total' => $rows->total(),
            ],
            'summary' => $report['summary'],
            'monthly' => $report['monthly'],
            'suppliers' => $report['suppliers'],
            'abilities' => ['export' => $request->user()->can('reports.export')],
        ]);
    }

    public function export(SupplierReportIndexRequest $request, SupplierReportManagementService $service): StreamedResponse
    {
        $filters = $request->validated();
        $rows = $service->exportRows($filters);
        $startDate = $filters['date_from'] ?? 'toutes-dates';
        $endDate = $filters['date_to'] ?? 'toutes-dates';

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Code fournisseur',
                'Fournisseur',
                'Devise',
                'Commandes validées',
                'Montant commandé',
                'Factures validées',
                'Montant facturé',
                'Règlements validés',
                'Montant réglé',
                'Avoirs validés',
                'Montant des avoirs',
            ], ';', '"', '\\');

            foreach ($rows as $row) {
                fputcsv($output, [
                    $this->safeCsvValue($row->supplier_code),
                    $this->safeCsvValue($row->supplier_name),
                    $row->currency,
                    $row->orders_count,
                    $row->orders_total,
                    $row->invoices_count,
                    $row->invoices_total,
                    $row->payments_count,
                    $row->payments_total,
                    $row->credits_count,
                    $row->credits_total,
                ], ';', '"', '\\');
            }

            fclose($output);
        }, "rapport-fournisseurs-{$startDate}-{$endDate}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array<string, int|float|string> */
    private function rowPayload(object $row): array
    {
        return [
            'key' => $row->supplier_id.'-'.$row->currency,
            'supplier_encrypted_id' => Crypt::encryptString((string) $row->supplier_id),
            'supplier_code' => $row->supplier_code,
            'supplier_name' => $row->supplier_name,
            'currency' => $row->currency,
            'orders_count' => (int) $row->orders_count,
            'orders_total' => (float) $row->orders_total,
            'invoices_count' => (int) $row->invoices_count,
            'invoices_total' => (float) $row->invoices_total,
            'payments_count' => (int) $row->payments_count,
            'payments_total' => (float) $row->payments_total,
            'credits_count' => (int) $row->credits_count,
            'credits_total' => (float) $row->credits_total,
        ];
    }

    private function safeCsvValue(?string $value): string
    {
        if ($value !== null && preg_match('/^[=+@\-\t\r]/u', $value) === 1) {
            return "'{$value}";
        }

        return $value ?? '';
    }
}
