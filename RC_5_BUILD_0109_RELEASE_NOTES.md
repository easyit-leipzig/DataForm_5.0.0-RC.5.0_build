# RC.5.build.0110-WORK – Release Notes

Version: `5.0.0-RC.5.build.0110`

## Schwerpunkt

Validierung der Request-Integritätsheader `Content-Digest` und `Digest`. Unterstützt werden SHA-256 und SHA-512; mehrdeutige, syntaktisch ungültige oder nicht passende Digestwerte werden vor Content-Encoding-, Content-Type-, CORS- und Sessionverarbeitung abgewiesen.
