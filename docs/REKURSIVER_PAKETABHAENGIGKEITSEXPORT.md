# easyDidak – Rekursiver Paketabhängigkeitsexport

## 1. Ziel

Mit RC.4.19.0 werden Paketabhängigkeiten nicht mehr nur anhand der unmittelbar ausgewählten DataForm exportiert.

Der neue `PackageDependencyResolver` verfolgt Beziehungen rekursiv über mehrere Tabellen- und DataForm-Ebenen.

## 2. Neuer Bestandteil

```text
app/Modules/DataForm/PackageDependencyResolver.php
```

Der Resolver wird von beiden Paketarten verwendet:

```text
easyDidak-Importpaket
Standalone-Paket
```

## 3. Erkannte Abhängigkeiten

Der Resolver berücksichtigt:

- die Haupttabelle der ausgewählten DataForm,
- `relation_table` aus DataForm-Feldern,
- `junction_table` aus n:m-Feldern,
- `source_table` zentraler Relationen,
- `target_table` zentraler Relationen,
- `junction_table` zentraler Relationen,
- weitere DataForms, die auf einer gefundenen Tabelle beruhen,
- die Felder dieser abhängigen DataForms,
- deren weitere Relationen.

## 4. Rekursion

Standardmäßig werden bis zu fünf Ebenen verfolgt.

In der Paketmanager-Oberfläche kann eingestellt werden:

```text
Maximale Abhängigkeitstiefe: 0 bis 12
```

Bedeutung:

```text
0 = nur Haupttabelle
1 = direkte Abhängigkeiten
2 = Abhängigkeiten der direkten Abhängigkeiten
...
12 = maximale unterstützte Tiefe
```

## 5. Zyklenschutz

Beziehungen können Kreise bilden:

```text
courses
→ teachers
→ departments
→ courses
```

Jede Tabelle wird nur einmal vollständig analysiert.

Weitere Verweise auf eine bereits besuchte Tabelle werden im Manifest unter:

```text
dependencies.cycles
```

protokolliert.

Dadurch entsteht keine Endlosschleife.

## 6. Manifeststruktur

Beide Paketarten enthalten jetzt:

```text
dependencies
├── root_table
├── max_depth
├── tables
├── forms
├── relations
└── cycles
```

### Tabellen

Für jede Tabelle werden gespeichert:

```text
name
depth
reason
parent
exists
create_sql
data
```

### Abhängige DataForms

Für jede gefundene DataForm werden gespeichert:

```text
form
fields
depth
```

### Relationen

Zentrale Relationsdefinitionen werden dedupliziert exportiert.

## 7. Abhängigkeitsgründe

Mögliche Werte sind:

```text
root
field_relation
junction_table
relation_source
relation_target
relation_junction
```

Dadurch ist nachvollziehbar, warum eine Tabelle in das Paket aufgenommen wurde.

## 8. Tabellenreihenfolge

Die Tabellen werden nach Tiefe absteigend sortiert.

Damit stehen tiefere Stamm- und Relationstabellen im Manifest vor ihren abhängigen Haupttabellen. Der Installer kann sie daher zuerst erzeugen.

## 9. Datenexport

Neue Option:

```text
Rekursive Abhängigkeitstabellen einschließlich Daten übernehmen
```

Zusätzlich kann eingestellt werden:

```text
Maximale Datensätze je Abhängigkeitstabelle
```

Zulässiger Bereich:

```text
1 bis 5000
```

Standard:

```text
500
```

## 10. Installation

Der Standalone-Installer:

1. erzeugt zuerst die rekursiv erkannten Abhängigkeitstabellen,
2. erzeugt anschließend die Haupttabelle,
3. importiert optionale Abhängigkeitsdaten,
4. importiert optionale Haupttabellendaten,
5. erzeugt die eigenständige Runtime.

Der easyDidak-Importinstaller:

1. erzeugt fehlende Abhängigkeitstabellen,
2. erzeugt die Haupttabelle,
3. importiert optionale Abhängigkeitsdaten mit `INSERT IGNORE`,
4. installiert DataForm-Felder und Relationsmetadaten.

## 11. Abhängige DataForms

Definitionen abhängiger DataForms werden im Manifest vollständig aufgenommen.

In RC.4.19.0 dient dies zunächst:

- der Paketprüfung,
- der Abhängigkeitsvorschau,
- späteren Mehrformular-Paketen,
- der Rekonstruktion komplexer Paketstrukturen.

Die Haupt-DataForm wird weiterhin automatisch installiert. Die automatische Installation aller abhängigen DataForms ist bewusst noch nicht aktiviert, weil dabei Namens-, Tabellen- und Rechtekonflikte vorab behandelt werden müssen.

## 12. Sicherheit

- SQL-Bezeichner werden validiert,
- Rekursion ist auf zwölf Ebenen begrenzt,
- Tabellen werden dedupliziert,
- Zyklen werden erkannt,
- Datenmenge je Tabelle ist begrenzt,
- es wird keine freie SQL-Eingabe angeboten,
- nur tatsächlich vorhandene Tabellen erhalten ein `CREATE TABLE`-Schema.

## 13. Testfälle

### Direkte Relation

```text
courses → teachers
```

Erwartung:

```text
courses
teachers
```

### n:m-Beziehung

```text
courses → course_student → students
```

Erwartung:

```text
courses
course_student
students
```

### Mehrstufige Relation

```text
courses → teachers → departments
```

Bei Tiefe 2 müssen alle drei Tabellen enthalten sein.

### Zyklus

```text
table_a → table_b → table_a
```

Beide Tabellen werden einmal exportiert. Der Rückverweis erscheint unter `cycles`.

### Tiefenbegrenzung

Bei Tiefe 1 darf eine Abhängigkeit der zweiten Ebene nicht aufgenommen werden.

### Datenbegrenzung

Bei einem Limit von 100 dürfen je Abhängigkeitstabelle höchstens 100 Datensätze im Manifest stehen.

## 14. Bewusste Grenze

Die automatische Installation sämtlicher abhängiger DataForms ist noch nicht freigegeben. Ihre Definitionen werden bereits exportiert, aber vor einer automatischen Installation müssen folgende Konflikte behandelt werden:

- gleiche DataForm-Namen,
- gleiche Tabelle mit abweichender Konfiguration,
- unterschiedliche Rechte,
- unterschiedliche Paketversionen,
- teilweise bereits vorhandene Abhängigkeiten.

## 15. Einordnung

Damit ist Punkt 5 der Phase-12-Abschlussliste umgesetzt:

```text
Paketabhängigkeiten vollständig und rekursiv exportieren
```

Der nächste Schritt ist Punkt 6:

```text
Paketmanifest und Versionsprüfung
```
