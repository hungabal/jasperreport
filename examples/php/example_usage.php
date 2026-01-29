<?php
/**
 * Jasper Report Service - PHP Használati Példák
 */

require_once __DIR__ . '/JasperReportClient.php';

// Jasper Report Service URL (Docker Compose esetén)
$jasperUrl = 'http://localhost:8080';

// Kliens létrehozása
$client = new JasperReportClient($jasperUrl);

// ============================================================================
// 1. PÉLDA: Health Check
// ============================================================================
echo "=== Health Check ===\n";
try {
    $health = $client->healthCheck();
    echo "Státusz: " . $health['status'] . "\n";
    echo "Szolgáltatás: " . ($health['service'] ?? 'N/A') . "\n\n";
} catch (Exception $e) {
    echo "Hiba: " . $e->getMessage() . "\n\n";
}


// ============================================================================
// 2. PÉLDA: PDF generálás JSON adatokkal
// ============================================================================
echo "=== PDF Generálás JSON Adatokkal ===\n";
try {
    $templatePath = __DIR__ . '/../../templates/sample_report.jrxml';
    $outputPath = __DIR__ . '/output/riport.pdf';
    
    // Könyvtár létrehozása ha nem létezik
    if (!is_dir(dirname($outputPath))) {
        mkdir(dirname($outputPath), 0755, true);
    }

    $options = [
        'format' => 'PDF',
        'filename' => 'teszt_riport',
        'parameters' => [
            'reportTitle' => 'Teszt Riport - ' . date('Y-m-d')
        ],
        'jsonData' => [
            ['name' => 'Termék A', 'value' => '15000', 'description' => 'Első termék'],
            ['name' => 'Termék B', 'value' => '22500', 'description' => 'Második termék'],
            ['name' => 'Termék C', 'value' => '8900', 'description' => 'Harmadik termék']
        ]
    ];

    $success = $client->generateReportLegacy($templatePath, $options, $outputPath);
    
    if ($success) {
        echo "PDF sikeresen létrehozva: $outputPath\n";
        echo "Fájl méret: " . filesize($outputPath) . " bytes\n\n";
    }
} catch (Exception $e) {
    echo "Hiba: " . $e->getMessage() . "\n\n";
}


// ============================================================================
// 3. PÉLDA: Excel generálás JSON adatokkal
// ============================================================================
echo "=== Excel Generálás ===\n";
try {
    $templatePath = __DIR__ . '/../../templates/sample_report.jrxml';
    $outputPath = __DIR__ . '/output/riport.xlsx';

    $options = [
        'format' => 'XLSX',
        'filename' => 'excel_riport',
        'parameters' => [
            'reportTitle' => 'Excel Export'
        ],
        'jsonData' => [
            ['name' => 'Elem 1', 'value' => '100', 'description' => 'Leírás 1'],
            ['name' => 'Elem 2', 'value' => '200', 'description' => 'Leírás 2']
        ]
    ];

    $success = $client->generateReportLegacy($templatePath, $options, $outputPath);
    
    if ($success) {
        echo "Excel sikeresen létrehozva: $outputPath\n\n";
    }
} catch (Exception $e) {
    echo "Hiba: " . $e->getMessage() . "\n\n";
}


// ============================================================================
// 4. PÉLDA: Riport generálás adatbázisból
// ============================================================================
echo "=== Riport Generálás Adatbázisból ===\n";
try {
    $templatePath = __DIR__ . '/../../templates/employee_report.jrxml';
    $outputPath = __DIR__ . '/output/employees.pdf';

    $options = [
        'format' => 'PDF',
        'filename' => 'alkalmazottak',
        'parameters' => [
            'department' => null  // Összes részleg
        ],
        'databaseConfig' => [
            'type' => 'postgresql',
            'host' => 'localhost',  // vagy 'postgres' Docker hálózaton belül
            'port' => 5432,
            'database' => 'jasper_db',
            'username' => 'jasper',
            'password' => 'jasper_password'
        ]
    ];

    $success = $client->generateReportLegacy($templatePath, $options, $outputPath);
    
    if ($success) {
        echo "Riport sikeresen létrehozva: $outputPath\n\n";
    }
} catch (Exception $e) {
    echo "Hiba: " . $e->getMessage() . "\n\n";
}


// ============================================================================
// 5. PÉLDA: Sablon validálás
// ============================================================================
echo "=== Sablon Validálás ===\n";
try {
    $templatePath = __DIR__ . '/../../templates/sample_report.jrxml';
    
    $result = $client->validateTemplate($templatePath);
    
    echo "Érvényes: " . ($result['success'] ? 'Igen' : 'Nem') . "\n";
    echo "Üzenet: " . ($result['message'] ?? 'N/A') . "\n";
    
    if (!empty($result['parameters'])) {
        echo "Paraméterek:\n";
        foreach ($result['parameters'] as $param) {
            echo "  - {$param['name']} ({$param['type']})\n";
        }
    }
    echo "\n";
} catch (Exception $e) {
    echo "Hiba: " . $e->getMessage() . "\n\n";
}


// ============================================================================
// 6. PÉLDA: Sablon fordítás
// ============================================================================
echo "=== Sablon Fordítás ===\n";
try {
    $templatePath = __DIR__ . '/../../templates/sample_report.jrxml';
    $outputPath = __DIR__ . '/output/sample_report.jasper';

    $success = $client->compileTemplate($templatePath, $outputPath);
    
    if ($success) {
        echo "Sablon sikeresen lefordítva: $outputPath\n";
        echo "Fájl méret: " . filesize($outputPath) . " bytes\n\n";
    }
} catch (Exception $e) {
    echo "Hiba: " . $e->getMessage() . "\n\n";
}

echo "=== Minden példa lefutott ===\n";
