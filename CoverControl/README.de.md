# CoverControl

Beschattung und Fenster eines Zimmers an LCN: 1 oder 2 Elemente pro Instanz. Elementtypen: Klappläden eines Fensters oder einer Tür, Dachfenster, Store.

## Funktion

- Alle Typen folgen der LCN-Vorlage „Läden“. Jedes Element wird über seine Handtaste bedient, genau wie ein Glastaster: **kurz** = Automatik, **lang** = zu (Store: runter), **los** = auf (Store: hoch). Automatik, Wettersperren und das Speichern der Stellung bleiben in LCN.
- Das Richtungsrelais zeigt den Zustand (ein = zu bzw. unten), ein Relais oder Ausgang den Handbetrieb.
- Sperrvariablen markieren Elemente, deren Tasten LCN sperrt, zum Beispiel Wind für alle Elemente, Unbelegt für Läden und Regen für Dachfenster. Ein gesperrtes Element sendet nichts: In LCN würde die Taste sonst nur auf Hand schalten, ohne dass etwas fährt.
- Eine offene Tür schaltet ihren Türladen in LCN auf Hand; die Kachel zeigt einfach Handbetrieb.

**Kachel:**

- Pro Element eine Zeichnung:
  - Fenster und Tür: Fenster sind einflüglig und halb so hoch wie Türen. Die Läden haben zwei Flügel mit senkrechten Brettern; offen liegen sie an der Wand und zeigen die Z-Strebe.
  - Dachfenster: vom Raum aus in der Dachschräge gesehen. Offen schwenkt der Flügel unten aus, darunter sieht man den Himmel.
  - Store: Stoff, der von der Wickelwelle vor dem Dachfenster herunterfährt.
- Ein Tipp auf die Zeichnung öffnet oder schliesst das Element. Die Zeichnung bewegt sich erst, wenn LCN den neuen Zustand meldet. Die Kachel zeigt also nie etwas fahren, das nicht fährt.
- Unter jeder Zeichnung: **Auto** ist gefüllt, solange die Automatik aktiv ist; im Handbetrieb ist es umrandet, ein Tipp schaltet zurück auf Automatik.
- Ein gesperrtes Element blasst ab und zeigt „Gesperrt“ statt Auto; Tipps bewirken nichts.

**Variablen** (zum Beispiel für die TreeView), pro Element:

- **Zu** (Auf/Zu, Profil CCCOV.Closed): Setzen öffnet oder schliesst das Element (Handbetrieb).
- **Automatik** (Schalter): Ein schaltet zurück auf Automatik. Für „Hand ohne Fahren“ gibt es keine Taste, Ausschalten bewirkt deshalb nichts.

## Konfiguration

| Einstellung | Bedeutung |
| --- | --- |
| Elemente (höchstens 2) | Name (optional, sonst der Typ), Typ, Richtungsrelais (zum Beispiel M31 R5), Manu-Relais oder -Ausgang (zum Beispiel M92 R6, M244 O3), Handtaste (zum Beispiel A1) |
| Sperren | Variable, gesperrt bei ein oder aus, gilt für alle Elemente, Läden, Dachfenster oder Stores. Zum Beispiel M12 Ausgang 2 „Wind“ (ein, alle), Belegung M20 O1 (aus, Läden), M12 Relais 4 „DF zu“ (ein, Dachfenster) |

Die Befehle gehen an das LCN-Modul der Manu-Variable.

## PHP-Funktionen

```php
CCCOV_Open(int $InstanceID, int $Element): bool     // Element 0 oder 1, Handbetrieb
CCCOV_Close(int $InstanceID, int $Element): bool    // Element 0 oder 1, Handbetrieb
CCCOV_SetAuto(int $InstanceID, int $Element): bool  // zurück auf Automatik
```
