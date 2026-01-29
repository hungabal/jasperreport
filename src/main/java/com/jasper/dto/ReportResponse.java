package com.jasper.dto;

import lombok.Builder;
import lombok.Data;

import java.util.List;

@Data
@Builder
public class ReportResponse {

    private boolean success;
    private String message;
    private List<String> errors;
    private List<String> warnings;
    private List<ParameterInfo> parameters;

    @Data
    @Builder
    public static class ParameterInfo {
        private String name;
        private String type;
        private String description;
        private boolean required;
        private Object defaultValue;
    }
}
