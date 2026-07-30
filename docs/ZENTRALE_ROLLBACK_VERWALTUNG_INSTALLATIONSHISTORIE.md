# easyDidak – Zentrale Rollback-Verwaltung und Installationshistorie

## Ziel

RC.4.25.0 ergänzt den Paketmanager um eine zentrale Übersicht aller Paketinstallationen und eine kontrollierte Rollback-Funktion im Administrationsbereich.

## Neue Funktionen

```text
Installationshistorie
Detailansicht
Statusanzeige
Vorschauprotokoll
Installationsprotokoll
Rollback-Ergebnis
zentraler Rollback
```

## Historie

Angezeigt werden:

```text
Installations-ID
Zeitpunkt
DataForm
Haupttabelle
Paket-ID
Paketversion
Status
Detailaufruf
```

Unterstützte Statuswerte:

```text
success
failed
rolled_back
```

## Detailansicht

Die Detailansicht enthält:

- Paket-ID,
- Paket- und Manifestversion,
- DataForm und Haupttabelle,
- Installationszeitpunkt,
- Rollback-Zeitpunkt,
- Fehlermeldung,
- Vorschauprotokoll,
- Installationsergebnis,
- Rollback-Ergebnis.

## Zentrale Rücknahme

Eine erfolgreiche Installation kann direkt im Adminbereich zurückgenommen werden.

Erforderlich sind:

```text
Installations-ID
Rollback-Schlüssel
Bestätigung ZURÜCKNEHMEN
```

Optional können neu angelegte Tabellen gelöscht werden.

## Wiederherstellung

Beim Rollback wird:

```text
die installierte DataForm entfernt
die vorherige DataForm wiederhergestellt
die vorherigen Felder wiederhergestellt
optional neu erzeugte Tabellen gelöscht
das Protokoll auf rolled_back gesetzt
das Rollback-Ergebnis gespeichert
```

## Neue Routen

```text
GET  /admin/packages/installation-detail?id=[ID]
POST /admin/packages/rollback
```

## Sicherheit

Der Rollback ist nur möglich, wenn:

```text
die Installation den Status success besitzt
noch kein Rollback erfolgt ist
Sicherungsdaten vorhanden sind
der Rollback-Schlüssel exakt übereinstimmt
ZURÜCKNEHMEN bestätigt wurde
die CSRF-Prüfung erfolgreich ist
```

## Grenzen

Die zentrale Rücknahme stellt DataForm-Metadaten und optional neu angelegte Tabellen wieder her beziehungsweise entfernt sie.

Paketdaten in bereits vorhandenen Tabellen werden in dieser zentralen Adminversion nicht automatisch gelöscht, weil ihre sichere Identität im RC.4.24.0-Sicherungsdatensatz noch nicht vollständig gespeichert wurde.

## Testfälle

1. Paket zentral installieren.
2. Historieneintrag kontrollieren.
3. Detailansicht öffnen.
4. falschen Rollback-Schlüssel testen.
5. richtigen Schlüssel eingeben.
6. Rollback ohne Tabellenlöschung ausführen.
7. ursprüngliche DataForm prüfen.
8. erneuten Rollback versuchen.
9. Installation mit Tabellenanlage wiederholen.
10. Rollback mit aktivierter Tabellenlöschung testen.

## Einordnung

Damit ist Punkt 11 umgesetzt:

```text
Zentrale Rollback-Verwaltung und Installationshistorie im Adminbereich
```

Der nächste Schritt ist Punkt 12:

```text
vollständige Paketdaten-Sicherung und datensatzgenauer zentraler Rollback
```
