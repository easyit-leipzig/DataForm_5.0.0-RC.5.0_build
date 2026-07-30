# Korrektur: HTTP 403 bei `/admin`

## Ursache

Ein leerer physischer Ordner `easy_didak/admin/` blockierte die gleichnamige MVC-Route. Apache erkannte ein echtes Verzeichnis und verweigerte wegen `Options -Indexes` den Zugriff.

## Lösung bei einer vorhandenen Installation

Lösche:

```text
C:\xampp\htdocs\easy_didak\admin\
```

Nicht löschen:

```text
C:\xampp\htdocs\easy_didak\app\Views\admin\
```

Danach aufrufen:

```text
http://localhost/easy_didak/admin
```
