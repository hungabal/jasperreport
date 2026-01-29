<?php
/**
 * Jasper Report Service PHP Client
 * 
 * Példa osztály a Jasper Report Service API használatához
 */

class JasperReportClient
{
    private string $baseUrl;
    private int $timeout;

    public function __construct(string $baseUrl = 'http://localhost:8080', int $timeout = 60)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeout = $timeout;
    }

    /**
     * PDF vagy Excel riport generálása JRXML sablonból
     * 
     * @param string $templatePath JRXML sablon fájl elérési útja
     * @param array $options Beállítások (format, filename, parameters, jsonData, databaseConfig)
     * @param string $outputPath Kimeneti fájl elérési útja
     * @return bool Sikeres volt-e a generálás
     */
    public function generateReport(string $templatePath, array $options, string $outputPath): bool
    {
        $url = $this->baseUrl . '/api/reports/generate';

        // Alapértelmezett beállítások
        $requestData = array_merge([
            'format' => 'PDF',
            'filename' => 'report'
        ], $options);

        // cURL inicializálás
        $ch = curl_init();

        // Multipart form-data összeállítása
        $postFields = [
            'template' => new CURLFile($templatePath, 'application/xml', basename($templatePath)),
            'request' => new CURLStringFile(
                json_encode($requestData, JSON_UNESCAPED_UNICODE),
                'request.json',
                'application/json'
            )
        ];

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => ['Accept: application/octet-stream']
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new Exception("cURL hiba: $error");
        }

        if ($httpCode !== 200) {
            $errorData = json_decode($response, true);
            $message = $errorData['message'] ?? 'Ismeretlen hiba';
            throw new Exception("API hiba ($httpCode): $message");
        }

        // Fájl mentése
        return file_put_contents($outputPath, $response) !== false;
    }

    /**
     * PHP 8.0 előtti verzióhoz kompatibilis multipart küldés
     */
    public function generateReportLegacy(string $templatePath, array $options, string $outputPath): bool
    {
        $url = $this->baseUrl . '/api/reports/generate';

        $requestData = array_merge([
            'format' => 'PDF',
            'filename' => 'report'
        ], $options);

        // Boundary generálása
        $boundary = '----' . md5(time());

        // Multipart body összeállítása
        $body = '';

        // Template fájl hozzáadása
        $body .= "--$boundary\r\n";
        $body .= "Content-Disposition: form-data; name=\"template\"; filename=\"" . basename($templatePath) . "\"\r\n";
        $body .= "Content-Type: application/xml\r\n\r\n";
        $body .= file_get_contents($templatePath) . "\r\n";

        // Request JSON hozzáadása
        $body .= "--$boundary\r\n";
        $body .= "Content-Disposition: form-data; name=\"request\"\r\n";
        $body .= "Content-Type: application/json\r\n\r\n";
        $body .= json_encode($requestData, JSON_UNESCAPED_UNICODE) . "\r\n";

        $body .= "--$boundary--\r\n";

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => [
                "Content-Type: multipart/form-data; boundary=$boundary",
                'Accept: application/octet-stream'
            ]
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new Exception("cURL hiba: $error");
        }

        if ($httpCode !== 200) {
            $errorData = json_decode($response, true);
            $message = $errorData['message'] ?? 'Ismeretlen hiba';
            throw new Exception("API hiba ($httpCode): $message");
        }

        return file_put_contents($outputPath, $response) !== false;
    }

    /**
     * Sablon validálása
     */
    public function validateTemplate(string $templatePath): array
    {
        $url = $this->baseUrl . '/api/reports/validate';

        $boundary = '----' . md5(time());

        $body = "--$boundary\r\n";
        $body .= "Content-Disposition: form-data; name=\"template\"; filename=\"" . basename($templatePath) . "\"\r\n";
        $body .= "Content-Type: application/xml\r\n\r\n";
        $body .= file_get_contents($templatePath) . "\r\n";
        $body .= "--$boundary--\r\n";

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => [
                "Content-Type: multipart/form-data; boundary=$boundary",
                'Accept: application/json'
            ]
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return json_decode($response, true);
    }

    /**
     * Sablon fordítása .jasper fájllá
     */
    public function compileTemplate(string $templatePath, string $outputPath): bool
    {
        $url = $this->baseUrl . '/api/reports/compile';

        $boundary = '----' . md5(time());

        $body = "--$boundary\r\n";
        $body .= "Content-Disposition: form-data; name=\"template\"; filename=\"" . basename($templatePath) . "\"\r\n";
        $body .= "Content-Type: application/xml\r\n\r\n";
        $body .= file_get_contents($templatePath) . "\r\n";
        $body .= "--$boundary--\r\n";

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => [
                "Content-Type: multipart/form-data; boundary=$boundary"
            ]
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return false;
        }

        return file_put_contents($outputPath, $response) !== false;
    }

    /**
     * Health check
     */
    public function healthCheck(): array
    {
        $url = $this->baseUrl . '/api/reports/health';

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        return json_decode($response, true) ?? ['status' => 'DOWN'];
    }
}


// ============================================================================
// CURLStringFile polyfill PHP 8.1 előtti verziókhoz
// ============================================================================
if (!class_exists('CURLStringFile')) {
    class CURLStringFile
    {
        public string $data;
        public string $postname;
        public string $mime;

        public function __construct(string $data, string $postname, string $mime = 'application/octet-stream')
        {
            $this->data = $data;
            $this->postname = $postname;
            $this->mime = $mime;
        }
    }
}
