# Phase 23 – Systemvoraussetzungen und Diagnosecenter

## Ziel

Phase 23 verhindert, dass fehlende PHP-Erweiterungen erst während einer kritischen Aktion als unverständlicher Laufzeitfehler sichtbar werden. Die vorhandene RC-Bereitschaftsseite wurde zu einem Diagnosecenter erweitert.

## Prüfumfang

Das Diagnosecenter prüft:

- PHP-Version,
- PDO und pdo_mysql,
- ext-zip,
- ext-fileinfo,
- OpenSSL,
- JSON,
- mbstring und GD,
- Schreibrechte aller Laufzeitverzeichnisse,
- `upload_max_filesize`,
- `post_max_size`,
- `file_uploads`,
- `memory_limit`,
- Produktionsmodus, Debugmodus und HTTPS,
- weiterhin die bisherigen Release-, Routen- und Dateiprüfungen.

Die tatsächlich geladene `php.ini` wird vollständig angezeigt. Dadurch lässt sich unterscheiden, ob Apache und die Kommandozeile unterschiedliche PHP-Konfigurationen verwenden.

## ext-zip und Release-Build

Der direkte Aufruf

```bat
php tools\build_release.php
```

verwendet weiterhin `ZipArchive`, wenn ext-zip aktiv ist.

Fehlt ext-zip, wird das vollständige Staging-Verzeichnis dennoch erzeugt. Unter Windows übernehmen anschließend diese Skripte automatisch `Compress-Archive`:

```bat
build_release.bat
```

oder

```powershell
.\build_release.ps1
```

Damit kann ein Release-ZIP auch in einer XAMPP-Installation erzeugt werden, deren CLI-PHP keine ZIP-Erweiterung geladen hat.

## Sichere Funktionssperren

Der Paketimport wird deaktiviert, wenn ext-fileinfo oder PHP-Dateiuploads fehlen. Die Oberfläche verweist direkt auf das Diagnosecenter. ext-zip ist für die derzeitigen textbasierten DataForm-Pakete nicht erforderlich; es betrifft den Release-Build.

## Aktivierung von ext-zip unter XAMPP

1. Im Diagnosecenter den Pfad unter „Geladene php.ini“ ablesen.
2. Diese Datei öffnen.
3. `;extension=zip` in `extension=zip` ändern.
4. Apache neu starten.
5. Für CLI-Builds auch ein neues Terminal öffnen.
6. Diagnosecenter erneut aufrufen.

## Versionsstand

- Version: `4.0.0-RC.5.0-pre7`
- Phase: 23
- Status: Systemvoraussetzungen und Diagnosecenter
