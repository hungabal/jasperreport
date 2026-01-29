package com.jasper.dto;

import jakarta.validation.constraints.NotBlank;
import lombok.Data;

import java.util.List;
import java.util.Map;

@Data
public class ReportRequest {

    /**
     * Output format: PDF, XLSX, XLS, CSV, HTML
     */
    @NotBlank(message = "Format is required")
    private String format;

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

    /**
     * Bean collection data for reports
     */
    private List<Map<String, Object>> beanData;
}
