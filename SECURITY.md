# Sicherheitsrichtlinie

## Unterstützter Stand

Sicherheitskorrekturen werden für den jeweils aktuellen RC.5.0-Vorstand gepflegt. Der vorliegende Build ist `4.0.0-RC.5.0-pre6`.

## Sichere Inbetriebnahme

- Eine neue `.env` aus `.env.example` erzeugen; niemals eine fremde `.env` übernehmen.
- `APP_DEBUG=false` beibehalten.
- Einen eigenen MariaDB-Benutzer mit nur den benötigten Rechten verwenden.
- Unter HTTPS `SESSION_SECURE=true` verwenden.
- Den Installer nach erfolgreicher Installation durch `storage/installed.lock` sperren.
- Schreibrechte nur für die erforderlichen Unterordner in `storage/` vergeben.
- Demo-Benutzer und Demo-Daten nicht in produktiven Systemen verwenden.

## Meldung einer Schwachstelle

Sicherheitsbefunde sollen nicht in öffentlich erreichbaren Beispieldaten oder Protokollen abgelegt werden. Eine Meldung muss mindestens Version, betroffene Route/Funktion, reproduzierbare Schritte, erwartetes Verhalten und tatsächliches Verhalten enthalten. Zugangsdaten, personenbezogene Daten und produktive Datenbankdumps dürfen nicht beigefügt werden.

## Sicherheitsgrenzen dieses RC

- Rollen sind auf `admin`, `editor` und `viewer` begrenzt.
- Paketintegrität wird per SHA-256 geprüft; digitale Herausgebersignaturen sind noch nicht implementiert.
- Der Router unterstützt exakte GET- und POST-Routen.
