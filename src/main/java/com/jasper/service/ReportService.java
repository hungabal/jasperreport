package com.jasper.service;

import com.jasper.dto.DatabaseConfig;
import com.jasper.dto.JsonReportRequest;
import com.jasper.dto.ReportRequest;
import com.jasper.dto.ReportResponse;
import com.jasper.exception.ReportGenerationException;
import lombok.RequiredArgsConstructor;
import lombok.extern.slf4j.Slf4j;
import net.sf.jasperreports.engine.*;
import net.sf.jasperreports.engine.data.JRBeanCollectionDataSource;
import net.sf.jasperreports.engine.data.JRMapCollectionDataSource;
import net.sf.jasperreports.engine.export.HtmlExporter;
import net.sf.jasperreports.engine.export.JRCsvExporter;
import net.sf.jasperreports.engine.export.ooxml.JRXlsxExporter;
import net.sf.jasperreports.engine.util.JRLoader;
import net.sf.jasperreports.engine.util.JRSaver;
import net.sf.jasperreports.export.*;
import org.springframework.stereotype.Service;
import org.springframework.web.multipart.MultipartFile;

import java.io.ByteArrayInputStream;
import java.io.ByteArrayOutputStream;
import java.io.InputStream;
import java.nio.charset.StandardCharsets;
import java.sql.Connection;
import java.sql.DriverManager;
import java.util.*;

@Slf4j
@Service
@RequiredArgsConstructor
public class ReportService {

    /**
     * Generate report from JSON request with template as string
     */
    public byte[] generateReportFromJson(JsonReportRequest request) {
        try (InputStream templateStream = new ByteArrayInputStream(
                request.getTemplate().getBytes(StandardCharsets.UTF_8))) {
            // Compile the template
            JasperReport jasperReport = JasperCompileManager.compileReport(templateStream);
            
            // Convert to ReportRequest for fillAndExport
            ReportRequest reportRequest = new ReportRequest();
            reportRequest.setFormat(request.getOutputFormat());
            reportRequest.setFilename(request.getFilename());
            reportRequest.setParameters(request.getParameters());
            reportRequest.setDatabaseConfig(request.getDatabaseConfig());
            reportRequest.setJsonData(request.getJsonData());
            
            return fillAndExport(jasperReport, reportRequest);
        } catch (Exception e) {
            log.error("Error generating report from JSON request", e);
            throw new ReportGenerationException("Failed to generate report: " + e.getMessage(), e);
        }
    }

    /**
     * Generate report from JRXML template
     */
    public byte[] generateReport(MultipartFile template, ReportRequest request) {
        try (InputStream templateStream = template.getInputStream()) {
            // Compile the template
            JasperReport jasperReport = JasperCompileManager.compileReport(templateStream);
            
            return fillAndExport(jasperReport, request);
        } catch (Exception e) {
            log.error("Error generating report", e);
            throw new ReportGenerationException("Failed to generate report: " + e.getMessage(), e);
        }
    }

    /**
     * Generate report from pre-compiled .jasper file
     */
    public byte[] generateFromCompiled(MultipartFile jasperFile, ReportRequest request) {
        try (InputStream jasperStream = jasperFile.getInputStream()) {
            JasperReport jasperReport = (JasperReport) JRLoader.loadObject(jasperStream);
            
            return fillAndExport(jasperReport, request);
        } catch (Exception e) {
            log.error("Error generating report from compiled file", e);
            throw new ReportGenerationException("Failed to generate report: " + e.getMessage(), e);
        }
    }

    /**
     * Compile JRXML template to .jasper
     */
    public byte[] compileTemplate(MultipartFile template) {
        try (InputStream templateStream = template.getInputStream();
             ByteArrayOutputStream outputStream = new ByteArrayOutputStream()) {
            
            JasperReport jasperReport = JasperCompileManager.compileReport(templateStream);
            JRSaver.saveObject(jasperReport, outputStream);
            
            return outputStream.toByteArray();
        } catch (Exception e) {
            log.error("Error compiling template", e);
            throw new ReportGenerationException("Failed to compile template: " + e.getMessage(), e);
        }
    }

    /**
     * Validate JRXML template
     */
    public ReportResponse validateTemplate(MultipartFile template) {
        List<String> errors = new ArrayList<>();
        List<String> warnings = new ArrayList<>();
        List<ReportResponse.ParameterInfo> parameters = new ArrayList<>();
        
        try (InputStream templateStream = template.getInputStream()) {
            JasperReport jasperReport = JasperCompileManager.compileReport(templateStream);
            
            // Extract parameter information
            JRParameter[] jrParameters = jasperReport.getParameters();
            for (JRParameter param : jrParameters) {
                if (!param.isSystemDefined()) {
                    parameters.add(ReportResponse.ParameterInfo.builder()
                            .name(param.getName())
                            .type(param.getValueClassName())
                            .description(param.getDescription())
                            .required(!param.isForPrompting() || param.getDefaultValueExpression() == null)
                            .defaultValue(null)
                            .build());
                }
            }
            
            return ReportResponse.builder()
                    .success(true)
                    .message("Template is valid")
                    .parameters(parameters)
                    .warnings(warnings)
                    .build();
                    
        } catch (JRException e) {
            log.error("Template validation failed", e);
            errors.add(e.getMessage());
            
            return ReportResponse.builder()
                    .success(false)
                    .message("Template validation failed")
                    .errors(errors)
                    .build();
        } catch (Exception e) {
            log.error("Unexpected error during validation", e);
            errors.add("Unexpected error: " + e.getMessage());
            
            return ReportResponse.builder()
                    .success(false)
                    .message("Validation error")
                    .errors(errors)
                    .build();
        }
    }

    private byte[] fillAndExport(JasperReport jasperReport, ReportRequest request) throws Exception {
        Map<String, Object> parameters = request.getParameters() != null ? 
                new HashMap<>(request.getParameters()) : new HashMap<>();
        
        JasperPrint jasperPrint;
        
        if (request.getDatabaseConfig() != null) {
            // Use database connection
            jasperPrint = fillWithDatabase(jasperReport, parameters, request.getDatabaseConfig());
        } else if (request.getJsonData() != null && !request.getJsonData().isEmpty()) {
            // Use JSON/Map data
            jasperPrint = fillWithMapData(jasperReport, parameters, request.getJsonData());
        } else if (request.getBeanData() != null && !request.getBeanData().isEmpty()) {
            // Use bean collection
            jasperPrint = fillWithBeanData(jasperReport, parameters, request.getBeanData());
        } else {
            // Empty data source
            jasperPrint = JasperFillManager.fillReport(jasperReport, parameters, new JREmptyDataSource());
        }
        
        return exportReport(jasperPrint, request.getFormat());
    }

    private JasperPrint fillWithDatabase(JasperReport jasperReport, Map<String, Object> parameters, 
                                          DatabaseConfig dbConfig) throws Exception {
        // Load driver
        Class.forName(dbConfig.getDriverClassName());
        
        try (Connection connection = DriverManager.getConnection(
                dbConfig.getJdbcUrl(), 
                dbConfig.getUsername(), 
                dbConfig.getPassword())) {
            
            log.info("Connected to database: {}", dbConfig.getJdbcUrl());
            return JasperFillManager.fillReport(jasperReport, parameters, connection);
        }
    }

    private JasperPrint fillWithMapData(JasperReport jasperReport, Map<String, Object> parameters,
                                         List<Map<String, Object>> data) throws JRException {
        // Convert List<Map<String, Object>> to Collection<Map<String, ?>>
        Collection<Map<String, ?>> convertedData = new ArrayList<>(data);
        JRMapCollectionDataSource dataSource = new JRMapCollectionDataSource(convertedData);
        return JasperFillManager.fillReport(jasperReport, parameters, dataSource);
    }

    private JasperPrint fillWithBeanData(JasperReport jasperReport, Map<String, Object> parameters,
                                          List<Map<String, Object>> data) throws JRException {
        JRBeanCollectionDataSource dataSource = new JRBeanCollectionDataSource(data);
        return JasperFillManager.fillReport(jasperReport, parameters, dataSource);
    }

    private byte[] exportReport(JasperPrint jasperPrint, String format) throws Exception {
        ByteArrayOutputStream outputStream = new ByteArrayOutputStream();
        
        switch (format.toUpperCase()) {
            case "PDF" -> {
                JasperExportManager.exportReportToPdfStream(jasperPrint, outputStream);
            }
            case "XLSX", "XLS" -> {
                JRXlsxExporter exporter = new JRXlsxExporter();
                exporter.setExporterInput(new SimpleExporterInput(jasperPrint));
                exporter.setExporterOutput(new SimpleOutputStreamExporterOutput(outputStream));
                
                SimpleXlsxReportConfiguration config = new SimpleXlsxReportConfiguration();
                config.setOnePagePerSheet(false);
                config.setRemoveEmptySpaceBetweenRows(true);
                config.setDetectCellType(true);
                config.setWhitePageBackground(false);
                exporter.setConfiguration(config);
                
                exporter.exportReport();
            }
            case "CSV" -> {
                JRCsvExporter exporter = new JRCsvExporter();
                exporter.setExporterInput(new SimpleExporterInput(jasperPrint));
                exporter.setExporterOutput(new SimpleWriterExporterOutput(outputStream));
                exporter.exportReport();
            }
            case "HTML" -> {
                HtmlExporter exporter = new HtmlExporter();
                exporter.setExporterInput(new SimpleExporterInput(jasperPrint));
                exporter.setExporterOutput(new SimpleHtmlExporterOutput(outputStream));
                exporter.exportReport();
            }
            default -> throw new IllegalArgumentException("Unsupported format: " + format);
        }
        
        return outputStream.toByteArray();
    }
}
