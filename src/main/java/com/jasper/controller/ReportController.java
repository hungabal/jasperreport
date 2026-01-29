package com.jasper.controller;

import com.jasper.dto.JsonReportRequest;
import com.jasper.dto.ReportRequest;
import com.jasper.dto.ReportResponse;
import com.jasper.service.ReportService;
import jakarta.validation.Valid;
import lombok.RequiredArgsConstructor;
import lombok.extern.slf4j.Slf4j;
import org.springframework.http.HttpHeaders;
import org.springframework.http.MediaType;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.*;
import org.springframework.web.multipart.MultipartFile;

import java.util.LinkedHashMap;
import java.util.Map;

@Slf4j
@RestController
@RequestMapping("/api/reports")
@RequiredArgsConstructor
public class ReportController {

    private final ReportService reportService;

    /**
     * Generate report from JSON request (template as string)
     */
    @PostMapping(value = "/generate", consumes = MediaType.APPLICATION_JSON_VALUE)
    public ResponseEntity<byte[]> generateReportFromJson(
            @RequestBody @Valid JsonReportRequest request) {
        
        log.info("Generating report from JSON: format={}", request.getOutputFormat());
        
        byte[] reportBytes = reportService.generateReportFromJson(request);
        
        String filename = request.getFilename() != null ? 
                request.getFilename() : "report";
        
        HttpHeaders headers = new HttpHeaders();
        headers.setContentType(getMediaType(request.getOutputFormat()));
        headers.setContentDispositionFormData("attachment", 
                filename + "." + request.getOutputFormat().toLowerCase());
        
        return ResponseEntity.ok()
                .headers(headers)
                .body(reportBytes);
    }

    /**
     * Generate report from uploaded JRXML template with JSON data (multipart)
     */
    @PostMapping(value = "/generate", consumes = MediaType.MULTIPART_FORM_DATA_VALUE)
    public ResponseEntity<byte[]> generateReport(
            @RequestPart("template") MultipartFile template,
            @RequestPart("request") @Valid ReportRequest request) {
        
        log.info("Generating report: format={}, hasDbConfig={}", 
                request.getFormat(), request.getDatabaseConfig() != null);
        
        byte[] reportBytes = reportService.generateReport(template, request);
        
        String filename = request.getFilename() != null ? 
                request.getFilename() : "report";
        
        HttpHeaders headers = new HttpHeaders();
        headers.setContentType(getMediaType(request.getFormat()));
        headers.setContentDispositionFormData("attachment", 
                filename + "." + request.getFormat().toLowerCase());
        
        return ResponseEntity.ok()
                .headers(headers)
                .body(reportBytes);
    }

    /**
     * Generate report from pre-compiled .jasper file
     */
    @PostMapping("/generate-compiled")
    public ResponseEntity<byte[]> generateFromCompiled(
            @RequestPart("jasper") MultipartFile jasperFile,
            @RequestPart("request") @Valid ReportRequest request) {
        
        log.info("Generating report from compiled jasper file");
        
        byte[] reportBytes = reportService.generateFromCompiled(jasperFile, request);
        
        String filename = request.getFilename() != null ? 
                request.getFilename() : "report";
        
        HttpHeaders headers = new HttpHeaders();
        headers.setContentType(getMediaType(request.getFormat()));
        headers.setContentDispositionFormData("attachment", 
                filename + "." + request.getFormat().toLowerCase());
        
        return ResponseEntity.ok()
                .headers(headers)
                .body(reportBytes);
    }

    /**
     * Compile JRXML template to .jasper file
     */
    @PostMapping("/compile")
    public ResponseEntity<byte[]> compileTemplate(
            @RequestPart("template") MultipartFile template) {
        
        log.info("Compiling template: {}", template.getOriginalFilename());
        
        byte[] compiledBytes = reportService.compileTemplate(template);
        
        String filename = template.getOriginalFilename();
        if (filename != null && filename.endsWith(".jrxml")) {
            filename = filename.replace(".jrxml", ".jasper");
        } else {
            filename = "compiled.jasper";
        }
        
        HttpHeaders headers = new HttpHeaders();
        headers.setContentType(MediaType.APPLICATION_OCTET_STREAM);
        headers.setContentDispositionFormData("attachment", filename);
        
        return ResponseEntity.ok()
                .headers(headers)
                .body(compiledBytes);
    }

    /**
     * Validate JRXML template
     */
    @PostMapping("/validate")
    public ResponseEntity<ReportResponse> validateTemplate(
            @RequestPart("template") MultipartFile template) {
        
        log.info("Validating template: {}", template.getOriginalFilename());
        
        ReportResponse response = reportService.validateTemplate(template);
        
        return ResponseEntity.ok(response);
    }

    /**
     * Health check endpoint
     */
    @GetMapping("/health")
    public ResponseEntity<Map<String, String>> health() {
        return ResponseEntity.ok(Map.of(
                "status", "UP",
                "service", "Jasper Report Service"
        ));
    }

    /**
     * API info endpoint
     */
    @GetMapping(produces = MediaType.APPLICATION_JSON_VALUE)
    public ResponseEntity<Map<String, Object>> apiInfo() {
        Map<String, Object> info = new LinkedHashMap<>();
        info.put("service", "Jasper Report Service");
        info.put("version", "1.0.0");
        info.put("description", "REST API for generating JasperReports PDF and Excel documents");
        
        Map<String, String> endpoints = new LinkedHashMap<>();
        endpoints.put("POST /api/reports/generate", "Generate report from JRXML template");
        endpoints.put("POST /api/reports/generate-compiled", "Generate report from compiled .jasper file");
        endpoints.put("POST /api/reports/compile", "Compile JRXML to .jasper file");
        endpoints.put("POST /api/reports/validate", "Validate JRXML template");
        endpoints.put("GET /api/reports/health", "Health check");
        info.put("endpoints", endpoints);
        
        Map<String, String> supportedFormats = new LinkedHashMap<>();
        supportedFormats.put("PDF", "application/pdf");
        supportedFormats.put("XLSX", "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
        supportedFormats.put("CSV", "text/csv");
        supportedFormats.put("HTML", "text/html");
        info.put("supportedFormats", supportedFormats);
        
        Map<String, String> supportedDatabases = new LinkedHashMap<>();
        supportedDatabases.put("postgresql", "PostgreSQL (port 5432)");
        supportedDatabases.put("mysql", "MySQL/MariaDB (port 3306)");
        supportedDatabases.put("sqlserver", "Microsoft SQL Server (port 1433)");
        supportedDatabases.put("oracle", "Oracle (port 1521)");
        info.put("supportedDatabases", supportedDatabases);
        
        return ResponseEntity.ok(info);
    }

    private MediaType getMediaType(String format) {
        return switch (format.toUpperCase()) {
            case "PDF" -> MediaType.APPLICATION_PDF;
            case "XLSX", "XLS" -> MediaType.parseMediaType(
                    "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
            case "CSV" -> MediaType.parseMediaType("text/csv");
            case "HTML" -> MediaType.TEXT_HTML;
            default -> MediaType.APPLICATION_OCTET_STREAM;
        };
    }
}
