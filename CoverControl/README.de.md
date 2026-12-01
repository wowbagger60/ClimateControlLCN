# CoverControl

Klappläden eines Zimmers an LCN nach Vorlage „Läden“: 1 oder 2 Fenster oder Türen pro Instanz. Dachfenster und Stores kommen später als weitere Elementtypen dazu.

## Funktion

- Jeder Laden wird über die Handtaste des Raummoduls bedient, genau wie ein Glastaster: **kurz** = Automatik, **lang** = zu, **los** = auf. Sonnenautomatik, Sperren und das Speichern der Stellung bleiben in LCN.
- Das Richtungsrelais im Ladenmodul zeigt den Zustand (ein = zu), das Manu-Relais im Raummodul den Handbetrieb.
- Bei **Wind** und wenn die Wohnung **unbelegt** ist, sperren die Ladenmodule ihre Tasten. Die Instanz sendet dann nichts: Im Raummodul würde die Taste sonst nur auf Hand schalten, ohne dass der Laden fährt.
- Eine offene Tür schaltet ihren Türladen in LCN auf Hand; die Kachel zeigt einfach Handbetrieb.

**Kachel:**

- Pro Laden eine Zeichnung: Fenster sind einflüglig und halb so hoch wie Türen. Die Läden haben zwei Flügel mit senkrechten Brettern; offen liegen sie an der Wand und zeigen die Z-Strebe.
- Ein Tipp auf die Zeichnung öffnet oder schliesst den Laden. Die Flügel drehen erst, wenn LCN den neuen Zustand meldet. Die Kachel zeigt also nie einen Laden fahren, der nicht fährt.
- Unter jeder Zeichnung: **Auto** ist gefüllt, solange die Automatik aktiv ist; im Handbetrieb ist es umrandet, ein Tipp schaltet zurück auf Automatik.
- Bei Wind oder unbelegt blassen die Zeichnungen ab und zeigen „Wind“ bzw. „Unbelegt“ statt Auto; Tipps bewirken nichts.

**Variablen** (zum Beispiel für die TreeView), pro Laden:

- **Zu** (Auf/Zu, Profil CCCOV.Closed): Setzen öffnet oder schliesst den Laden (Handbetrieb).
- **Automatik** (Schalter): Ein schaltet zurück auf Automatik. Für „Hand ohne Fahren“ gibt es keine Taste, Ausschalten bewirkt deshalb nichts.

## Konfiguration

| Einstellung | Bedeutung |
| --- | --- |
| Läden (höchstens 2) | Name (optional, sonst „Fenster“/„Tür“), Typ Fenster oder Tür, Richtungsrelais im Ladenmodul (zum Beispiel M31 R5), Manu-Relais im Raummodul (zum Beispiel M92 R6), Handtaste (A1 für den ersten Laden, A2 für den zweiten) |
| Wind | Zum Beispiel M12 Ausgang 2 „Wind“: ein = Läden gesperrt |
| Belegung | Belegungsausgang der Zentrale (M20 O1): 0 = unbelegt, Läden gesperrt |

Die Befehle gehen an das LCN-Modul des Manu-Relais.

## PHP-Funktionen

```php
CCCOV_Open(int $InstanceID, int $Element): bool     // Laden 0 oder 1, Handbetrieb
CCCOV_Close(int $InstanceID, int $Element): bool    // Laden 0 oder 1, Handbetrieb
CCCOV_SetAuto(int $InstanceID, int $Element): bool  // zurück auf Automatik
```
