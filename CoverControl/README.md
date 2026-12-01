# CoverControl

Covers of one room on LCN: 1 or 2 elements per instance. Element types: folding shutters of a window or a door, roof window, store.

## Function

- All types follow the LCN template "Läden". Every element is operated through its hand key, exactly like a glass key: **kurz** = automatic, **lang** = close (store: down), **los** = open (store: up). Automation, weather locks and storing the position stay in LCN.
- The direction relay shows the state (on = closed or down), a relay or output shows manual.
- Lock variables mark elements whose keys LCN locks, for example wind for all elements, unoccupied for shutters and rain for roof windows. A locked element sends nothing: in LCN the key would only switch to manual without moving.
- An open door switches its door shutter to manual in LCN; the tile simply shows manual.

**Tile:**

- One drawing per element:
  - Window and door: windows have a single sash and are half as high as doors. The shutters have two wings with vertical boards; when open they lie against the wall and show the Z brace.
  - Roof window: seen from the room in the slope. When open, the sash swings out at the bottom and the sky shows below it.
  - Store: fabric that runs down from the roller in front of the roof window.
- A tap on the drawing opens or closes the element. The drawing moves only when LCN reports the new state, so the tile never shows something moving that does not move.
- Below each drawing: **Auto** is filled while the automation is active; in manual it is outlined and a tap switches back to automatic.
- A locked element fades and shows "Locked" instead of Auto; taps do nothing.

**Variables** (for example for the TreeView), per element:

- **Closed** (Open/Closed, profile CCCOV.Closed): setting it opens or closes the element (manual).
- **Automatic** (switch): on switches back to automatic. There is no key for "manual without moving", so switching it off does nothing.

## Configuration

| Setting | Meaning |
| --- | --- |
| Elements (at most 2) | Name (optional, otherwise the type), type, direction relay (for example M31 R5), manual relay or output (for example M92 R6, M244 O3), hand key (for example A1) |
| Locks | Variable, locked when on or off, applies to all elements, shutters, roof windows or stores. For example M12 output 2 "Wind" (on, all), occupancy M20 O1 (off, shutters), M12 relay 4 "DF zu" (on, roof windows) |

Commands go to the LCN module of the manual variable.

## PHP functions

```php
CCCOV_Open(int $InstanceID, int $Element): bool     // element 0 or 1, manual
CCCOV_Close(int $InstanceID, int $Element): bool    // element 0 or 1, manual
CCCOV_SetAuto(int $InstanceID, int $Element): bool  // back to automatic
```
