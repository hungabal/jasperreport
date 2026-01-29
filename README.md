# Jasper Report Service

REST API szolgáltatás JasperReports PDF és Excel dokumentumok generálásához.

## Funkciók

- JRXML sablonok fogadása és PDF/Excel generálás
- Előre fordított .jasper fájlok támogatása
- Adatbázis kapcsolat (PostgreSQL, MySQL, SQL Server, Oracle)
- JSON/Map adatforrás támogatás
- Sablon validáció és paraméter információk lekérdezése

## Gyors Indítás

### Docker Compose-szal

```bash
# Buildelés és indítás
docker-compose up -d --build

# Logok megtekintése
docker-compose logs -f jasper-report-service

# Leállítás
docker-compose down
```

Az alkalmazás elérhető: http://localhost:8080

## API Végpontok

### 1. Riport Generálás JRXML Sablonból

**POST** `/api/reports/generate`

Multipart form-data:
- `template`: JRXML fájl
- `request`: JSON konfiguráció

#### Példa - JSON adatokkal:

```bash
curl -X POST http://localhost:8080/api/reports/generate \
  -F "template=@templates/sample_report.jrxml" \
  -F 'request={
    "format": "PDF",
    "filename": "my_report",
    "parameters": {
      "reportTitle": "Teszt Riport"
    },
    "jsonData": [
      {"name": "Item 1", "value": "100", "description": "First item"},
      {"name": "Item 2", "value": "200", "description": "Second item"}
    ]
  };type=application/json' \
  -o my_report.pdf
```

#### Példa - Adatbázissal:

```bash
curl -X POST http://localhost:8080/api/reports/generate \
  -F "template=@templates/employee_report.jrxml" \
  -F 'request={
    "format": "XLSX",
    "filename": "employees",
    "parameters": {
      "department": "Engineering"
    },
    "databaseConfig": {
      "type": "postgresql",
      "host": "postgres",
      "port": 5432,
      "database": "jasper_db",
      "username": "jasper",
      "password": "jasper_password"
    }
  };type=application/json' \
  -o employees.xlsx
```

### 2. Sablon Fordítás

**POST** `/api/reports/compile`

```bash
curl -X POST http://localhost:8080/api/reports/compile \
  -F "template=@templates/sample_report.jrxml" \
  -o compiled_report.jasper
```

### 3. Sablon Validáció

**POST** `/api/reports/validate`

```bash
curl -X POST http://localhost:8080/api/reports/validate \
  -F "template=@templates/sample_report.jrxml"
```

Válasz:
```json
{
  "success": true,
  "message": "Template is valid",
  "parameters": [
    {
      "name": "reportTitle",
      "type": "java.lang.String",
      "required": false
    }
  ]
}
```

### 4. Health Check

**GET** `/api/reports/health`

```bash
curl http://localhost:8080/api/reports/health
```

## Request Struktúra

### ReportRequest

```json
{
  "format": "PDF",           // PDF, XLSX, XLS, CSV, HTML
  "filename": "report",      // Fájlnév (kiterjesztés nélkül)
  "parameters": {            // Sablon paraméterek
    "param1": "value1"
  },
  "databaseConfig": {        // Opcionális: DB kapcsolat
    "type": "postgresql",    // postgresql, mysql, sqlserver, oracle
    "host": "localhost",
    "port": 5432,
    "database": "mydb",
    "username": "user",
    "password": "pass",
    "additionalParams": "ssl=true"
  },
  "jsonData": [              // Opcionális: JSON adatok
    {"field1": "value1"}
  ]
}
```

## Támogatott Adatbázisok

| Típus | Port | Driver |
|-------|------|--------|
| postgresql | 5432 | org.postgresql.Driver |
| mysql | 3306 | com.mysql.cj.jdbc.Driver |
| sqlserver | 1433 | com.microsoft.sqlserver.jdbc.SQLServerDriver |
| oracle | 1521 | oracle.jdbc.OracleDriver |

## Fejlesztés

### Lokális futtatás

```bash
# Maven build
mvn clean package

# Futtatás
java -jar target/jasper-report-service-1.0.0.jar
```

### Csak az alkalmazás buildelése

```bash
docker-compose build jasper-report-service
```

## Projekt Struktúra

```
jasper/
├── src/main/java/com/jasper/
│   ├── JasperReportServiceApplication.java
│   ├── controller/
│   │   └── ReportController.java
│   ├── service/
│   │   └── ReportService.java
│   ├── dto/
│   │   ├── ReportRequest.java
│   │   ├── ReportResponse.java
│   │   └── DatabaseConfig.java
│   ├── exception/
│   │   ├── ReportGenerationException.java
│   │   └── GlobalExceptionHandler.java
│   └── config/
│       └── WebConfig.java
├── src/main/resources/
│   └── application.yml
├── templates/              # Minta sablonok
├── init-db/               # DB inicializáló scriptek
├── Dockerfile
├── docker-compose.yml
└── pom.xml
```

## Környezeti Változók

| Változó | Leírás | Alapértelmezett |
|---------|--------|-----------------|
| JAVA_OPTS | JVM beállítások | -Xmx512m -Xms256m |
| TZ | Időzóna | Europe/Budapest |

## Hibaelhárítás

### Betűtípus problémák PDF-ben

Az Alpine image-ben telepítve vannak a DejaVu és Liberation betűtípusok. Ha más betűtípusra van szükség, add hozzá a Dockerfile-hoz:

```dockerfile
RUN apk add --no-cache ttf-your-font-package
```

### Memória problémák

Növeld a JAVA_OPTS értékét a docker-compose.yml-ben:

```yaml
environment:
  - JAVA_OPTS=-Xmx1g -Xms512m
```

## JasperReports Verzió Frissítése

Ha új JasperReports verzió jelenik meg, a következő lépésekkel frissítheted:

### 1. Aktuális verzió ellenőrzése

A jelenlegi verzió a `pom.xml` fájlban található:

```xml
<properties>
    <jasperreports.version>7.0.3</jasperreports.version>
</properties>
```

### 2. Elérhető verziók keresése

Látogasd meg a Maven Central-t az új verziókért:
- **JasperReports**: https://mvnrepository.com/artifact/net.sf.jasperreports/jasperreports

### 3. Verzió frissítése

Szerkeszd a `pom.xml` fájlt és cseréld ki a verziószámot:

```xml
<properties>
    <jasperreports.version>7.0.4</jasperreports.version>  <!-- Új verzió -->
</properties>
```

### 4. Újrabuildelés

```bash
# Docker Compose-szal
docker-compose down
docker-compose up -d --build

# Vagy csak az alkalmazás újrabuildelése
docker-compose build --no-cache jasper-report-service
docker-compose up -d jasper-report-service
```

### 5. Tesztelés

```bash
# Health check
curl http://localhost:8080/api/reports/health

# Sablon validáció tesztelése
curl -X POST http://localhost:8080/api/reports/validate \
  -F "template=@templates/sample_report.jrxml"
```

### Fontos megjegyzések

- **Visszafelé kompatibilitás**: A JasperReports általában visszafelé kompatibilis, de érdemes a [Release Notes](https://community.jaspersoft.com/project/jasperreports-library)-t elolvasni.
- **iText verzió**: A PDF export az iText 2.1.7-et használja, ami a JasperReports-tal kompatibilis verzió. Ezt NE frissítsd, mert az újabb iText verziók (5.x+) más licenccel és API-val rendelkeznek.
- **JRXML kompatibilitás**: Ha a JasperReports major verziót vált (pl. 6.x → 7.x), előfordulhat hogy a JRXML sablonokat is módosítani kell.
