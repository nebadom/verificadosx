<?php
/**
 * Portal para Verificados X — shared code (verificadosx-app v1.8.0)
 * Config, login cookie, "Sign in with X" (OAuth 1.0a), roles, Google Sheet data + cache, access log.
 */
if (!defined('VXP')) { http_response_code(404); exit; }

const VXP_VERSION = '1.8.0';
const VXP_STORAGE = __DIR__ . '/storage';
const VXP_GUARD   = "<?php http_response_code(404); exit; ?>\n"; // first line of every storage file

date_default_timezone_set('America/Argentina/Buenos_Aires');

/* ------------------------------------------------------------------ config */

function cfg($key = null) {
  static $c = null;
  if ($c === null) {
    if (!is_file(__DIR__ . '/config.php')) {
      fail('Falta config.php: copiá config-sample.php como config.php y completá las claves.');
    }
    // Read config.php fresh even if PHP's OPcache still holds an older copy.
    if (function_exists('opcache_invalidate')) @opcache_invalidate(__DIR__ . '/config.php', true);
    $c = require __DIR__ . '/config.php';
    if (strlen((string)($c['cookie_secret'] ?? '')) < 24 || strpos((string)$c['cookie_secret'], 'PEGAR') === 0) {
      fail('Falta cookie_secret en config.php: poné un texto largo y aleatorio (24 caracteres o más).');
    }
    if (($c['oauth'] ?? '1.0a') === '2.0') {
      if (empty($c['client_id']) || empty($c['client_secret']) || preg_match('/^(PEGAR|TU_)/', (string)$c['client_id']) || preg_match('/^(PEGAR|TU_)/', (string)$c['client_secret'])) {
        fail('Falta configurar Client ID y Client Secret (OAuth 2.0) en config.php.');
      }
    } elseif (empty($c['api_key']) || preg_match('/^(PEGAR|TU_)/', (string)$c['api_key'])) {
      fail('Falta configurar API Key y API Secret en config.php.');
    }
  }
  return $key === null ? $c : ($c[$key] ?? null);
}

function base_url() { return 'https://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/'; }
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function lc($s) { return strtolower(ltrim(trim((string)$s), '@')); }

/* ------------------------------------------------------------------ storage (PHP-guarded JSON) */

function store_read($name) {
  $f = VXP_STORAGE . '/' . $name . '.php';
  if (!is_file($f)) return null;
  $raw = file_get_contents($f);
  return json_decode(substr($raw, strlen(VXP_GUARD)), true);
}

function store_write($name, $data) {
  if (!is_dir(VXP_STORAGE)) @mkdir(VXP_STORAGE, 0755, true);
  $f = VXP_STORAGE . '/' . $name . '.php';
  file_put_contents($f, VXP_GUARD . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

/** Read-modify-write under an exclusive lock. */
function store_update($name, callable $fn) {
  if (!is_dir(VXP_STORAGE)) @mkdir(VXP_STORAGE, 0755, true);
  $lock = fopen(VXP_STORAGE . '/' . $name . '.lock', 'c');
  flock($lock, LOCK_EX);
  $data = store_read($name) ?: [];
  $data = $fn($data);
  store_write($name, $data);
  flock($lock, LOCK_UN);
  fclose($lock);
  return $data;
}

/* ------------------------------------------------------------------ login cookie (signed, 30 days) */

const VXP_COOKIE = 'vxp_auth';

function cookie_path() { return rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/'; }

function sign($payload) { return hash_hmac('sha256', $payload, cfg('cookie_secret')); }

function set_auth($user) {
  $user['exp'] = time() + (int)cfg('session_days') * 86400;
  $p = rtrim(strtr(base64_encode(json_encode($user)), '+/', '-_'), '=');
  setcookie(VXP_COOKIE, $p . '.' . sign($p), ['expires' => $user['exp'], 'path' => cookie_path(),
    'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
}

function clear_auth() {
  setcookie(VXP_COOKIE, '', ['expires' => time() - 3600, 'path' => cookie_path(), 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
}

/** Returns ['id','handle','exp'] or null. */
function current_user() {
  $c = $_COOKIE[VXP_COOKIE] ?? '';
  if (!$c || strpos($c, '.') === false) return null;
  [$p, $sig] = explode('.', $c, 2);
  if (!hash_equals(sign($p), $sig)) return null;
  $u = json_decode(base64_decode(strtr($p, '-_', '+/')), true);
  if (!$u || empty($u['handle']) || ($u['exp'] ?? 0) < time()) return null;
  return $u;
}

/* ------------------------------------------------------------------ roles + access */

function role_of($handle) {
  $h = lc($handle);
  if (in_array($h, array_map('lc', (array)cfg('admins')), true)) return 'admin';
  if (in_array($h, array_map('lc', (array)cfg('moderators')), true)) return 'moderador';
  return 'miembro';
}

/** Row of the list for this handle (or null). */
function find_member($handle, $data) {
  $h = lc($handle);
  foreach (($data['rows'] ?? []) as $r) if (lc($r['h']) === $h) return $r;
  return null;
}

/** Stage 1: any X account. Stage 2 ('members'): list (not Bajas) + admins + moderators. */
function may_enter($handle) {
  if (cfg('access_mode') !== 'members') return true;
  if (role_of($handle) !== 'miembro') return true;
  $m = find_member($handle, get_data());
  return $m && $m['s'] !== 'bajas';
}

/** Page guard: returns the user, or sends them to the login screen. */
function require_user() {
  $u = current_user();
  if (!$u) { header('Location: ' . base_url()); exit; }
  if (!may_enter($u['handle'])) { clear_auth(); fail('Tu cuenta @' . $u['handle'] . ' no figura en la lista de Verificados X.'); }
  $u['role'] = role_of($u['handle']);
  return $u;
}

/* ------------------------------------------------------------------ access log */

function log_login($u) {
  store_update('access', function ($d) use ($u) {
    $k = lc($u['handle']);
    $e = $d[$k] ?? ['handle' => $u['handle'], 'id' => $u['id'], 'first' => date('c'), 'logins' => 0, 'last_seen' => null];
    $e['handle'] = $u['handle'];
    $e['logins']++;
    $e['last_login'] = date('c');
    $e['last_seen'] = date('c');
    $d[$k] = $e;
    return $d;
  });
}

/** Updates "last seen" at most once an hour per user. */
function log_seen($u) {
  $k = lc($u['handle']);
  $d = store_read('access') ?: [];
  if (isset($d[$k]['last_seen']) && time() - strtotime($d[$k]['last_seen']) < 3600) return;
  store_update('access', function ($d) use ($k, $u) {
    if (!isset($d[$k])) $d[$k] = ['handle' => $u['handle'], 'id' => $u['id'], 'first' => date('c'), 'logins' => 0];
    $d[$k]['last_seen'] = date('c');
    return $d;
  });
}

/* ------------------------------------------------------------------ OAuth 1.0a ("Sign in with X") */

function oenc($s) { return str_replace('%7E', '~', rawurlencode((string)$s)); }

function oauth_signature($method, $url, array $params, $consumer_secret, $token_secret = '') {
  $enc = [];
  foreach ($params as $k => $v) $enc[oenc($k)] = oenc($v);
  ksort($enc, SORT_STRING);
  $pairs = [];
  foreach ($enc as $k => $v) $pairs[] = $k . '=' . $v;
  $base = strtoupper($method) . '&' . oenc($url) . '&' . oenc(implode('&', $pairs));
  return base64_encode(hash_hmac('sha1', $base, oenc($consumer_secret) . '&' . oenc($token_secret), true));
}

function oauth_post($path, array $extra, $token_secret = '') {
  $url = rtrim(cfg('oauth_host'), '/') . $path;
  $o = array_merge([
    'oauth_consumer_key' => cfg('api_key'), 'oauth_nonce' => bin2hex(random_bytes(16)),
    'oauth_signature_method' => 'HMAC-SHA1', 'oauth_timestamp' => (string)time(), 'oauth_version' => '1.0',
  ], $extra);
  $o['oauth_signature'] = oauth_signature('POST', $url, $o, cfg('api_secret'), $token_secret);
  $parts = [];
  foreach ($o as $k => $v) $parts[] = oenc($k) . '="' . oenc($v) . '"';
  $ch = curl_init($url);
  curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => '', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => ['Authorization: OAuth ' . implode(', ', $parts), 'Content-Type: application/x-www-form-urlencoded']]);
  $body = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $err = curl_error($ch);
  curl_close($ch);
  if ($body === false) fail('No se pudo conectar con X: ' . $err);
  if ($code !== 200) fail("X respondió $code: " . substr(strip_tags($body), 0, 300));
  parse_str($body, $out);
  return $out;
}

/* ------------------------------------------------------------------ OAuth 2.0 ("Log in with X", PKCE) */
// Optional, set 'oauth' => '2.0' in config.php. The login itself is free, but knowing who logged in
// needs GET /2/users/me, billed as one "User: Read" (~US$0.01) per login. The token is revoked right after.

function oauth_mode() { return cfg('oauth') === '2.0' ? '2.0' : '1.0a'; }

function b64url($bin) { return rtrim(strtr(base64_encode($bin), '+/', '-_'), '='); }

function oauth2_authorize_url($state, $verifier) {
  $q = [
    'response_type' => 'code', 'client_id' => cfg('client_id'), 'redirect_uri' => base_url() . 'callback.php',
    'scope' => 'users.read tweet.read', 'state' => $state,
    'code_challenge' => b64url(hash('sha256', $verifier, true)), 'code_challenge_method' => 'S256',
  ];
  return (cfg('oauth2_authorize') ?: 'https://x.com/i/oauth2/authorize') . '?' . http_build_query($q, '', '&', PHP_QUERY_RFC3986);
}

/** POST to the OAuth 2.0 token endpoints with the confidential client's Basic auth. */
function oauth2_post($path, array $fields) {
  $ch = curl_init('https://api.x.com' . $path);
  curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($fields, '', '&'), CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded',
    'Authorization: Basic ' . base64_encode(rawurlencode(cfg('client_id')) . ':' . rawurlencode(cfg('client_secret')))]]);
  $body = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $err = curl_error($ch);
  curl_close($ch);
  return [$code, $body, $err];
}

/** Code → access token → {id, handle}. Throws nothing: calls fail() with a readable message. */
function oauth2_user($code, $verifier) {
  [$st, $body, $err] = oauth2_post('/2/oauth2/token', ['grant_type' => 'authorization_code', 'code' => $code,
    'redirect_uri' => base_url() . 'callback.php', 'code_verifier' => $verifier, 'client_id' => cfg('client_id')]);
  if ($body === false) fail('No se pudo conectar con X: ' . $err);
  $t = json_decode($body, true);
  if ($st !== 200 || empty($t['access_token'])) fail("X respondió $st al pedir el acceso: " . substr(strip_tags($body), 0, 300));
  $token = $t['access_token'];

  $ch = curl_init('https://api.x.com/2/users/me');
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token]]);
  $mb = curl_exec($ch);
  $mc = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  oauth2_post('/2/oauth2/revoke', ['token' => $token, 'token_type_hint' => 'access_token', 'client_id' => cfg('client_id')]); // best effort
  $me = json_decode((string)$mb, true);
  if ($mc !== 200 || empty($me['data']['id']) || empty($me['data']['username'])) {
    fail("X respondió $mc al pedir tu usuario: " . substr(strip_tags((string)$mb), 0, 300));
  }
  return ['id' => (string)$me['data']['id'], 'handle' => (string)$me['data']['username']];
}

/* ------------------------------------------------------------------ Google Sheet data */

function get_data($force = false) {
  $c = store_read('data');
  $ttl = (int)cfg('cache_hours') * 3600;
  if (!$force && $c && isset($c['fetched']) && time() - $c['fetched'] < $ttl) return $c['data'];
  try {
    $data = sheet_fetch(cfg('sheet_id'));
    if (empty($data['rows'])) throw new Exception('La primera pestaña está vacía.');
    store_write('data', ['fetched' => time(), 'data' => $data]);
    return $data;
  } catch (Exception $e) {
    if ($c) { $c['data']['stale'] = $e->getMessage(); return $c['data']; }
    return ['error' => $e->getMessage()];
  }
}

function sheet_fetch($id) {
  $ch = curl_init('https://docs.google.com/spreadsheets/d/' . rawurlencode($id) . '/export?format=xlsx');
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 30,
    CURLOPT_USERAGENT => 'VerificadosPortal/' . VXP_VERSION]);
  $body = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
  curl_close($ch);
  if ($body === false || $code !== 200 || substr($body, 0, 2) !== 'PK') {
    throw new Exception(stripos($type, 'html') !== false
      ? 'La planilla no es pública (compartila como "Cualquiera con el link puede ver").'
      : ($code ? "Google respondió $code." : 'No se pudo conectar con Google.'));
  }
  $tmp = tempnam(sys_get_temp_dir(), 'vx');
  file_put_contents($tmp, $body);
  try { [$name, $rows] = xlsx_first_sheet($tmp); } finally { @unlink($tmp); }
  return build_rows($name, $rows);
}

function xlsx_col($ref) {
  if (!preg_match('/^[A-Z]+/', $ref, $m)) return -1;
  $n = 0;
  foreach (str_split($m[0]) as $ch) $n = $n * 26 + (ord($ch) - 64);
  return $n - 1;
}

function xlsx_text($si) {
  if (isset($si->t)) return (string)$si->t;
  $s = '';
  foreach ($si->r as $r) $s .= (string)$r->t;
  return $s;
}

/** [tab name, rows A–H] of the leftmost sheet of an .xlsx file. */
function xlsx_first_sheet($path) {
  $zip = new ZipArchive();
  if ($zip->open($path) !== true) throw new Exception('No se pudo abrir el archivo de Google.');
  $wb = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
  $first = $wb->sheets->sheet[0];
  $name = (string)$first['name'];
  $rid = (string)$first->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
  $target = '';
  foreach (simplexml_load_string($zip->getFromName('xl/_rels/workbook.xml.rels'))->Relationship as $rel) {
    if ((string)$rel['Id'] === $rid) $target = (string)$rel['Target'];
  }
  $target = ltrim(preg_replace('#^/?xl/#', '', $target), '/');
  $strings = [];
  $ssx = $zip->getFromName('xl/sharedStrings.xml');
  if ($ssx) foreach (simplexml_load_string($ssx)->si as $si) $strings[] = xlsx_text($si);
  $sx = simplexml_load_string($zip->getFromName('xl/' . $target));
  $zip->close();
  $rows = [];
  foreach ($sx->sheetData->row as $row) {
    $vals = array_fill(0, 8, '');
    foreach ($row->c as $c) {
      $i = xlsx_col((string)$c['r']);
      if ($i < 0 || $i > 7) continue;
      $t = (string)$c['t'];
      $v = $t === 's' ? ($strings[(int)$c->v] ?? '') : ($t === 'inlineStr' ? xlsx_text($c->is) : (string)$c->v);
      $vals[$i] = trim($v);
    }
    $rows[] = $vals;
  }
  return [$name, $rows];
}

/** Raw rows → portal records. Rows with text only in A ("NUEVOS INGRESOS", "BAJAS") set the section. */
function build_rows($name, $rows) {
  $out = [];
  $sec = 'lista';
  foreach (array_slice($rows, 1) as $x) {
    $h = trim(ltrim($x[0], '@'));
    if ($h === '') continue;
    if (implode('', array_slice($x, 1)) === '') {
      $u = mb_strtoupper($h);
      if (strpos($u, 'NUEVO') !== false) $sec = 'nuevos';
      elseif (strpos($u, 'BAJA') !== false) $sec = 'bajas';
      continue;
    }
    $out[] = ['h' => $h, 'n' => $x[1], 'u' => $x[2] ?: 'https://x.com/' . $h, 't' => $x[3], 'a' => $x[4],
      'd' => $x[5], 'f' => $x[6], 'b' => $x[7], 's' => $sec];
  }
  return ['tab' => $name, 'updated' => date('c'), 'rows' => $out];
}

/* ------------------------------------------------------------------ avatars (unavatar.io, cached on this server) */

const VXP_AVATARS = VXP_STORAGE . '/avatars';

function valid_handle($h) { return (bool)preg_match('/^[A-Za-z0-9_]{1,15}$/', (string)$h); }
function avatar_file($handle) { return VXP_AVATARS . '/' . lc($handle) . '.img'; }

/** Map lc(handle) => version (file mtime) of avatars available on this server. */
function avatar_index() {
  $out = [];
  foreach ((glob(VXP_AVATARS . '/*.img') ?: []) as $f) $out[basename($f, '.img')] = filemtime($f);
  return $out;
}

/**
 * Downloads a few missing/old avatars. Called after a data.php response.
 * Free unavatar tier: ~25 lookups per day per server IP, so the daily budget is small (config 'avatar_daily', default 20).
 * Order: missing ones first (Nuevos, then the list, then Bajas), then refresh the oldest (> 30 days).
 */
/**
 * $max downloads at most; $wait seconds to wait for another running download; $deadline seconds in total
 * (no new download starts after it, so a page never hits the web server's ~60 s timeout).
 */
function avatars_tick($data, $max = 3, $wait = 0, $deadline = 45) {
  $t0 = time();
  $sum = ['ok' => 0, 'none' => 0, 'error' => 0, 'limit' => 0, 'busy' => 0];
  if (empty($data['rows'])) return $sum;
  if (!is_dir(VXP_AVATARS)) @mkdir(VXP_AVATARS, 0755, true);
  $lock = @fopen(VXP_STORAGE . '/avatars.lock', 'c');
  if (!$lock) { $sum['error']++; return $sum; }
  // Another request may be downloading: background ticks give up at once; the admin button waits up to $wait seconds.
  $until = time() + $wait;
  while (!flock($lock, LOCK_EX | LOCK_NB)) {
    if (time() >= $until) { fclose($lock); $sum['busy'] = 1; return $sum; }
    usleep(500000);
  }
  $meta = store_read('avatars') ?: [];
  $today = date('Y-m-d');
  if (($meta['day'] ?? '') !== $today) { $meta['day'] = $today; $meta['used'] = 0; }
  $items = $meta['items'] ?? [];
  $budget = (int)(cfg('avatar_daily') ?: 20);
  $now = time();
  $todo = [];
  $order = ['nuevos' => 0, 'lista' => 1, 'bajas' => 2];
  foreach ($data['rows'] as $r) {
    $k = lc($r['h']);
    if (!valid_handle($k)) continue;
    $it = $items[$k] ?? null;
    if (!empty($it['force'])) $prio = -1;                                       // marked by an admin: first
    elseif (!$it) $prio = 0;                                                    // never tried
    elseif (!empty($it['err'])) {                                               // failed: back off 1h, 2h, 4h… up to 7 days
      if ($now - $it['at'] < min(7 * 86400, 3600 * (2 ** min(8, max(0, (int)$it['fails'] - 1))))) continue;
      $prio = 3;
    }
    elseif ($it['ok'] && $now - $it['at'] > 30 * 86400) $prio = 1;              // refresh monthly
    elseif (!$it['ok'] && $now - $it['at'] > 7 * 86400) $prio = 2;              // retry "no avatar" weekly
    else continue;
    $todo[] = [$prio, $order[$r['s']] ?? 1, $it['at'] ?? 0, $k];
  }
  sort($todo);
  $todo = array_slice($todo, 0, $max);
  $batchSize = (int)(cfg('avatar_batch') ?: 10);
  while ($todo) {
    if ($meta['used'] >= $budget) break;
    if (time() - $t0 > $deadline - 20) break;              // not enough time left for one more batch (up to 20 s)
    $n = min($batchSize, $budget - $meta['used'], count($todo));
    $batch = array_map(fn($t) => $t[3], array_splice($todo, 0, $n));
    $meta['used'] += count($batch);
    $stop = false;
    foreach (avatar_download_many($batch) as $k => [$res, $why, $info]) {   // all at once, in parallel
      $sum[$res]++;
      if (avatar_apply($meta, $items, $k, $res, $why, $info, $now)) $stop = true;
    }
    if ($stop) { $meta['used'] = $budget; break; }
  }
  $meta['items'] = $items;
  store_write('avatars', $meta);
  flock($lock, LOCK_UN);
  fclose($lock);
  return $sum;
}

/**
 * Returns [result, detail]. result: 'ok' | 'none' (404/410: no avatar or account gone) |
 * 'limit' (401 bad key, 402 no credit, 429 rate limit: stop for today) | 'error' (timeout, connection, other codes: retry later). detail: HTTP code or curl error, for the admin status.
 */
function avatar_curl($handle) {
  $ch = curl_init('https://unavatar.io/x/' . rawurlencode($handle) . '?fallback=false');
  $hdr = ['Accept: image/*'];
  if (cfg('unavatar_key')) $hdr[] = 'x-api-key: ' . cfg('unavatar_key');
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => $hdr, CURLOPT_USERAGENT => 'VerificadosPortal/' . VXP_VERSION]);
  return $ch;
}

/** Records one download result in the avatar state. Returns true when unavatar asked to stop for today. */
function avatar_apply(&$meta, &$items, $k, $res, $why, $info, $now) {
  if ($res !== 'ok') avatar_log($k, $res, $why, $info);
  $meta['last'] = ['at' => date('c'), 'result' => $res, 'handle' => $k, 'why' => $why];
  if ($res === 'limit') return true;                     // don't mark the account: it wasn't its fault
  if ($res === 'error') {                                // remember it so it doesn't block the queue
    $items[$k] = ['at' => $now, 'ok' => false, 'err' => true, 'fails' => (int)($items[$k]['fails'] ?? 0) + 1, 'why' => $why];
    return false;
  }
  $items[$k] = ['at' => $now, 'ok' => $res === 'ok'];   // also clears a 'force' mark
  return false;
}

/** "@a, b c" → ['a', 'b', 'c'] (lowercase, valid X handles only, no repeats). */
function parse_handles($text) {
  $out = [];
  foreach (preg_split('/[\s,;]+/', (string)$text) as $h) {
    $h = lc($h);
    if ($h !== '' && valid_handle($h)) $out[$h] = true;
  }
  return array_keys($out);
}

/**
 * Admin: refresh the avatars of some accounts. $now = true downloads them right away (batches in parallel,
 * counted in today's quota, page under ~45 s); false marks them to go first in the queue.
 * Returns ['busy' => bool, 'rows' => [[handle, label]]]. Accounts not in this week's list are skipped.
 */
function avatars_force(array $handles, $data, $now) {
  $inList = [];
  foreach (($data['rows'] ?? []) as $r) $inList[lc($r['h'])] = $r['h'];
  $rows = [];
  $go = [];
  foreach ($handles as $h) {
    if (!isset($inList[$h])) $rows[$h] = [$h, 'no está en la lista de esta semana'];
    else $go[] = $h;
  }
  if (!$go) return ['busy' => false, 'rows' => array_values($rows)];

  $lock = @fopen(VXP_STORAGE . '/avatars.lock', 'c');
  $until = time() + 10;
  while (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    if (!$lock || time() >= $until) { if ($lock) fclose($lock); return ['busy' => true, 'rows' => array_values($rows)]; }
    usleep(500000);
  }
  if (!is_dir(VXP_AVATARS)) @mkdir(VXP_AVATARS, 0755, true);
  $meta = store_read('avatars') ?: [];
  if (($meta['day'] ?? '') !== date('Y-m-d')) { $meta['day'] = date('Y-m-d'); $meta['used'] = 0; }
  $items = $meta['items'] ?? [];
  $t0 = time();

  if (!$now) {
    foreach ($go as $h) { $items[$h] = ($items[$h] ?? ['at' => 0, 'ok' => false]) + []; $items[$h]['force'] = true; $rows[$h] = [$inList[$h], 'primera en la cola']; }
  } else {
    $labels = ['ok' => 'actualizada ✓', 'none' => 'sin foto', 'error' => 'error con unavatar', 'limit' => 'unavatar frenó las descargas por hoy'];
    $batchSize = (int)(cfg('avatar_batch') ?: 10);
    while ($go) {
      if (time() - $t0 > 25) {                           // no time for another batch: queue the rest
        foreach ($go as $h) { $items[$h] = ($items[$h] ?? ['at' => 0, 'ok' => false]); $items[$h]['force'] = true; $rows[$h] = [$inList[$h], 'quedó primera en la cola (no hubo tiempo)']; }
        break;
      }
      $batch = array_splice($go, 0, $batchSize);
      $meta['used'] += count($batch);
      $stop = false;
      foreach (avatar_download_many($batch) as $h => [$res, $why, $info]) {
        if (avatar_apply($meta, $items, $h, $res, $why, $info, time())) $stop = true;
        $rows[$h] = [$inList[$h], $labels[$res] . ($res === 'ok' ? '' : ' [' . $why . ']')];
      }
      if ($stop) {
        foreach ($go as $h) { $items[$h] = ($items[$h] ?? ['at' => 0, 'ok' => false]); $items[$h]['force'] = true; $rows[$h] = [$inList[$h], 'quedó primera en la cola (unavatar frenó por hoy)']; }
        break;
      }
    }
  }
  $meta['items'] = $items;
  store_write('avatars', $meta);
  flock($lock, LOCK_UN);
  fclose($lock);
  return ['busy' => false, 'rows' => array_values($rows)];
}

/** Turns a finished curl handle into [result, detail, info] and saves the image when it's one. */
function avatar_result($handle, $ch, $body, $ms, $err) {
  $info = [
    'code' => (int)curl_getinfo($ch, CURLINFO_HTTP_CODE), 'ms' => $ms,
    'type' => (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE),
    'size' => is_string($body) ? strlen($body) : 0, 'err' => $err,
    'ip' => (string)curl_getinfo($ch, CURLINFO_PRIMARY_IP), 'body' => '',
  ];
  $code = $info['code'];
  // Keep the start of any non-image answer: that's where unavatar explains errors.
  if (is_string($body) && $body !== '' && stripos($info['type'], 'image/') !== 0) {
    $info['body'] = mb_substr(preg_replace('/\s+/', ' ', strip_tags($body)), 0, 200);
  }
  if (!is_string($body) || $code === 0) return ['error', $err ?: 'sin respuesta', $info];
  if (in_array($code, [401, 402, 429], true)) return ['limit', 'HTTP ' . $code, $info];   // bad key, no credit, rate limit: stop for today
  if (in_array($code, [404, 410], true)) return ['none', 'HTTP ' . $code, $info];          // no avatar / account gone
  if ($code !== 200) return ['error', 'HTTP ' . $code, $info];                              // anything else: retry later with backoff
  if (stripos($info['type'], 'image/') !== 0 || $info['size'] > 600000 || !@getimagesizefromstring($body)) return ['none', 'no es una imagen', $info];
  file_put_contents(avatar_file($handle), $body, LOCK_EX);
  return ['ok', 'HTTP 200', $info];
}

/** One avatar. Returns [result, detail, info]: see avatar_result(). */
function avatar_download($handle) {
  $ch = avatar_curl($handle);
  $t = microtime(true);
  $body = curl_exec($ch);
  $r = avatar_result($handle, $ch, $body, (int)round((microtime(true) - $t) * 1000), curl_error($ch));
  curl_close($ch);
  return $r;
}

/** Several avatars at the same time (curl_multi). Returns [handle => [result, detail, info]]. Takes at most ~20 s. */
function avatar_download_many(array $handles) {
  $mh = curl_multi_init();
  $chs = [];
  foreach ($handles as $h) { $chs[$h] = avatar_curl($h); curl_multi_add_handle($mh, $chs[$h]); }
  $t = microtime(true);
  $done = [];
  do {
    $st = curl_multi_exec($mh, $running);
    if ($running) curl_multi_select($mh, 1.0);
    while ($m = curl_multi_info_read($mh)) {               // note when each one finished, for the log
      foreach ($chs as $h => $ch) if ($ch === $m['handle']) $done[$h] = (int)round((microtime(true) - $t) * 1000);
    }
  } while ($running && $st === CURLM_OK);
  $out = [];
  foreach ($chs as $h => $ch) {
    $out[$h] = avatar_result($h, $ch, curl_multi_getcontent($ch), $done[$h] ?? (int)round((microtime(true) - $t) * 1000), curl_error($ch));
    curl_multi_remove_handle($mh, $ch);
    curl_close($ch);
  }
  curl_multi_close($mh);
  return $out;
}

/* ------------------------------------------------------------------ avatar failure log (storage/avatars-log.php) */

const VXP_AVLOG_MAX = 500; // newest lines kept

/** Appends one failed attempt (anything but 'ok'). Called while the avatar lock is held. */
function avatar_log($handle, $res, $why, $info) {
  $clean = fn($v) => str_replace(["\t", "\n", "\r"], ' ', (string)$v);
  $line = implode("\t", array_map($clean, [date('Y-m-d H:i:s'), '@' . $handle, $res, $why, $info['code'] ?? '',
    ($info['ms'] ?? '') . ' ms', $info['type'] ?? '', ($info['size'] ?? 0) . ' B', $info['ip'] ?? '', $info['err'] ?? '', $info['body'] ?? '']));
  $f = VXP_STORAGE . '/avatars-log.php';
  $lines = is_file($f) ? array_slice(explode("\n", trim(substr(file_get_contents($f), strlen(VXP_GUARD)))), -(VXP_AVLOG_MAX - 1)) : [];
  $lines = array_values(array_filter($lines, 'strlen'));
  $lines[] = $line;
  file_put_contents($f, VXP_GUARD . implode("\n", $lines) . "\n", LOCK_EX);
}

/** Plain-text log for download (newest last), with a header line. */
function avatar_log_text() {
  $f = VXP_STORAGE . '/avatars-log.php';
  $head = "# Portal para Verificados X v" . VXP_VERSION . " — avatar download failures (last " . VXP_AVLOG_MAX . ")\n"
        . "# fecha\tcuenta\tresultado\tmotivo\tHTTP\ttiempo\ttipo\ttamaño\tIP unavatar\terror de conexión\tinicio de la respuesta\n";
  return $head . (is_file($f) ? substr(file_get_contents($f), strlen(VXP_GUARD)) : "# (sin fallos registrados)\n");
}

function avatar_log_count() {
  $f = VXP_STORAGE . '/avatars-log.php';
  return is_file($f) ? count(array_filter(explode("\n", substr(file_get_contents($f), strlen(VXP_GUARD))), 'strlen')) : 0;
}



/* ------------------------------------------------------------------ votaciones (Parlamento) */

/*
 * Each votación is storage/vot-<id>.php: {id, title, status open|closed, created_by, created_at, closed_by, closed_at,
 * seats: snapshot of the active list when it was opened, ballots: {lc(handle): {v: a|n|b, uid, at}}}.
 * storage/votaciones.php is the index (newest first), without seats or ballots.
 * One ballot per seat; a seat can only be used by the X account (id) that first voted with it.
 */
const VXP_VOTE_LABEL = ['a' => 'Afirmativo', 'n' => 'Negativo', 'b' => 'Abstención'];

function vote_id_ok($id) { return (bool)preg_match('/^[a-f0-9]{12}$/', (string)$id); }
function votes_index() { return store_read('votaciones') ?: []; }
function vote_read($id) { return vote_id_ok($id) ? store_read('vot-' . $id) : null; }
function can_manage_votes($u) { return in_array($u['role'] ?? role_of($u['handle']), ['admin', 'moderador'], true); }

/** Token for POSTs made by this login (same idea as the admin page). */
function csrf_token($u, $what) { return hash_hmac('sha256', $what . '|' . $u['handle'] . '|' . $u['exp'], cfg('cookie_secret')); }

/** Index entry of a votación (no seats, no ballots). */
function vote_meta($v) {
  return ['id' => $v['id'], 'title' => $v['title'], 'status' => $v['status'], 'created_by' => $v['created_by'],
    'created_at' => $v['created_at'], 'closed_by' => $v['closed_by'] ?? null, 'closed_at' => $v['closed_at'] ?? null, 'seats' => count($v['seats'])];
}

/** Totals of a closed votación. Rule: "más de la mitad de los votos emitidos" = Afirmativos > Negativos (abstentions don't count). */
function vote_totals($v) {
  $t = ['a' => 0, 'n' => 0, 'b' => 0];
  foreach ($v['ballots'] as $b) $t[$b['v']]++;
  $t['voted'] = $t['a'] + $t['n'] + $t['b'];
  $t['absent'] = count($v['seats']) - $t['voted'];
  $t['result'] = $t['a'] + $t['n'] === 0 ? 'none' : ($t['a'] > $t['n'] ? 'a' : 'n');
  return $t;
}

/** What one user may see of a votación. While open: which seats already voted, not what (plus your own vote). Closed: every seat's vote. */
function vote_view($v, $u) {
  $seat = lc($u['handle']);
  $hasSeat = false;
  foreach ($v['seats'] as $r) if (lc($r['h']) === $seat) { $hasSeat = true; break; }
  $b = $v['ballots'][$seat] ?? null;
  $mine = $b && (string)$b['uid'] === (string)$u['id'] ? $b['v'] : null;
  $open = $v['status'] === 'open';
  $out = ['vote' => vote_meta($v), 'seats' => $v['seats'], 'voted' => count($v['ballots']), 'mine' => $mine,
    'can_vote' => $open && $hasSeat && (!$b || $mine !== null) && !vote_used_elsewhere($v, $u),
    'has_seat' => $hasSeat, 'manage' => can_manage_votes($u), 'can_delete' => role_of($u['handle']) === 'admin',
    'av' => (object)avatar_index()];
  if ($open) {
    $out['voted_seats'] = array_keys($v['ballots']);
  } else {
    $out['totals'] = vote_totals($v);
    $out['ballots'] = (object)array_map(fn($x) => $x['v'], $v['ballots']);
  }
  return $out;
}

/** True if this X account already voted with a different seat (e.g. it changed its @handle since). */
function vote_used_elsewhere($v, $u) {
  $seat = lc($u['handle']);
  foreach ($v['ballots'] as $k => $b) if ($k !== $seat && (string)$b['uid'] === (string)$u['id']) return true;
  return false;
}

/* ------------------------------------------------------------------ light / dark theme */

/**
 * Goes first in every page's <head>: applies the saved choice before anything is drawn (no flash),
 * and wires every [data-thm] button. No saved choice = follow the browser.
 * The button flips the theme on screen; landing back on the browser's own theme forgets the choice (automatic again).
 */
function theme_head() {
  return '<script>(function(){var d=document.documentElement,K="vxp_theme",mq=matchMedia("(prefers-color-scheme: dark)");'
    . 'function saved(){try{return localStorage.getItem(K)}catch(e){return null}}'
    . 'var t=saved();if(t==="light"||t==="dark")d.dataset.theme=t;'
    . 'function cur(){return d.dataset.theme||(mq.matches?"dark":"light")}'
    . 'function paint(){var c=cur(),auto=!d.dataset.theme,next=c==="dark"?"claro":"oscuro";'
    . 'document.querySelectorAll("[data-thm]").forEach(function(b){b.dataset.mode=c;b.setAttribute("aria-label","Cambiar a modo "+next);'
    . 'b.title="Cambiar a modo "+next+(auto?" (ahora: según el navegador)":"")})}'
    . 'document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("[data-thm]");if(!b)return;'
    . 'var n=cur()==="dark"?"light":"dark",sys=mq.matches?"dark":"light";'
    . 'if(n===sys){delete d.dataset.theme;try{localStorage.removeItem(K)}catch(x){}}else{d.dataset.theme=n;try{localStorage.setItem(K,n)}catch(x){}}paint()});'
    . 'mq.addEventListener("change",paint);document.addEventListener("DOMContentLoaded",paint)})()</script>'
    . '<style>.thm{flex:none;width:40px;height:40px;padding:0;border-radius:999px;border:1px solid var(--thm-line,#8a96a3);background:none;color:inherit;display:inline-grid;place-items:center;cursor:pointer}'
    . '.thm svg{width:18px;height:18px}.thm .sun{display:none}.thm[data-mode=dark] .sun{display:block}.thm[data-mode=dark] .moon{display:none}'
    . '.thm:focus-visible{outline:2px solid #1d9bf0;outline-offset:2px}</style>';
}

/** Theme switch: shows a sun in dark mode (go light) and a moon in light mode (go dark). */
function theme_button() {
  return '<button type="button" class="thm" data-thm aria-label="Cambiar tema">'
    . '<svg class="moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/></svg>'
    . '<svg class="sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>'
    . '</button>';
}

/* ------------------------------------------------------------------ pages */

function page($title, $body, $class = 'card') {
  header('Content-Type: text/html; charset=utf-8');
  header('X-Frame-Options: DENY');
  echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
    . '<meta name="robots" content="noindex"><title>' . h($title) . '</title>' . theme_head()
    . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Inter+Tight:wght@600;700&display=swap">'
    . '<style>:root{color-scheme:light dark;--thm-line:light-dark(#c3ccd5,#3a4652)}:root[data-theme=light]{color-scheme:light}:root[data-theme=dark]{color-scheme:dark}'
    . 'body{margin:0;min-height:100vh;display:grid;place-items:center;background:light-dark(#eef2f6,#0f1419);color:light-dark(#0f1419,#e7ecf0);font:16px/1.55 Inter,system-ui,sans-serif}'
    . '.tb{position:fixed;top:14px;right:14px}'
    . '.card{max-width:460px;margin:24px;padding:36px 32px;border-radius:18px;background:light-dark(#fff,#161d25);border:1px solid light-dark(#d5dbe1,#26313c);text-align:center}'
    . 'h1{font:700 30px/1.1 "Inter Tight",Inter,sans-serif;margin:0 0 12px}.ck{display:inline-grid;place-items:center;width:.75em;height:.75em;border-radius:50%;background:#1d9bf0;vertical-align:.05em;margin-left:.15em}'
    . 'p{color:light-dark(#3d4852,#b6c2cc);margin:0 0 20px}.btn{display:inline-flex;align-items:center;gap:10px;min-height:48px;padding:0 24px;border-radius:999px;background:light-dark(#0f1419,#fff);color:light-dark(#fff,#0f1419);font-weight:600;text-decoration:none}'
    . '.btn:focus-visible{outline:2px solid #1d9bf0;outline-offset:3px}.mute{color:light-dark(#5b6670,#7d8a96);font-size:13px;margin:22px 0 0}</style></head><body>'
    . '<div class="tb">' . theme_button() . '</div>'
    . '<div class="' . h($class) . '">' . $body . '<p class="mute">Portal para Verificados X · v' . VXP_VERSION . '</p></div></body></html>';
  exit;
}

function fail($msg) {
  http_response_code(400);
  page('No se pudo iniciar sesión', '<h1>No se pudo entrar</h1><p>' . h($msg) . '</p><a class="btn" href="./">Volver</a>');
}
