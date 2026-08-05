# Zielumgebungstest – RC.5.build.0048

## Ein Gesamtlauf

Linux/macOS:

```bash
bash tests/target_environment/run.sh
```

Windows PowerShell:

```powershell
.\tests\target_environment\run.ps1
```

Windows CMD:

```bat
tests\target_environment\run.bat
```

## Datenbankvariablen

```text
EASYDIDAK_TEST_HOST=127.0.0.1
EASYDIDAK_TEST_PORT=3306
EASYDIDAK_TEST_USER=root
EASYDIDAK_TEST_PASSWORD=<Passwort>
EASYDIDAK_TEST_PREFIX=dataform_rc5_b0046
```

Der Datenbanktest legt isolierte Datenbanken mit dem Präfix an und prüft:

1. Clean-Neuinstallation,
2. Demo-Installation,
3. Upgrade vom RC.4-Baseline-Schema,
4. Erhalt vorhandener Nutzdaten,
5. Gleichheit der Kernschemas,
6. Rollback auf RC.4,
7. erneutes Upgrade nach dem Rollback.

Ohne `pdo_mysql` oder erreichbaren MariaDB-/MySQL-Server wird der Schritt als `BLOCKED`, niemals als `PASS`, protokolliert.
