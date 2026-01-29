<?php
/**
 * Egyszerű példa - PDF generálás cURL-lel
 * 
 * Ez a legegyszerűbb módja a Jasper Report Service használatának PHP-ból.
 * Nem igényel külső osztályt, csak a cURL kiterjesztést.
 */

// Beállítások
$jasperUrl = 'http://localhost:8080/api/reports/generate';
$templatePath = __DIR__ . '/../../templates/sample_report.jrxml';
$outputPath = __DIR__ . '/output/simple_report.pdf';

// Kimeneti könyvtár létrehozása
if (!is_dir(dirname($outputPath))) {
    mkdir(dirname($outputPath), 0755, true);
}

// Request adatok
$requestData = [
    'format' => 'PDF',
    'filename' => 'simple_report',
    'parameters' => [
        'reportTitle' => 'Egyszerű Példa Riport'
    ],
    'jsonData' => [
        ['name' => 'Alma', 'value' => '500', 'description' => 'Piros alma'],
        ['name' => 'Körte', 'value' => '350', 'description' => 'Zöld körte'],
        ['name' => 'Szilva', 'value' => '200', 'description' => 'Kék szilva']
    ]
];

// Multipart boundary
$boundary = '----WebKitFormBoundary' . md5(time());

// Multipart body összeállítása
$body = '';

// 1. Template fájl
$body .= "--$boundary\r\n";
$body .= "Content-Disposition: form-data; name=\"template\"; filename=\"sample_report.jrxml\"\r\n";
$body .= "Content-Type: application/xml\r\n\r\n";
$body .= file_get_contents($templatePath) . "\r\n";

// 2. Request JSON
$body .= "--$boundary\r\n";
$body .= "Content-Disposition: form-data; name=\"request\"\r\n";
$body .= "Content-Type: application/json\r\n\r\n";
$body .= json_encode($requestData, JSON_UNESCAPED_UNICODE) . "\r\n";

$body .= "--$boundary--\r\n";

// cURL kérés
$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL => $jasperUrl,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 60,
    CURLOPT_HTTPHEADER => [
        "Content-Type: multipart/form-data; boundary=$boundary",
        'Accept: application/pdf'
    ]
]);

echo "PDF generálás folyamatban...\n";

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

curl_close($ch);

// Eredmény kezelése
if ($error) {
    die("cURL hiba: $error\n");
}

if ($httpCode !== 200) {
    $errorData = json_decode($response, true);
    die("Hiba ($httpCode): " . ($errorData['message'] ?? $response) . "\n");
}

// PDF mentése
if (file_put_contents($outputPath, $response)) {
    echo "✓ PDF sikeresen létrehozva!\n";
    echo "  Fájl: $outputPath\n";
    echo "  Méret: " . number_format(filesize($outputPath)) . " bytes\n";
} else {
    echo "✗ Hiba a fájl mentésekor\n";
}
