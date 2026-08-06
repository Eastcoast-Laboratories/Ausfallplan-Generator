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
- Migration: `always_selected` und `care_multiplier` zu `children` hinzufügen.
- ...
- Tests: `ReportServiceTest.php` sowie Playwright-Tests für Plan-Ansicht aktualisieren.
