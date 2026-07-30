# Phase 5 – Mitscrollender Hilferahmen im DataForm-Paketmanager

## Ziel

Der DataForm-Paketmanager erhält einen eigenständigen rechten Hilferahmen. Die Hilfe wird nicht als zusätzliche Tabellenspalte dargestellt. Sie bleibt beim Scrollen der umfangreichen Paketmanager-Seite sichtbar und besitzt bei längeren Inhalten einen eigenen Scrollbereich.

## Umgesetzte Bereiche

- Paketmanager und Auswahl der Paketart
- zentraler Paketimport und Importvorschau
- Konfliktprüfung vor der Installation
- Installationshistorie und Rollback
- Paketmanifest und Versionsprüfung
- rekursiver Abhängigkeitsexport
- Standalone-Pakete
- Paketregister und Exportnachweis

## Dokumentationsquellen

Die Hilfetexte werden über `DocumentationHelp` aus den vorhandenen Projektdateien gelesen, insbesondere aus:

- `TUTORIAL_12_3_DATAFORM_PAKETMANAGER.md`
- `docs/ZENTRALER_PAKETIMPORT_ADMIN.md`
- `docs/IMPORTVORSCHAU_KONFLIKTPRUEFUNG_INSTALLATIONSPROTOKOLL.md`
- `docs/ROLLBACK_UND_WIEDERHERSTELLUNG.md`
- `docs/PAKETMANIFEST_UND_VERSIONSPRUEFUNG.md`
- `docs/REKURSIVER_PAKETABHAENGIGKEITSEXPORT.md`
- `docs/STANDALONE_DATAFORM_PAKETE.md`
- `docs/PAKETREGISTER_UND_EXPORTNACHWEIS.md`

## Darstellung

Auf breiten Bildschirmen stehen Arbeitsbereich und Hilfe nebeneinander. Der Hilferahmen verwendet `position: sticky`, bleibt im sichtbaren Bereich und scrollt intern. Unterhalb der definierten Bildschirmbreite wird die Hilfe unter dem Arbeitsbereich angeordnet.

## Geänderte Datei

- `app/Views/admin/packages/index.php`

## Prüfung

- PHP-Syntaxprüfung der vollständigen Anwendung
- Kontrolle der ZIP-Struktur
- vollständiges Paket einschließlich aller bisherigen Phasen
