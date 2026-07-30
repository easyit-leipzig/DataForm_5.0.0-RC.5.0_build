# Phase 10 – Favoriten und Verlauf im Hilfeframe

## Ziel

Der mitscrollende Hilfeframe erhält eine persönliche, lokal im Browser gespeicherte Schnellnavigation. Häufig benötigte Hilfethemen können als Favoriten gespeichert werden. Zuletzt aufgerufene Themen erscheinen automatisch im Verlauf.

## Umsetzung

- Register **Favoriten** und **Verlauf** im Hilfeframe
- Sternschaltfläche an jedem Hilfethema
- Speicherung ohne Datenbankänderung im `localStorage`
- maximal 30 Favoriten und 12 Verlaufseinträge
- seitenübergreifender Aufruf gespeicherter Hilfethemen
- automatisches Öffnen des passenden Themas über `help_topic`
- Entfernen einzelner Favoriten
- vollständige Kompatibilität mit Suche, Größenanpassung und elementbezogenen `?`-Schaltflächen

## Datenschutz

Favoriten und Verlauf bleiben ausschließlich im verwendeten Browser. Sie werden nicht an den Server übertragen und nicht in der Datenbank gespeichert.

## Geänderte Datei

`app/Views/admin/partials/context-help.php`
