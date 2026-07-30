# Phase 17 – Konsolidierung und RC-Vorbereitung

## Ziel

Phase 17 beendet die Erweiterungsserie und führt easyDidak in eine kontrollierte Stabilisierungsphase. Es werden keine neuen fachlichen Hauptmodule eingeführt. Stattdessen werden Versionsführung, Routing, Installationspfade, Dateisystemanforderungen und RC-Abnahmepunkte zentral zusammengeführt.

## Umgesetzte Konsolidierungen

- zentrale Versionsquelle `config/version.php`
- Vorbereitungsstand `4.0.0-RC.5.0-pre1`
- Versions-, Revisions-, Build- und Pfadanzeige auf der Startseite
- dynamische Ermittlung des Projektpfades ohne fest codierten Ordnernamen
- vereinheitlichte Asset-Version `v=17`
- neue Adminseite `/admin/system-check`
- Prüfung der Pflichtverzeichnisse und Schreibrechte
- Prüfung zentraler Paketdateien
- Prüfung registrierter und doppelter Routen
- Prüfung auf fest codierte Installationspfade in PHP-Dateien
- automatischer Routen-Audit unter `tools/route_audit.php`

## Abgrenzung

Der Stand ist noch nicht die finale RC.5.0. Die Kennung `pre1` macht sichtbar, dass Installations-, Datenbank- und Browserabnahme noch folgen müssen. Erst nach den Phasen 18 und 19 darf die finale Release-Candidate-Kennung vergeben werden.

## Aufruf

```text
http://localhost/<projektordner>/admin/system-check
```

## Ergebnis

Phase 17 liefert einen konsolidierten Gesamtstand als technische Grundlage für die Datenbank- und Installationskonsolidierung in Phase 18.
