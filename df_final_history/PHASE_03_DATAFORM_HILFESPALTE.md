# Phase 3 – Kontextbezogene Hilfe in der DataForm-Verwaltung

## Ziel
Die vorhandenen Dokumentationsdaten werden im gesamten Adminbereich der DataForms unmittelbar neben den jeweiligen Funktionen eingeblendet.

## Umgesetzt
- DataForm-Übersicht mit zusätzlicher Spalte **Hilfe** je Formular.
- Hilfespalte auf den Seiten **Anlegen**, **Eigenschaften**, **Felder konfigurieren**, **Vorschau**, **Datensätze** und **Datensatz bearbeiten**.
- Eigener Hinweisblock für jedes konfigurierte Tabellenfeld.
- Dokumentationsquellen aus den Tutorials 06, 07, 08, 09, 11, 12 und 12.2.
- Ersatztexte, falls eine Überschrift in einer Dokumentationsdatei nicht gefunden wird.

## Aufruf
`http://localhost/easy_didak/admin/forms`

## Geänderte Dateien
- `app/Views/admin/forms/index.php`
- `app/Views/admin/forms/create.php`
- `app/Views/admin/forms/edit.php`
- `app/Views/admin/forms/properties.php`
- `app/Views/admin/forms/preview.php`
- `app/Views/admin/forms/records.php`
- `app/Views/admin/forms/edit-record.php`
- `public/assets/css/app.css`
