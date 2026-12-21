# Changelog

Project: verificadosx-app (formerly "verificadosx-panel" and "verificadosx-follow-test").
Format: [Keep a Changelog](https://keepachangelog.com/), versioning: [SemVer](https://semver.org/).

## [1.8.0] - 2026-12-21

### Added
- Admin → "Actualizar avatares puntuales": a text box for @handles (space, comma or new line, with or without @)
  and two buttons:
  - "Actualizar ahora": downloads those avatars right away (batches of 10 in parallel, counted in today's quota,
    page under ~45 s; anything left goes first in the queue) and lists the result for each account.
  - "Poner primero en la cola": the next downloads (visits or "Cargar avatares ahora") start with them.
  Accounts not in this week's list are skipped and reported.

## [1.7.1] - 2026-12-21

### Added
- Admin shows the running code version, when `config.php` was last changed, the login method and the daily avatar
  quota, so it's easy to spot files uploaded to the wrong folder.
- Setting `avatar_batch` (optional, default 10).

### Changed
- Avatars are downloaded in batches of 10 at the same time (curl_multi) instead of one by one: 10 working accounts
  take under a second, and 10 that don't answer take 20 s in total instead of 200 s.
- `config.php` is always read fresh, even if PHP's OPcache still holds an older copy.

## [1.7.0] - 2026-12-21

### Added
- Avatar failure log for debugging: every attempt that isn't a downloaded photo is saved with date, account, result,
  HTTP code, duration, content type, size, unavatar's IP, connection error and the first 200 characters of unavatar's
  answer. Keeps the newest 500 lines (`storage/avatars-log.php`, protected).
- Admin: "Descargar log de fallos (N)" link next to the avatar status; downloads it as a .txt (admins only).

## [1.6.3] - 2026-12-21

### Fixed
- Admin "Cargar avatares ahora" could take longer than the web server's ~60 s limit and show "504 Gateway Time-out".
  It now waits at most 10 s for another running download and starts no new download after ~25 s, so the page
  answers in under ~45 s. If accounts are still pending, press the button again.

### Changed
- Timeout per avatar: 20 s (was 25 s in 1.6.1–1.6.2).

## [1.6.2] - 2026-12-21

### Fixed
- Avatars: 401 (bad unavatar key) and 402 (no credit) now stop downloads for the day instead of marking every
  account as "sin foto" for a week. Only 404/410 count as "sin foto"; other codes (403, 5xx, timeouts) are retried later.

## [1.6.1] - 2026-12-21

### Fixed
- Avatars: an account that kept failing on unavatar (5xx, timeout) was retried first on every visit, used up the
  daily quota and blocked the rest of the queue. Failures are now remembered and retried later with a growing wait
  (1 h, 2 h, 4 h… up to 7 days) while the other accounts keep downloading.
- Admin "Cargar avatares ahora" answered "0 descargados, 0 sin foto, 0 con error" when another download was running.
  It now waits up to 30 s for it, and says so if it's still busy.

### Changed
- Avatars: 4xx answers (account doesn't exist or is suspended) count as "sin foto" and are retried weekly.
  Timeout per avatar raised from 10 s to 25 s.
- Admin avatar status shows the exact unavatar answer (HTTP code or connection error) and how many accounts are waiting to retry.
- `config-sample.php` reorganized: login method and OAuth 2.0 keys first, then the OAuth 1.0a keys.
- Placeholder keys like `TU_CLIENT_ID` are detected and reported as missing.

### Upgrade note
- Nothing to change in your `config.php`.

## [1.6.0] - 2026-12-19

### Added
- Optional OAuth 2.0 login (`'oauth' => '2.0'` in config.php): PKCE + confidential client, scopes `users.read tweet.read`.
  It can open the X app on phones. It reads the @handle with one `GET /2/users/me` (~US$0.01 per login, "User: Read")
  and revokes the token right after. OAuth 1.0a stays the default (free).
- `callback.php` handles both methods, so the X app's Callback URI doesn't change.
- Clear message when the keys of the selected method are missing.

### Upgrade note
- Nothing to do to keep OAuth 1.0a. To try 2.0, add to your `config.php` (before `'cookie_secret'`):
  `'oauth' => '2.0',`
  `'client_id' => 'YOUR_CLIENT_ID',`
  `'client_secret' => 'YOUR_CLIENT_SECRET',`
  (console.x.com → your app → Keys and tokens → OAuth 2.0). Set `'oauth' => '1.0a'` to go back.

## [1.5.4] - 2026-12-19

### Added
- Parlamento: the member card closes with its ✕ button, the Esc key, or a tap on an empty part of the chamber area.
  Focus goes back to the seat it showed.

### Changed
- The Parlamento opens with no card: tap a seat to see it (your own seat keeps its light-blue ring).
- While no card is open, the chamber takes the full width (bigger seats on a computer). During an open votación
  "Tu voto" and the admin buttons stay visible on the side, card or no card.

## [1.5.3] - 2026-12-18

### Changed
- Wave on voted seats is smoother and a bit faster: 2.6 s cycle (was 3.6 s), fades in instead of popping, eases out
  as it grows, and no pause between waves.

## [1.5.2] - 2026-12-18

### Changed
- Open votaciones show who already voted, not what: gray seat = still to vote, highlighted seat (white in dark mode,
  ink in light mode) = already voted. Your own seat is marked as soon as you vote; the others with the 30-second refresh.
  The seat card says "Ya votó" / "Todavía no votó". What each seat voted still shows only when the votación is closed.

### Added
- A faint, staggered wave around the seats that already voted while the votación is open. Off with "reduce motion".

## [1.5.1] - 2026-12-18

### Added
- "+ Nueva votación" has a Cancelar button (Esc works too): it closes the form and clears the topic.
- Parlamento: the "Bancas por bloque" band can be hidden. Hidden, it shows one line with the five families
  (still tappable to highlight their seats); each browser remembers whether you hid it.

## [1.5.0] - 2026-12-18

### Added
- **Votaciones** in the Parlamento (`parlamento.php?v=ID`, API in `votos.php`).
  - Admins and moderators open a votación with a topic ("+ Nueva votación") and close it. Only admins can delete one.
  - Seats are the active list (Nuevos included, Bajas excluded) on the day it was opened, so later list changes don't move them.
  - Each member votes Afirmativo, Negativo or Abstención from their own seat, and can change it until it closes.
  - While open, everyone sees only how many voted (it refreshes every 30 s). When closed, every seat shows its vote
    (green / red / light blue, empty ring = didn't vote), with the result and totals at the top.
  - Rule: "más de la mitad de los votos emitidos" = Afirmativos > Negativos (abstentions don't count; a tie is Negativo).
  - Tap Afirmativos, Negativos, Abstenciones or No votaron to highlight those seats.
- Row of sessions under the Parlamento header: Composición and each votación (green dot = open).

### Security
- One vote per seat and per X account: a seat is tied to the X account ID that first voted with it, and an account that
  changes its @handle can't vote again with another seat. Every POST carries a token tied to the login.
- Votes are stored in `storage/vot-<id>.php` (one file per votación, locked on every write) and `storage/votaciones.php`
  (index), both blocked from the browser like the rest of `storage/`.

## [1.4.0] - 2026-12-18

### Added
- Light and dark mode on every page (login and errors, portal, Parlamento, Admin). It follows the browser by default.
- Theme switch (moon / sun) in each header and on the login screen. It flips the mode and every page of the portal
  remembers it in that browser; switching back to the browser's own mode returns to "follow the browser".
  The saved mode is applied before the page is drawn, so there is no flash.
- Admin: "Parlamento" link in the header.

### Changed
- Portal header (title, session, composition bar, buttons) is light in light mode; it was always dark.
- Parlamento follows the theme. Light mode uses its own seat palette (the palest tones on dark become the deepest
  on light) so every seat shows against the light ground. The session strip keeps its Diputados look in both modes.
- Login and error screens follow the theme; they were always dark.

## [1.3.0] - 2026-12-18

### Added
- **Parlamento** (`parlamento.php`, same login): the active list (no Bajas) as a Diputados-style hemicycle, one seat per account.
  - Scoreboard with the 15 categories grouped by family. Families go from largest to smallest, left to right, and so do the categories inside each one.
  - Tap a family or a category to highlight its seats. Tap a seat to open its card (avatar, trend, ámbito, fiabilidad, section,
    analysis, base, link to X); ‹ › move to the previous or next seat within the current highlight.
  - Seats show the cached avatar inside a ring in the category color when the seat is at least ~22 px (computer); smaller
    screens show plain colored seats. Your own seat has a light-blue ring and opens selected.
  - Bottom strip with the session title and the list date.
- "Parlamento" button in the portal header.

### Changed
- Rows whose Tendencia isn't one of the 15 categories (or is empty) sit with "Sin datos / señal débil" in the Parlamento;
  their card shows the text from the Sheet.

## [1.2.2] - 2026-12-18

### Changed
- "Mi ficha" starts open the first time; after that, each browser remembers if you closed it.

## [1.2.1] - 2026-12-18

### Added
- Admin: "Cargar avatares ahora" button (downloads the rest of today's quota at once) and avatar status
  (how many are saved, how many were used today, result of the last download).

### Changed
- "Mi ficha" is collapsible: closed it's a single line (title, trend chip, fiabilidad); open shows section, ámbito,
  analysis and base. Starts closed; each browser remembers how you left it.

## [1.2.0] - 2026-12-18

### Added
- Avatars: 42 px photo left of each @handle in the list, with an initial in the trend color as fallback.
  Downloaded for free from unavatar.io by the server (up to 20 per day, new members first, refreshed every 30 days),
  cached in `storage/avatars/` and served by `avatar.php` (logged-in users only).
- Clear messages when `config.php` is missing or `cookie_secret` is empty or too short.
- Settings `avatar_daily` and `unavatar_key` (optional).

### Changed
- The zip ships `config-sample.php` instead of `config.php`: updating never overwrites your settings.
- On phones, the trend chip lines up with the account name.

### Removed
- `test-follow/` (cost test done: `friendships/lookup` isn't available on the pay-per-use plan; v2 would cost US$0.01 per account).

### Upgrade note
- Delete the `test-follow` folder from the server if it's still there.
- Optional: add to your `config.php` (defaults are used if you don't):
  `'avatar_daily' => 20,` and `'unavatar_key' => '',`

## [1.1.0] - 2026-12-18

### Added
- `test-follow/`: one-shot cost test for `GET 1.1/friendships/lookup` with 100 accounts of the list (admins only), result counts by status (mutual / you follow / follows you / none).

### Changed
- Single project name and version for everything: `verificadosx-app`. File headers show the app version.

### Upgrade note
- Keep your current `config.php` (don't overwrite it).
- Add `https://nebadom.com/verificadosx/test-follow/callback.php` to the X app's Callback URIs. Set a spending limit before testing.

## [1.0.0] - 2026-12-17

### Added
- "Iniciar sesión con X" (OAuth 1.0a, no API credits used) required for the whole portal; signed 30-day cookie, X tokens not stored.
- "Mi ficha" for the logged-in account.
- Admin view (`admin.php`) for `admins`: access log (logins, first and last visit, on the list or not) and "Actualizar datos ahora".
- Roles (admin / moderador / miembro) and `access_mode` (`any` now, `members` for stage 2).
- Protected storage (`storage/*.php`) for the data cache and the access log.

### Changed
- `data.php` now needs a logged-in user, or the `refresh_key` (the Sheet menu keeps working with the same key and URL).
- Portal page moved from `index.html` to `index.php` + `view.php`; "Ver planilla" link removed.

### Removed
- Public access to the portal and its data.

### Upgrade note
- Delete the old `index.html` and `cache/` folder, paste the X keys in `config.php`, and add
  `https://nebadom.com/verificadosx/callback.php` to the X app's Callback URIs (see README).
