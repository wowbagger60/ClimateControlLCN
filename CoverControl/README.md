# CoverControl

Folding shutters of one room on LCN, template "Läden": 1 or 2 windows or doors per instance. Roof windows and stores will follow as further element types.

## Function

- Every shutter is operated through the hand key of the room module, exactly like a glass key: **kurz** = automatic, **lang** = close, **los** = open. Sun automation, locks and storing the position stay in LCN.
- The direction relay of the shutter module shows the state (on = closed), the manual relay of the room module shows manual.
- On **wind** and when the flat is **unoccupied**, the shutter modules lock their keys. The instance then sends nothing: in the room module the key would only switch to manual without the shutter moving.
- An open door switches its door shutter to manual in LCN; the tile simply shows manual.

**Tile:**

- One drawing per shutter: windows have a single sash and are half as high as doors. The shutters have two wings with vertical boards; when open they lie against the wall and show the Z brace.
- A tap on the drawing opens or closes the shutter. The wings turn only when LCN reports the new state, so the tile never shows a shutter moving that does not move.
- Below each drawing: **Auto** is filled while the automation is active; in manual it is outlined and a tap switches back to automatic.
- On wind or unoccupied the drawings fade and show "Wind" or "Unoccupied" instead of Auto; taps do nothing.

**Variables** (for example for the TreeView), per shutter:

- **Closed** (Open/Closed, profile CCCOV.Closed): setting it opens or closes the shutter (manual).
- **Automatic** (switch): on switches back to automatic. There is no key for "manual without moving", so switching it off does nothing.

## Configuration

| Setting | Meaning |
| --- | --- |
| Shutters (at most 2) | Name (optional, otherwise "Window"/"Door"), type window or door, direction relay of the shutter module (for example M31 R5), manual relay of the room module (for example M92 R6), hand key (A1 for the first shutter, A2 for the second) |
| Wind | For example M12 output 2 "Wind": on = shutters locked |
| Occupancy | Occupancy output of the central module (M20 O1): 0 = unoccupied, shutters locked |

Commands go to the LCN module of the manual relay.

## PHP functions

```php
CCCOV_Open(int $InstanceID, int $Element): bool     // shutter 0 or 1, manual
CCCOV_Close(int $InstanceID, int $Element): bool    // shutter 0 or 1, manual
CCCOV_SetAuto(int $InstanceID, int $Element): bool  // back to automatic
```
