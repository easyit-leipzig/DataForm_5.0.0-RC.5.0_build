# DEV-Kandidatentest RC.5.build.0044

- Status: **FAILED**
- Bestanden: **17 von 18**
- Datenbank-Lauf: nicht ausgeführt; dafür ist eine konfigurierte isolierte MySQL/MariaDB-Testdatenbank erforderlich.

| Status | Prüfung | Detail |
|---|---|---|
| PASS | required-index-php | index.php vorhanden |
| PASS | required-autoload-php | autoload.php vorhanden |
| PASS | required-config-version-php | config/version.php vorhanden |
| PASS | required-BUILD_STATUS-md | BUILD_STATUS.md vorhanden |
| PASS | required-database-migrations-migrate-php | database/migrations/migrate.php vorhanden |
| PASS | required-tests-migration-run-php | tests/migration/run.php vorhanden |
| PASS | required-tests-sync_evidence_chain-run-php | tests/sync_evidence_chain/run.php vorhanden |
| PASS | required-tests-package_integrity-run-php | tests/package_integrity/run.php vorhanden |
| PASS | migration-count | 21 PHP-Migrationen gefunden |
| PASS | release-persistence-migration | Persistenzmigration vorhanden |
| PASS | four-eyes-migration | Vier-Augen-Migration vorhanden |
| FAIL | version-consistency | {"product":"DataForm","version":"5.0.0-RC.5.build.0122","channel":"work-build","build":121,"baseline":"5.0.0-RC.5.1.7","released_at":"2026-08-03","revision":"RC.5.build.0122","build_date":"2026-08-03","status":"WORK-BUILD","phase":121} |
| PASS | work-channel | WORK-Kanal ohne Repository-Freigabe |
| PASS | documentation-installation-md | INSTALLATION.md vorhanden |
| PASS | documentation-upgrade-md | UPGRADE.md vorhanden |
| PASS | documentation-rollback-md | ROLLBACK.md vorhanden |
| PASS | documentation-dev-candidate-acceptance-md | DEV_CANDIDATE_ACCEPTANCE.md vorhanden |
| PASS | clean-runtime-package | Keine Laufzeit-/Geheimdateien erkannt |
