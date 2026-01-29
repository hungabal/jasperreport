package com.jasper.dto;

import jakarta.validation.constraints.NotBlank;
import lombok.Data;

import java.util.List;
import java.util.Map;

@Data
public class JsonReportRequest {

    /**
     * JRXML template content as string
     */
    @NotBlank(message = "Template is required")
    private String template;

    /**
     * Output format: PDF, XLSX, XLS, CSV, HTML
     */
    @NotBlank(message = "Output format is required")
    private String outputFormat;

    /**
     * Output filename (without extension)
     */
    private String filename;

    /**
     * Report parameters
     */
    private Map<String, Object> parameters;

    /**
     * Database configuration for data source
     */
    private DatabaseConfig databaseConfig;

    /**
     * JSON data for reports using JSON data source
     */
    private List<Map<String, Object>> jsonData;
}
