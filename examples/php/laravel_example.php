<?php
/**
 * Laravel példa - Jasper Report Service használata Laravel alkalmazásból
 * 
 * Ez a példa bemutatja hogyan integrálható a Jasper Report Service
 * egy Laravel alkalmazásba HTTP Client használatával.
 */

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class JasperReportService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.jasper.url', 'http://localhost:8080');
    }

    /**
     * PDF riport generálása
     */
    public function generatePdf(string $templatePath, array $data, array $parameters = []): string
    {
        return $this->generateReport($templatePath, 'PDF', $data, $parameters);
    }

    /**
     * Excel riport generálása
     */
    public function generateExcel(string $templatePath, array $data, array $parameters = []): string
    {
        return $this->generateReport($templatePath, 'XLSX', $data, $parameters);
    }

    /**
     * Riport generálása
     */
    protected function generateReport(
        string $templatePath, 
        string $format, 
        array $data, 
        array $parameters = []
    ): string {
        $requestData = [
            'format' => $format,
            'filename' => 'report_' . now()->format('Y-m-d_His'),
            'parameters' => $parameters,
            'jsonData' => $data
        ];

        $response = Http::timeout(60)
            ->attach('template', file_get_contents($templatePath), basename($templatePath))
            ->attach('request', json_encode($requestData), 'request.json', ['Content-Type' => 'application/json'])
            ->post("{$this->baseUrl}/api/reports/generate");

        if (!$response->successful()) {
            throw new \Exception('Report generation failed: ' . $response->body());
        }

        // Ideiglenes fájlba mentés
        $extension = strtolower($format);
        $filename = 'reports/' . uniqid('report_') . '.' . $extension;
        
        Storage::put($filename, $response->body());

        return Storage::path($filename);
    }

    /**
     * Riport generálása adatbázisból
     */
    public function generateFromDatabase(
        string $templatePath,
        string $format,
        array $dbConfig,
        array $parameters = []
    ): string {
        $requestData = [
            'format' => $format,
            'filename' => 'db_report_' . now()->format('Y-m-d_His'),
            'parameters' => $parameters,
            'databaseConfig' => $dbConfig
        ];

        $response = Http::timeout(120)
            ->attach('template', file_get_contents($templatePath), basename($templatePath))
            ->attach('request', json_encode($requestData), 'request.json', ['Content-Type' => 'application/json'])
            ->post("{$this->baseUrl}/api/reports/generate");

        if (!$response->successful()) {
            throw new \Exception('Report generation failed: ' . $response->body());
        }

        $extension = strtolower($format);
        $filename = 'reports/' . uniqid('report_') . '.' . $extension;
        
        Storage::put($filename, $response->body());

        return Storage::path($filename);
    }

    /**
     * Sablon validálása
     */
    public function validateTemplate(string $templatePath): array
    {
        $response = Http::timeout(30)
            ->attach('template', file_get_contents($templatePath), basename($templatePath))
            ->post("{$this->baseUrl}/api/reports/validate");

        return $response->json();
    }

    /**
     * Health check
     */
    public function isHealthy(): bool
    {
        try {
            $response = Http::timeout(5)->get("{$this->baseUrl}/api/reports/health");
            return $response->successful() && ($response->json()['status'] ?? '') === 'UP';
        } catch (\Exception $e) {
            return false;
        }
    }
}


// ============================================================================
// Használat Controller-ben
// ============================================================================

namespace App\Http\Controllers;

use App\Services\JasperReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        protected JasperReportService $jasperService
    ) {}

    /**
     * Számla PDF generálása és letöltése
     */
    public function downloadInvoice(Request $request, int $invoiceId)
    {
        // Számla adatok lekérése az adatbázisból
        $invoice = \App\Models\Invoice::with('items')->findOrFail($invoiceId);

        // Adatok előkészítése a riporthoz
        $data = $invoice->items->map(fn($item) => [
            'name' => $item->name,
            'quantity' => (string) $item->quantity,
            'price' => (string) $item->price,
            'total' => (string) ($item->quantity * $item->price)
        ])->toArray();

        $parameters = [
            'invoiceNumber' => $invoice->number,
            'invoiceDate' => $invoice->created_at->format('Y-m-d'),
            'customerName' => $invoice->customer->name,
            'totalAmount' => (string) $invoice->total
        ];

        // PDF generálása
        $templatePath = resource_path('jasper/invoice_template.jrxml');
        $pdfPath = $this->jasperService->generatePdf($templatePath, $data, $parameters);

        // Letöltés
        return response()->download($pdfPath, "szamla_{$invoice->number}.pdf")
            ->deleteFileAfterSend(true);
    }

    /**
     * Havi riport Excel exportálása
     */
    public function exportMonthlyReport(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        
        // Adatok gyűjtése
        $data = \App\Models\Order::whereMonth('created_at', substr($month, 5, 2))
            ->whereYear('created_at', substr($month, 0, 4))
            ->get()
            ->map(fn($order) => [
                'order_number' => $order->number,
                'customer' => $order->customer_name,
                'amount' => (string) $order->total,
                'status' => $order->status,
                'date' => $order->created_at->format('Y-m-d')
            ])->toArray();

        $templatePath = resource_path('jasper/monthly_report.jrxml');
        $excelPath = $this->jasperService->generateExcel($templatePath, $data, [
            'reportMonth' => $month,
            'generatedAt' => now()->format('Y-m-d H:i:s')
        ]);

        return response()->download($excelPath, "havi_riport_{$month}.xlsx")
            ->deleteFileAfterSend(true);
    }
}


// ============================================================================
// Service Provider regisztráció (config/services.php)
// ============================================================================
/*
return [
    // ...
    'jasper' => [
        'url' => env('JASPER_SERVICE_URL', 'http://localhost:8080'),
    ],
];
*/

// ============================================================================
// .env fájl
// ============================================================================
/*
JASPER_SERVICE_URL=http://localhost:8080
*/
