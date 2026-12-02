# neue Ausfallplan-Option – Kurzplan

## Ziel
- Neue Option:
  - Pro Tag wird das schon vorhandene untereste Feld mit dem Kind aus der Nachrückliste angezeigt (das gerade an der Reihe ist).
  - **"Immer am Ende"** entfällt dann
- Kinder mit besonderem Betreuungsbedarf können **öfter dran** oder **immer dran** sein.

## Neue Kind-Attribute (`children`)
| Feld | Typ | Bedeutung |
|------|-----|-----------|
| `always_selected` | `BOOLEAN DEFAULT FALSE` | Kind ist an jedem Tag dabei (aus der Nachrückliste ausgenommen). |
| `care_multiplier` | `TINYINT UNSIGNED DEFAULT 1` | Faktor, wie oft das Kind in der Nachrückliste vorkommt (1 = normal, 2 = doppelt so oft, …). |

`is_integrative` bleibt und zählt als **2 Zählkinder**.

### Gewichtung pro Kind
```
weight = care_multiplier * (is_integrative ? 2 : 1)
```

## Algorithmus für den Plan
1. **Fixe Kinder** (`always_selected = true`) ermitteln.  
   Summe ihrer `weight` wird von `capacity_per_day` abgezogen.
2. **Nachrückliste** aufbauen:  
   - Kinder mit `waitlist_order` und `always_selected = false`.  
   - Geschwistergruppen hintereinander.  
   - Jedes Kind wird entsprechend `care_multiplier` oft (hintereinander) in die Queue eingefügt.
3. **Pro Tag**:  
   - Tiername setzen (vohandenen code beibehalten).  
   - Feste Kinder intern einplanen (reduzieren verfügbare Plätze).  
   - Aus der Nachrückliste das erste Kind nehmen, das noch in den verbleibenden Platz passt.  
   - Dieses Kind wird **als "erstes Kind" angezeigt**.  
   - Ausgewähltes Kind ans Ende der Queue verschieben (Round-Robin).

## UI-Anpassungen
- globle neue einstellung: "Kinder pro tag festlegen" als checkbox (true=altes verhalten, false=neues verhalten mit nur noch des ersten Nachrück-Kindes pro tag angezeigt)
- Kind-Formular:  
  - "Immer dabei" (`always_selected`) hinzufügen.  
  - "Wie viel öfter" (`care_multiplier`) hinzufügen.
- Nachrücklisten-Ansicht:  
  - Anzeige der `weight`-Zählkinder.
- Plan-Ansicht/PDF:
  - Fixe/immer-dabei-Kinder als separate Legende im plan anzeigen
  - wenn "Kinder pro tag festlegen" true, dann:
    - alles beim alten lassen
  - wenn "Kinder pro tag festlegen" false, dann:  
    - Pro Tag nur den Tiername + das eine Kind, das an der Reihe ist anzeigen
    - keine "immer am ende" legende mehr

## Code-Punkte

### 1. Migration
- Neue Datei: `config/Migrations/20260806000000_AddAlwaysSelectedAndCareMultiplier.php`
- `children` Tabelle: `always_selected` (BOOLEAN DEFAULT FALSE) + `care_multiplier` (TINYINT UNSIGNED DEFAULT 1)
- `schedules` Tabelle: `assign_children_per_day` (BOOLEAN DEFAULT TRUE) – steuert alt/neu Modus

### 2. Entities
- `src/Model/Entity/Child.php`: `always_selected` und `care_multiplier` in `$_accessible` aufnehmen
- `src/Model/Entity/Schedule.php`: `assign_children_per_day` in `$_accessible` aufnehmen

### 3. Tables (Validation)
- `src/Model/Table/ChildrenTable.php`:
  - `always_selected`: boolean validation
  - `care_multiplier`: integer, range 1–3
- `src/Model/Table/SchedulesTable.php`:
  - `assign_children_per_day`: boolean validation

### 4. ReportService (`src/Service/ReportService.php`)
- `generateReportData()`:
  - `always_selected` Kinder separat abfragen (neue Query: `always_selected = true AND schedule_id = ?`)
  - `effective_capacity = capacity_per_day - sum(weight von always_selected Kindern)`
  - `assign_children_per_day` aus Schedule lesen und an `generateDaysWithSiblings()` durchreichen
  - `alwaysAtEnd`-Logik (`getAssignedChildren()`) nur im alten Modus (`assign_children_per_day = true`) ausführen
  - Im neuen Modus: `alwaysAtEnd` nicht mehr abfragen, stattdessen `alwaysSelected` Kinder als separate Legende
- `generateDaysWithSiblings()`:
  - Neuer Parameter: `$assignChildrenPerDay` (bool) und `$alwaysSelectedChildren` (array)
  - **Alter Modus** (`assign_children_per_day = true`):
    - Bestehende Logik bleibt
    - `always_selected` Kinder werden zusätzlich jeden Tag eingefügt (reduzieren `countingSum`)
    - `care_multiplier` hat keinen Einfluss auf Day-Assignment (nur auf firstOnWaitlist-Queue)
  - **Neuer Modus** (`assign_children_per_day = false`):
    - Pro Tag nur `firstOnWaitlistChild` anzeigen, keine `children`-Liste
    - `effective_capacity` = `capacity_per_day - sum(weight von always_selected)`
    - Queue: jedes Kind `care_multiplier`-mal einfügen
    - Round-Robin: erstes passendes Kind aus Queue nehmen, ans Ende verschieben
- `generateFirstOnWaitlistAssignments()`:
  - Queue um `care_multiplier` erweitern: Kind wird N-mal eingefügt
  - Im neuen Modus: Queue hat nur `always_selected = false` Kinder

### 5. ReportGridService (`src/Service/ReportGridService.php`)
- `generateGrid()`:
  - `$assignChildrenPerDay` aus `reportData['schedule']` lesen
  - **Alter Modus**: bisheriges Grid-Layout
  - **Neuer Modus**:
    - Pro Tag-Spalte nur eine Zelle: Tiername + `firstOnWaitlistChild`
    - Kein `children`-Array pro Tag
    - `alwaysSelected` als separate Legenden-Spalte rechts (statt `alwaysAtEnd`)
    - `CELL_FIRSTONWAITLIST` als Hauptzelle pro Tag
  - `buildAlwaysAtEndSection()` → umbenennen/erweitern zu `buildAlwaysSelectedSection()`

### 6. SchedulesController (`src/Controller/SchedulesController.php`)
- `add()` / `edit()`: `assign_children_per_day` im Formular aufnehmen
- `generateReport()` / `planPreview()`: neuen Modus an Template durchreichen

### 7. Templates
- `templates/Schedules/add.php` + `edit.php`:
  - Checkbox: `assign_children_per_day` (Label: "Kinder pro Tag festlegen")
  - Default: true (altes Verhalten)
- `templates/Children/add.php` + `edit.php`:
  - Checkbox: `always_selected` (Label: "Immer dabei")
  - Select/Number: `care_multiplier` 1–3 (Label: "Wie viel öfter")
  - Beide im Haupt-Fieldset, nicht im "Additional Information" Bereich
- `templates/Schedules/generate_report.php`:
  - Conditional Rendering:
    - `assign_children_per_day = true`: bisheriges Layout (children-list + firstOnWaitlist)
    - `assign_children_per_day = false`: pro Tag nur Tiername + firstOnWaitlistChild
  - Sidebar: `alwaysAtEnd` ersetzen durch `alwaysSelected` (nur im neuen Modus)
  - Im alten Modus: `alwaysAtEnd` bleibt wie bisher
- `templates/Schedules/generate_report_grid.php`: analog anpassen

### 8. WaitlistService (`src/Service/WaitlistService.php`)
- `getWaitlistChildren()`: `always_selected = false` zur Where-Klausel hinzufügen
- `addToWaitlist()` / `removeFromWaitlist()`: keine Änderung nötig

### 9. Tests
- `tests/TestCase/Service/ReportServiceTest.php`:
  - Test für neuen Modus (nur firstOnWaitlist pro Tag)
  - Test für `always_selected` Reduzierung der Kapazität
  - Test für `care_multiplier` in der Queue
- Playwright E2E:
  - Schedule mit `assign_children_per_day = false` erstellen und Report prüfen
  - Kind mit `always_selected = true` und `care_multiplier = 2` anlegen
