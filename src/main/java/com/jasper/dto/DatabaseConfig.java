package com.jasper.dto;

import jakarta.validation.constraints.NotBlank;
import lombok.Data;

@Data
public class DatabaseConfig {

    /**
     * Database type: postgresql, mysql, sqlserver, oracle
     */
    @NotBlank(message = "Database type is required")
    private String type;

    /**
     * Database host
     */
    @NotBlank(message = "Host is required")
    private String host;

    /**
     * Database port
     */
    private Integer port;

    /**
     * Database name
     */
    @NotBlank(message = "Database name is required")
    private String database;

    /**
     * Database username
     */
    @NotBlank(message = "Username is required")
    private String username;

    /**
     * Database password
     */
    private String password;

    /**
     * Additional connection parameters
     */
    private String additionalParams;

    /**
     * Build JDBC URL based on database type
     */
    public String getJdbcUrl() {
        int defaultPort = getDefaultPort();
        int actualPort = port != null ? port : defaultPort;
        
        String baseUrl = switch (type.toLowerCase()) {
            case "postgresql", "postgres" -> 
                String.format("jdbc:postgresql://%s:%d/%s", host, actualPort, database);
            case "mysql", "mariadb" -> 
                String.format("jdbc:mysql://%s:%d/%s", host, actualPort, database);
            case "sqlserver", "mssql" -> 
                String.format("jdbc:sqlserver://%s:%d;databaseName=%s", host, actualPort, database);
            case "oracle" -> 
                String.format("jdbc:oracle:thin:@%s:%d:%s", host, actualPort, database);
            default -> 
                throw new IllegalArgumentException("Unsupported database type: " + type);
        };
        
        if (additionalParams != null && !additionalParams.isEmpty()) {
            String separator = baseUrl.contains("?") ? "&" : "?";
            baseUrl += separator + additionalParams;
        }
        
        return baseUrl;
    }

    /**
     * Get JDBC driver class name
     */
    public String getDriverClassName() {
        return switch (type.toLowerCase()) {
            case "postgresql", "postgres" -> "org.postgresql.Driver";
            case "mysql", "mariadb" -> "com.mysql.cj.jdbc.Driver";
            case "sqlserver", "mssql" -> "com.microsoft.sqlserver.jdbc.SQLServerDriver";
            case "oracle" -> "oracle.jdbc.OracleDriver";
            default -> throw new IllegalArgumentException("Unsupported database type: " + type);
        };
    }

    private int getDefaultPort() {
        return switch (type.toLowerCase()) {
            case "postgresql", "postgres" -> 5432;
            case "mysql", "mariadb" -> 3306;
            case "sqlserver", "mssql" -> 1433;
            case "oracle" -> 1521;
            default -> 0;
        };
    }
}
