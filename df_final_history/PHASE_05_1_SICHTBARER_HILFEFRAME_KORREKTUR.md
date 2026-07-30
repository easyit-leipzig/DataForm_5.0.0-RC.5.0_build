# Phase 5.1 – Korrektur des sichtbaren Hilfeframes

## Fehlerursache
Der Hilferahmen war in den Views vorhanden, wurde aber nur durch die externe CSS-Datei positioniert. Bei einer zwischengespeicherten älteren CSS-Datei erschien die Hilfe erst unterhalb des Seiteninhalts. Auf der Tabellenstruktur- und Migrationsseite fehlte die Einbindung zusätzlich vollständig.

## Korrektur
- Kritische Frame-Positionierung direkt in jeder Adminseite eingebunden.
- CSS-Datei mit Versionsparameter `?v=6` gegen Browsercache geladen.
- Hilfeframe ab 901 px fest am rechten Fensterrand sichtbar.
- Eigener interner Scrollbereich bei langen Hilfetexten.
- Unter 901 px Darstellung unterhalb des Arbeitsbereichs.
- Tabellenstruktur und Migrationsmanager nachgerüstet.
- Deutlicher blauer Rahmen zur visuellen Erkennbarkeit.

## Browserprüfung
Nach Austausch des Projektordners einmal `Strg+F5` aufrufen. Der Frame muss rechts mit der Überschrift **Hilfe zu dieser Seite** sichtbar sein.
