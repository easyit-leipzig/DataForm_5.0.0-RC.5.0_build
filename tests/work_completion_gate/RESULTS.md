# WORK-Abschluss-Gate 5.0.0-RC.5.build.0122

- WORK abgeschlossen: **NEIN**
- Bestanden: **132**
- Fehlgeschlagen: **0**
- Blockiert: **5**

| Status | Prüfung | Detail |
|---|---|---|
| PASS | Datei vorhanden: INSTALLATION.md |  |
| PASS | Datei vorhanden: UPGRADE.md |  |
| PASS | Datei vorhanden: ROLLBACK.md |  |
| PASS | Datei vorhanden: PRODUCTION_CONFIGURATION.md |  |
| PASS | Datei vorhanden: XAMPP_TARGET_TEST.md |  |
| PASS | Datei vorhanden: XAMPP_ACCEPTANCE_PROTOCOL.md |  |
| PASS | Datei vorhanden: .env.target.example |  |
| PASS | Datei vorhanden: tests/database_preflight/run.php |  |
| PASS | Datei vorhanden: tests/database_acceptance/run.php |  |
| PASS | Datei vorhanden: tests/browser_smoke/run.sh |  |
| PASS | Datei vorhanden: tests/target_environment/run.php |  |
| PASS | Datei vorhanden: tests/database_acceptance/full_run.php |  |
| PASS | Datei vorhanden: tests/database_acceptance_status/run.php |  |
| PASS | Datei vorhanden: tests/evidence_seal/run.php |  |
| PASS | Datei vorhanden: tests/reproducible_build/run.php |  |
| PASS | Datei vorhanden: tests/installation_compare/run.php |  |
| PASS | Datei vorhanden: tests/build_metadata/run.php |  |
| PASS | Datei vorhanden: tests/configuration_consistency/run.php |  |
| PASS | Datei vorhanden: tests/release_inventory/run.php |  |
| PASS | Datei vorhanden: tests/release_notes_consistency/run.php |  |
| PASS | Datei vorhanden: tests/result_freshness/run.php |  |
| PASS | Datei vorhanden: tests/package_manifest_validation/run.php |  |
| PASS | Datei vorhanden: tests/active_documentation_index/run.php |  |
| PASS | Datei vorhanden: tests/active_documentation_integrity/run.php |  |
| PASS | Datei vorhanden: tests/build_provenance/run.php |  |
| PASS | Datei vorhanden: tests/distribution_hygiene/run.php |  |
| PASS | Datei vorhanden: tests/environment_template_safety/run.php |  |
| PASS | Datei vorhanden: tests/web_exposure_safety/run.php |  |
| PASS | Datei vorhanden: tests/http_security_headers/run.php |  |
| PASS | Datei vorhanden: tests/session_cookie_policy/run.php |  |
| PASS | Datei vorhanden: tests/session_integrity_policy/run.php |  |
| PASS | Datei vorhanden: tests/session_network_binding/run.php |  |
| PASS | Datei vorhanden: tests/error_disclosure_policy/run.php |  |
| PASS | Datei vorhanden: tests/request_security_policy/run.php |  |
| PASS | Datei vorhanden: tests/content_encoding_policy/run.php |  |
| PASS | Datei vorhanden: tests/content_type_policy/run.php |  |
| PASS | Datei vorhanden: tests/host_header_policy/run.php |  |
| PASS | Datei vorhanden: tests/trusted_host_resolver/run.php |  |
| PASS | Datei vorhanden: tests/cors_policy/run.php |  |
| PASS | Datei vorhanden: tests/search_engine_policy/run.php |  |
| PASS | Datei vorhanden: tests/request_path_policy/run.php |  |
| PASS | Datei vorhanden: tests/request_query_policy/run.php |  |
| PASS | Datei vorhanden: tests/request_header_policy/run.php |  |
| PASS | Datei vorhanden: tests/request_framing_policy/run.php |  |
| PASS | Datei vorhanden: tests/method_override_policy/run.php |  |
| PASS | Datei vorhanden: tests/via_header_policy/run.php |  |
| PASS | Datei vorhanden: tests/forwarded_header_policy/run.php |  |
| PASS | Datei vorhanden: tests/proxy_header_policy/run.php |  |
| PASS | Datei vorhanden: tests/cookie_header_policy/run.php |  |
| PASS | Datei vorhanden: tests/origin_referer_policy/run.php |  |
| PASS | Datei vorhanden: tests/request_protocol_policy/run.php |  |
| PASS | Datei vorhanden: tests/client_address_resolver/run.php |  |
| PASS | Datei vorhanden: tests/expect_header_policy/run.php |  |
| PASS | Datei vorhanden: tests/trailer_header_policy/run.php |  |
| PASS | Datei vorhanden: tests/connection_header_policy/run.php |  |
| PASS | Datei vorhanden: tests/content_digest_policy/run.php |  |
| PASS | Datei vorhanden: tests/conditional_request_policy/run.php |  |
| PASS | Datei vorhanden: tests/transaction_manager/run.php |  |
| PASS | Datei vorhanden: tests/database_query_policy/run.php |  |
| PASS | Datei vorhanden: tests/database_schema_policy/run.php |  |
| PASS | Datei vorhanden: tests/database_migration_policy/run.php |  |
| PASS | Zielumgebungsprotokoll lesbar |  |
| PASS | Systemvoraussetzungen | [OK] Zusammenfassung vorhanden [OK] Mindestens 20 Systemprüfungen [OK] ext-zip wird geprüft [OK] pdo_mysql wird geprüft [OK] fileinfo wird geprüft [OK] PowerShell-ZIP-Fallback vorhanden [OK] Batch startet PowerShell-Fallback [OK] Sta... |
| PASS | Produktionskonfiguration | [PASS] PHP-Erweiterung json [PASS] PHP-Erweiterung session [PASS] PHP-Erweiterung pdo [PASS] PHP-Erweiterung fileinfo [BLOCKED] PHP-Erweiterung mbstring: In der Zielumgebung aktivieren. [BLOCKED] PHP-Erweiterung pdo_mysql: Für MySQL/Mar... |
| BLOCKED | Datenbankabnahme-Vorbereitung | [PASS] database/releases/phase19/clean_schema.sql [PASS] database/releases/phase19/demo_data.sql [PASS] database/releases/phase19/rc4_baseline.sql [PASS] database/releases/phase19/upgrade_rc4_to_rc5.sql [PASS] database/releases/phase19/r... |
| BLOCKED | Datenbank-Preflight | [PASS] PHP-Version: 8.4.16 [PASS] PDO: geladen [BLOCKED] PDO MySQL: fehlt [BLOCKED] Datenbankverbindung: pdo_mysql fehlt; Verbindung nicht geprüft. |
| PASS | Browser-Smoke-Test | {"status": "passed", "passed": 4, "total": 4, "results": [{"path": "/", "ok": true, "status": 200, "bytes": 799}, {"path": "/install/", "ok": true, "status": 200, "bytes": 1533}, {"path": "/login", "ok": true, "status": 200, "bytes": 902... |
| PASS | Freigabe-/Nachweiskette | {"status":"passed","passed":51,"total":51} |
| PASS | Paketintegrität | {"status":"passed","passed":9,"total":9,"files":867,"manifest_sha256":"c5a419e5f4ff5e4523054ae0f8cc251fee110f3db01a648ccf2e5b92e6c99926"} |
| BLOCKED | Neuinstallation, Upgrade und Rollback | pdo_mysql fehlt. Zieltest nicht ausgeführt. |
| PASS | Database-Migration-Policy | 14/14 |
| PASS | Database-Query-Policy | 12/12 |
| PASS | Accept-Charset-Richtlinie | 13/13 |
| PASS | Content-Digest-Richtlinie | 12/12 |
| PASS | Conditional-Request-Richtlinie | 12/12 |
| PASS | Connection-Header-Richtlinie | 12/12 |
| PASS | Trailer-Header-Richtlinie | 10/10 |
| PASS | Range-Header-Richtlinie | 12/12 |
| PASS | Expect-Header-Richtlinie | 12/12 |
| PASS | Client-Address-Resolver | 12/12 |
| PASS | HTTP-Protokoll-/Request-Target-Richtlinie | 12/12 |
| PASS | Origin-/Referer-Richtlinie | 12/12 |
| PASS | Request-Framing-Richtlinie | gültig |
| PASS | Via-Header-Richtlinie | 12/12 |
| PASS | Forwarded-Header-Richtlinie | 12/12 |
| PASS | Proxy-Header-Richtlinie | Proxy-Header sicher validiert. |
| PASS | HTTP-Methodenüberschreibungs-Richtlinie | 11/11 |
| PASS | Authorization-Header-Richtlinie | 12/12 |
| PASS | Cookie-Header-Richtlinie | 11/11 |
| PASS | Request-Header-Richtlinie | 11/11 |
| PASS | Request-Query-Richtlinie | 13/13 |
| PASS | Request-Path-Richtlinie | 12/12 |
| PASS | Suchmaschinenrichtlinie | 10 Prüfungen bestanden |
| PASS | CORS-Richtlinie | 12/12 |
| PASS | Trusted-Host-Resolver | Resolver ist gültig. |
| PASS | Host-Header-Richtlinie | 12 Prüfungen bestanden |
| PASS | Content-Type-Richtlinie | 12/12 |
| PASS | HTTP-Anfragesicherheitsrichtlinie | 12 Prüfungen bestanden |
| PASS | Fehleroffenlegungsrichtlinie | Produktive Fehlerausgabe und Log-Redaktion geprüft. |
| PASS | Nachweissiegel an Build gebunden | 8a0d38860b22c8d0328d804f8ce6ca0f7a292cc572d325f67b18185824e83dc1 |
| BLOCKED | Verifizierte Datenbankabnahme | BLOCKED |
| PASS | Request-ID-Richtlinie | 9/9 |
| PASS | Browser-Isolationsrichtlinie | 12 Prüfungen bestanden |
| PASS | Accept-Header-Richtlinie | 12/12 |
| PASS | Fetch-Metadata-Richtlinie | 12/12 |
| PASS | Reproduzierbarkeitsprüfung | 9aceb01b223ab6e13a6d9521bc99c659cf8004cad854fd804132b3409c842df1 |
| PASS | Log-Sicherheitsrichtlinie | 10 Prüfungen bestanden |
| PASS | Konfiguration konsistent | Aktive Build- und Konfigurationsmetadaten stimmen überein. |
| PASS | Build-Metadaten konsistent | passed |
| PASS | Release-Notes konsistent | 5 Prüfungen bestanden |
| PASS | Prüfergebnisse aktuell | 7 aktuell |
| PASS | Release-Inventar vollständig | 4618818e2cc219917c47ef3a135b7a6ad7708d167af87ce8e3d16ab85d9bbfef |
| PASS | Distributionsartefakt vorbereitet | dev_DataForm_5.0.0-RC.5.build.0122 |
| BLOCKED | Installationsvergleich | BLOCKED |
| PASS | Aktiver Dokumentationsindex | 8 Prüfungen bestanden |
| PASS | Integrität aktiver Dokumente | 9 Prüfungen bestanden |
| PASS | Build-Provenienz gültig | 8 Prüfungen bestanden |
| PASS | Umgebungsvorlagen sicher | 10 Prüfungen bestanden |
| PASS | HTTPS-Bereitstellungsrichtlinie | 12 Prüfungen bestanden |
| PASS | Session-Cookie-Richtlinie | 12 Prüfungen bestanden |
| PASS | Distributionshygiene | 1122 Dateien geprüft |
| PASS | Quellbaum strukturell sicher | 1135 Dateien geprüft |
| PASS | Web-Exposition sicher | 18 Prüfungen bestanden |
| PASS | HTTP-Sicherheitsheader | 11 Prüfungen bestanden |
| PASS | Paketmanifest gültig | 7 Prüfungen bestanden |
| PASS | Response-Cache-Richtlinie | 12 Prüfungen bestanden |
| PASS | Accept-Encoding-Richtlinie | 12/12 |
| PASS | Accept-Language-Richtlinie | Headerprüfung bestanden. |
| PASS | Datenbankverbindungs-Richtlinie | 14/14 |
| PASS | Database-Parameter-Policy | 14/14 |
| PASS | Database-Result-Policy | 14/14 |
| PASS | Session-Netzwerkbindung | 12 Prüfungen bestanden |
| PASS | Session-Integritätsrichtlinie | 10 Prüfungen bestanden |
| PASS | TransactionManager | 11/11 |
| PASS | Database-Identifier-Policy | Datenbankbezeichner sind validiert. |
| PASS | Database-Pagination-Policy | 14/14 |
| PASS | Database-Schema-Policy | 14/14 |
