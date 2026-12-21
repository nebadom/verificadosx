# verificadosx-app — Portal para Verificados X

**Version 1.8.0** · PHP 7.4+ with curl, zip and simplexml (standard on Plesk). Replaces the public portal at `/verificadosx`.

## What it does
- **Login required** with X (OAuth 1.0a). No "User: Read" call is made, so logins don't use API credits.
  X tokens are never stored: only the account ID and @handle, in a signed cookie that lasts 30 days.
- **Portal**: the full list (live from the first tab of the Google Sheet, 24 h cache), with your session, "Admin" and "Salir" at the top.
- **Mi ficha**: your own row (trend, fiabilidad, section, analysis) if your @handle is on the list. Collapsible; remembers its state per browser.
- **Parlamento** (`parlamento.php`): the list as a hemicycle of seats colored by trend, with a scoreboard by family and category. See below.
- **Admin** (`admin.php`, only for `admins`): who logged in, how many times, first and last visit, whether they're on the current list; "Actualizar datos ahora" button.
- **Light and dark mode** on every page: follows the browser; the moon / sun button switches it and each browser remembers the choice.
- **Stage 2 ready**: `access_mode => 'members'` lets in only the list (not Bajas) + admins + moderators.

## Update (Plesk → File Manager → httpdocs/verificadosx)
Upload the zip's `verificadosx` folder over the current one. The zip has **no `config.php`** (only `config-sample.php`),
so your settings are never overwritten. Check the CHANGELOG "Upgrade note" for any new setting to add by hand.

## First install
1. Upload the `verificadosx` folder to `httpdocs/`.
2. Copy `config-sample.php` as `config.php` and fill it in (X keys, refresh key, a long random `cookie_secret`).
3. In console.x.com → your app → Settings → Authentication settings → Callback URI, add
   `https://nebadom.com/verificadosx/callback.php` → Save changes. App permissions: **Read**.
4. Open `https://nebadom.com/verificadosx/` → Iniciar sesión con X.

## config.php
| Setting | What it does |
|---|---|
| `api_key`, `api_secret` | X app OAuth 1.0a Consumer Keys. |
| `oauth_host` | `https://api.x.com` (change to `https://api.twitter.com` if login gives 404). |
| `access_mode` | `any` (any X account) or `members` (stage 2). |
| `admins`, `moderators` | @handles without "@". |
| `session_days` | Login lasts this long (30). |
| `sheet_id`, `cache_hours` | Google Sheet and how long its data is kept (24 h). |
| `refresh_key` | Same key as the Sheet menu "Actualizar portal en nebadom.com". Unchanged, so the menu keeps working. |
| `cookie_secret` | Signs the login cookies (24+ random characters). Changing it logs everyone out. |
| `avatar_daily` | Avatars downloaded per day (default 20; free unavatar tier is ~25/day per server IP). |
| `avatar_batch` | Avatars requested at the same time by the Admin button (default 10). |
| `unavatar_key` | Optional unavatar key: free up to ~50 avatars per day, then ~US$0.01 each. |

## Files
`index.php` (login screen or portal) · `view.php` (portal page) · `login.php` / `callback.php` / `logout.php` (X login) ·
`parlamento.php` (Parlamento page and votaciones) · `votos.php` (votaciones API) · `data.php` (list JSON, needs login or `refresh_key`) · `avatar.php` (cached avatars) · `admin.php` · `lib.php` (shared code) ·
`config-sample.php` (template for `config.php`) · `storage/` (cache, access log, avatars, votaciones; written by the server).
`config.php`, `lib.php`, `view.php` and everything in `storage/` return 404 if opened from a browser.

## Troubleshooting
| Message | Fix |
|---|---|
| "Falta configurar API Key…" | Paste the keys in `config.php`. |
| "X respondió 403 … Callback URL not approved" | Add `…/verificadosx/callback.php` to the app's Callback URIs (step 5). |
| "X respondió 401" | Wrong keys. |
| Portal shows without login | `index.html` is still there: delete it. |
| "Falta config.php" | Copy `config-sample.php` as `config.php` and fill it in. |
| "Falta cookie_secret" | Put a long random text (24+ characters) in `cookie_secret`. |
| "No se pudo cargar la lista" | Sheet not shared as "Anyone with the link can view", or the `storage/` folder isn't writable. |

## Avatars
- 42 px avatar left of each @handle in the list. Until a photo is available, a circle with the initial in the trend's color.
- The server downloads them from unavatar.io (free, no key) and keeps them in `storage/avatars/`: up to `avatar_daily` per day,
  new members first, then the rest of the list; each one is refreshed after 30 days. ~240 accounts take about 10–12 days.
- Downloads happen right after a visitor loads the list (up to 3 per visit), so nobody waits for them. Visitors get the photos from nebadom.com only.
- **Admin → Cargar avatares ahora** downloads in batches of 10 at the same time (`avatar_batch`), up to today's quota, and answers in under ~45 s. It shows the status (saved, used today, last result).
- **Admin → Actualizar avatares puntuales**: type @handles (space, comma or new line; with or without @). "Actualizar ahora" downloads them right away (batches in parallel, counted in today's quota) and shows the result for each one; "Poner primero en la cola" makes them the next ones to download. Accounts not in this week's list are skipped.
- **Admin → Descargar log de fallos**: a .txt with the last 500 failed attempts (date, account, result, HTTP code, time, content type, size, unavatar IP, connection error and the start of unavatar's answer). Kept in `storage/avatars-log.php`, not reachable from the web.

## Parlamento
- One seat per account of the current list (Nuevos included, Bajas excluded). The number of seats follows the list.
- Seats are grouped left to right: the largest family first, and inside each family its categories from largest to smallest.
- Tap a family or a category in the scoreboard to highlight its seats; tap a seat for its card. ‹ › walk through the seats being shown.
  Close the card with ✕, Esc or a tap on an empty area; with no card open the chamber uses the full width.
- On a computer each seat shows the member's avatar (once downloaded, see Avatars) inside a ring in the category color.
  On phones the seats are too small for photos and show the color only.
- No new settings and no extra calls to X or unavatar: it uses the same `data.php` as the portal.

## Votaciones
- **Open:** admins and moderators (`moderators` in `config.php`) → Parlamento → "+ Nueva votación" → topic → Abrir votación.
  The seats are the active list of that day.
- **Vote:** each member opens the votación and picks Afirmativo, Negativo or Abstención; they can change it until it closes.
  Accounts that aren't on that day's list can look but not vote.
- **While open** everyone sees which seats already voted (highlighted, with a faint wave) but nobody, admins included, sees what they voted. **Close** (admins and moderators)
  shows every seat's vote and the result: approved if Afirmativos > Negativos (abstentions don't count).
- **Delete** (admins only) removes the votación and all its votes for good.
- To back up the votes, download `storage/vot-*.php` and `storage/votaciones.php`.

## Login method: OAuth 1.0a or 2.0 (`'oauth'` in config.php)
| | `'1.0a'` (default) | `'2.0'` |
|---|---|---|
| Cost per login | US$0 (the @handle comes with the login) | ~US$0.01 (one `GET /2/users/me`) |
| On phones | Opens X's login page in the browser (asks for the X password if the browser isn't signed in to x.com) | Can open the X app directly (one tap if it's signed in) |
| Keys | `api_key`, `api_secret` (OAuth 1.0a Consumer Keys) | `client_id`, `client_secret` (OAuth 2.0 keys) |
| Callback URI | `…/verificadosx/callback.php` | the same one |

To try 2.0: in console.x.com → your app → Keys and tokens, copy the OAuth 2.0 **Client ID** and **Client Secret** into
`config.php`, set `'oauth' => '2.0'`, save, log out of the portal and log in again. To go back, set `'1.0a'`.
With 2.0 the X token is used once to read your @handle and revoked right away; nothing from X is stored but the ID and @handle.
Known X issue (reported by Auth0): on some phones with the X app installed, X may stay in the app's feed instead of
returning to the portal. If that happens, go back to `'1.0a'`.
