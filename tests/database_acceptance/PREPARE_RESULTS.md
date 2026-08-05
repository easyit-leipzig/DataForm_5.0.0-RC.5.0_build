# Datenbankabnahme – Vorbereitung

- Build: `5.0.0-RC.5.build.0124`
- Ausführungsbereit: **JA**
- Fehler: **0**
- Blockiert: **0**

## Ausschließlich betroffene Testdatenbanken

- `dataform_rc5_0123_test_clean`
- `dataform_rc5_0123_test_demo`
- `dataform_rc5_0123_test_upgrade`
- `dataform_rc5_0123_test_rc4ref`

| Status | Prüfung | Detail |
|---|---|---|
| PASS | database/releases/phase19/clean_schema.sql | fd559cb122aca2ab644add39fd661635d4d987436010b8ae98c0d664623fa27d |
| PASS | database/releases/phase19/demo_data.sql | 273c94bd1f2d3dea2b7b354692e1ee7cd68851ccde92f08b9d7cbeec6333f7c5 |
| PASS | database/releases/phase19/rc4_baseline.sql | bccb1b60ca03dee3919afe34d89a50e1fa9789865babb2b937ba0a9031986c6b |
| PASS | database/releases/phase19/upgrade_rc4_to_rc5.sql | d566688875185d91fd3c192cce7cbe50e5b01b818daa94237e71661e2d351ffc |
| PASS | database/releases/phase19/rollback_rc5_to_rc4.sql | 2d872ba78dc71d47e465eed38eb3fc98422926e1b6d37268041eb0860ae77c74 |
| PASS | Sicheres Testdatenbank-Präfix | dataform_rc5_0123_test |
| PASS | Explizite Freigabe destruktiver Testdatenbanken | EASYDIDAK_TEST_ALLOW_DESTRUCTIVE=YES |
