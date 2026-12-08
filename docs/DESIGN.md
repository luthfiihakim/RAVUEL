# RAVUEL design system

Goals: bright and friendly, usable by people with colour-vision deficiency, professional and tidy, one coherent palette.

## Palette

The palette is based on the Okabe-Ito colour-blind-safe set. It is registered under the existing Tailwind colour names, so every utility class in the views (`bg-indigo-600`, `text-gray-500`, ...) already uses it.

| Tailwind name | Role | Key shades |
|---|---|---|
| `indigo` | Brand blue: buttons, links, active navigation | 600 `#0A64A8`, 700 `#08508A` |
| `gray` | Cool blue-grey neutrals: text, borders, page background | 50 `#F5F8FC`, 500 `#5B6B82`, 900 `#12203A` |
| `blue` | Sky blue (Booked status, info) | 400 `#56B4E9`, 100 `#D6EDFA` |
| `green` | Bluish green (Delivered, success) | 500 `#009E73`, 800 `#00553E` |
| `red` | Vermillion (errors, high severity, destructive actions) | 500 `#D55E00`, 700 `#963F00` |
| `orange`, `amber` | Orange (medium severity, warnings, exceptions) | 500 `#E69F00`, 800 `#744A00` |
| `yellow` | Low severity | 100 `#FCF4B8`, 800 `#5F5300` |
| `purple` | Reddish purple (Picked up status, destination marker) | 400 `#CC79A7`, 800 `#61304D` |

## Colour is never the only cue

- Status badges carry an icon (dashed circle, calendar, box, arrow, check, cross) and the status name. In transit and Cancelled are solid fills, the others are tints.
- Severity badges show a 1, 2 or 3 bar signal icon plus the label. High is a solid dark fill.
- Error and success messages carry an icon and are announced with `role="alert"` or `role="status"`.
- Active navigation items are bold and underlined, not only coloured.
- Map markers differ by shape: circle (on schedule, origin, current position), diamond (delayed, destination), hollow ring (not tracked yet).
- The status doughnut legend shows counts, and the charts have text alternatives through `aria-label`.

## Contrast (WCAG 2.1, minimum 4.5:1 for text)

| Combination | Ratio |
|---|---|
| White on `indigo-600` (primary button) | 6.17 |
| `gray-500` on white / on page background | 5.43 / 5.09 |
| `gray-700` on white | 10.02 |
| `indigo-600` link on white | 6.17 |
| `blue-800` on `blue-100` | 7.24 |
| `purple-800` on `purple-100` | 8.00 |
| `green-800` on `green-100` | 6.90 |
| `red-800` on `red-100` | 6.96 |
| `orange-800` on `orange-100` | 6.37 |
| `yellow-800` on `yellow-100` | 6.89 |
| White on `red-700` / `gray-700` | 8.0 / 10.02 |

## Colour-blind simulation

Chart and marker colours were checked with the Machado et al. (2009) simulation for protanopia, deuteranopia and tritanopia. The smallest CIE76 distance between any two status colours is 28.4 (normal), 20.7 (protan), 17.9 (deutan) and 16.1 (tritan). A distance above about 10 is clearly distinguishable.

Status chart colours: Created `#C3CDDA`, Booked `#56B4E9`, Picked up `#CC79A7`, In transit `#0A64A8`, Delivered `#009E73`, Cancelled `#46566D`.

## How to check the design yourself

1. **Browser simulation (no install).** Chrome or Edge: open DevTools (`F12`), press `Ctrl+Shift+P`, type `Rendering` and choose *Show Rendering*, then set *Emulate vision deficiencies* to protanopia, deuteranopia, tritanopia or achromatopsia. Check the dashboard chart, status badges, severity bars and map markers on each setting. Status must stay readable through the icon, the label and the bar count, not only the colour.
2. **Greyscale test.** Choose *Achromatopsia* in the same list. If every state can still be told apart, colour is not the only cue.
3. **Contrast.** Lighthouse (DevTools, *Lighthouse*, Accessibility) reports contrast and missing labels; the target is a score of 90 or more.
4. **Keyboard.** Tab through a page: focus must always be visible, and the skip link must appear first.

## Other accessibility details

- Skip-to-content link, visible 3 px focus outline on every interactive element.
- `prefers-reduced-motion` disables transitions.
- Interface font: Figtree with system fallbacks.

## Navigation bar and live ticker

Both appear on every page that uses the authenticated layout (`layouts/app.blade.php`), for every role, so the look and the position never change between screens. Guest pages (login, register) do not show them.

**Coloured menu.** The main bar uses a blue gradient (`indigo-800` to `indigo-600`) with a white wordmark. Each item has its own outline icon and accent colour (dashboard blue, shipments orange, map green, carriers purple, locations yellow, scenarios blue, audit log grey). The current page is a white pill with a stronger icon colour, and is also marked with `aria-current="page"` and semibold text, so the state does not depend on colour. Between 1024 px and 1279 px only the active item shows its label (other items keep a tooltip), below 1024 px the menu collapses into the hamburger panel with icons and labels.

**Ticker (`components/ticker.blade.php`).** A dark strip above the menu with a pulsing LIVE marker and scrolling messages, built by `App\Services\TickerService`:

| Audience | Messages |
|---|---|
| Everyone | welcome line with role, unread notifications, delay thresholds per scenario (read from the database), append-only timeline reminder, map hint |
| Customer | own active shipments, most delayed own shipment, next arrival and ETA, last delivery |
| Admin and operator | network figures (active, delayed, open exceptions), most delayed shipment with scenario, deliveries today |
| Admin only | audit events in the last 24 hours |

Data is scoped with the same rules as the rest of the app (a customer never sees another customer's shipment) and cached per user for 60 seconds.

Accessibility: tone is always paired with an icon (warning triangle, check, clock...), the strip pauses on hover and keyboard focus, has a pause button (WCAG 2.2.2), the duplicate copy used for the seamless loop is `aria-hidden`, and with `prefers-reduced-motion` the animation stops and the strip becomes a horizontally scrollable line.
