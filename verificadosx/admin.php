<?php
/** Portal para Verificados X — admin view: who logged in, when, and whether they are on the list (verificadosx-app v1.8.0) */
define('VXP', true);
require __DIR__ . '/lib.php';
$u = require_user();
if ($u['role'] !== 'admin') { http_response_code(403); page('Sin acceso', '<h1>Sin acceso</h1><p>Esta sección es solo para admins.</p><a class="btn" href="./">Volver al portal</a>'); }

// Download the avatar failure log as a .txt file (admins only)
if (($_GET['log'] ?? '') === 'avatars') {
  header('Content-Type: text/plain; charset=utf-8');
  header('Content-Disposition: attachment; filename="verificadosx-avatares-log-' . date('Y-m-d-Hi') . '.txt"');
  header('Cache-Control: no-store');
  header('X-Content-Type-Options: nosniff');
  echo avatar_log_text();
  exit;
}

// "Actualizar datos ahora" (POST + CSRF token derived from the login cookie)
$csrf = hash_hmac('sha256', 'refresh|' . $u['handle'] . '|' . $u['exp'], cfg('cookie_secret'));
$msg = '';
$post = $_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($csrf, (string)($_POST['csrf'] ?? ''));
if ($post && ($_POST['do'] ?? '') === 'avatars') {
  @set_time_limit(300);
  $s = avatars_tick(get_data(), 100, 10, 45);  // batches of 10 in parallel; keeps the page under ~45 s
  $msg = $s['busy'] ? 'Hay otra descarga de avatares en curso. Probá de nuevo en un minuto.'
       : 'Avatares: ' . $s['ok'] . ' descargados, ' . $s['none'] . ' sin foto, ' . $s['error'] . ' con error'
         . ($s['limit'] ? ', unavatar frenó las descargas por hoy' : '') . '. Si quedan pendientes, tocá el botón de nuevo.';
} elseif ($post && in_array($_POST['do'] ?? '', ['avforce_now', 'avforce_queue'], true)) {
  @set_time_limit(300);
  $forceText = (string)($_POST['handles'] ?? '');
  $hs = parse_handles($forceText);
  if (!$hs) {
    $msg = 'Escribí al menos un @handle.';
  } else {
    $fr = avatars_force(array_slice($hs, 0, 100), get_data(), $_POST['do'] === 'avforce_now');
    $msg = $fr['busy'] ? 'Hay otra descarga de avatares en curso. Probá de nuevo en un minuto.'
         : ($_POST['do'] === 'avforce_now' ? 'Actualización de avatares:' : 'Marcados para ir primero en la cola:');
    $forceRows = $fr['rows'];
  }
} elseif ($post) {
  $d = get_data(true);
  $msg = isset($d['error']) || isset($d['stale']) ? 'No se pudo actualizar: ' . ($d['error'] ?? $d['stale'])
       : 'Datos actualizados: pestaña ' . $d['tab'] . ' · ' . count($d['rows']) . ' cuentas.';
}

$data = get_data();
$am = store_read('avatars') ?: [];
$avCount = count(avatar_index());
$avUsed = ($am['day'] ?? '') === date('Y-m-d') ? (int)($am['used'] ?? 0) : 0;
$avBudget = (int)(cfg('avatar_daily') ?: 20);
$avLast = $am['last'] ?? null;
$avLabels = ['ok' => 'descargada', 'none' => 'sin foto o cuenta inexistente', 'error' => 'error con unavatar', 'limit' => 'unavatar frenó las descargas por hoy (límite, clave o crédito)'];
$avRetry = count(array_filter($am['items'] ?? [], fn($i) => !empty($i['err'])));
$avLogN = avatar_log_count();
$log = store_read('access') ?: [];
uasort($log, fn($a, $b) => strcmp($b['last_seen'] ?? '', $a['last_seen'] ?? ''));
$fmt = fn($t) => $t ? date('d/m/Y H:i', strtotime($t)) : '—';
$sec = ['lista' => 'En la lista', 'nuevos' => 'Nuevo', 'bajas' => 'Baja'];
$total = count($log);
$inList = 0;
$rows = '';
foreach ($log as $e) {
  $m = isset($data['rows']) ? find_member($e['handle'], $data) : null;
  if ($m && $m['s'] !== 'bajas') $inList++;
  $status = $m ? $sec[$m['s']] : 'No figura';
  $rows .= '<tr><td><a href="https://x.com/' . h($e['handle']) . '" target="_blank" rel="noopener">@' . h($e['handle']) . '</a> <small>' . h(role_of($e['handle'])) . '</small></td>'
    . '<td>' . h($status) . ($m ? '<br><small>' . h($m['t']) . '</small>' : '') . '</td>'
    . '<td class="n">' . (int)($e['logins'] ?? 0) . '</td><td>' . h($fmt($e['first'] ?? null)) . '</td><td>' . h($fmt($e['last_seen'] ?? null)) . '</td></tr>';
}
$tab = $data['tab'] ?? '—';
header('Content-Type: text/html; charset=utf-8');
header('X-Frame-Options: DENY');
?><!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Admin · Portal para Verificados X</title><?= theme_head() ?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Inter+Tight:wght@600;700&display=swap">
<style>
:root{color-scheme:light dark;--thm-line:light-dark(#c3ccd5,#334155);--bg:light-dark(#fff,#0c1116);--panel:light-dark(#f5f7fa,#151c23);--ink:light-dark(#0f1419,#e7ecf0);--mute:light-dark(#5b6670,#93a0ab);--line:light-dark(#e6eaee,#232c35);--acc:#1d9bf0}
:root[data-theme=light]{color-scheme:light}:root[data-theme=dark]{color-scheme:dark}
*{box-sizing:border-box;min-width:0}body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.5 Inter,system-ui,sans-serif}
header{background:light-dark(#eef2f6,#0f1419);color:light-dark(#0f1419,#f1f5f9);border-bottom:1px solid light-dark(#dde3e9,transparent);padding:28px 0}
header .wrap{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:12px}.wrap{max-width:1100px;margin:0 auto;padding:0 max(4vw,16px)}
h1{font:700 32px/1.1 "Inter Tight",Inter,sans-serif;margin:0 0 6px}header p{margin:0;color:light-dark(#4a5560,#9fb0bf)}header a{color:light-dark(#334155,#cbd5e1)}
header .thm{border-radius:999px;min-height:0;padding:0;font-weight:400;background:none}
.stats{display:flex;gap:12px;flex-wrap:wrap;margin:24px 0}.stat{background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:14px 18px;min-width:160px}
.stat b{display:block;font:700 26px/1.2 "Inter Tight",Inter,sans-serif}.stat span{color:var(--mute);font-size:13px}
.acts{display:flex;gap:10px;flex-wrap:wrap}.note{color:var(--mute);font-size:14px;margin:12px 0 0}.note b{color:var(--ink)}
.msg{background:var(--panel);border-left:4px solid var(--acc);padding:10px 14px;margin:18px 0}
button{font:inherit;font-weight:600;min-height:44px;padding:0 18px;border-radius:999px;border:1px solid var(--line);background:var(--panel);color:var(--ink);cursor:pointer}
.scroll{overflow-x:auto}table{width:100%;border-collapse:collapse;margin:8px 0 40px}th,td{text-align:left;padding:10px 8px;border-bottom:1px solid var(--line);vertical-align:top}
th{font-size:13px;color:var(--mute);font-weight:600}td small{color:var(--mute)}td a{color:var(--acc);font-weight:600;text-decoration:none}.n{text-align:right}
.ver{font-size:13px;opacity:.75;margin-top:4px}
.force{display:grid;gap:8px;max-width:640px;margin:0 0 8px}.force label{font-size:13px;opacity:.75}
.force textarea{font:inherit;font-size:16px;padding:10px 12px;border-radius:10px;border:1px solid var(--line);background:var(--panel);color:var(--ink);resize:vertical}
.force-res{margin:6px 0 24px;padding-left:18px;font-size:14px}.force-res li{margin:2px 0}
</style></head><body>
<header><div class="wrap"><div><h1>Admin</h1><p>Sesión: @<?= h($u['handle']) ?> · <a href="./">Volver al portal</a> · <a href="parlamento.php">Parlamento</a> · <a href="logout.php">Salir</a></p>
<p class="ver">Código v<?= h(VXP_VERSION) ?> · config.php modificado <?= h(date('d/m/Y H:i', filemtime(__DIR__ . '/config.php'))) ?> · login OAuth <?= h(oauth_mode()) ?> · avatares por día <?= (int)$avBudget ?></p></div><?= theme_button() ?></div></header>
<main class="wrap">
<?php if ($msg): ?><div class="msg"><?= h($msg) ?></div><?php endif; ?>
<div class="stats">
  <div class="stat"><b><?= $total ?></b><span>Cuentas que entraron</span></div>
  <div class="stat"><b><?= $inList ?></b><span>De esas, en la lista actual</span></div>
  <div class="stat"><b><?= h($tab) ?></b><span>Pestaña cargada<?= isset($data['stale']) ? ' (sin actualizar)' : '' ?></span></div>
</div>
<form method="post" class="acts"><input type="hidden" name="csrf" value="<?= h($csrf) ?>">
  <button name="do" value="data">Actualizar datos ahora</button>
  <button name="do" value="avatars"<?= $avUsed >= $avBudget ? ' title="Ya se usó el cupo de hoy"' : '' ?>>Cargar avatares ahora</button>
</form>
<p class="note">Avatares: <b><?= $avCount ?></b> guardados · hoy se usaron <b><?= $avUsed ?></b> de <?= $avBudget ?>
<?php if ($avRetry): ?> · <b><?= $avRetry ?></b> para reintentar más tarde<?php endif; ?>
<?php if ($avLast): ?> · última descarga: @<?= h($avLast['handle']) ?>, <?= h($avLabels[$avLast['result']] ?? $avLast['result']) ?><?= !empty($avLast['why']) ? ' [' . h($avLast['why']) . ']' : '' ?> (<?= h($fmt($avLast['at'])) ?>)<?php endif; ?><?php if ($avLogN): ?> · <a href="admin.php?log=avatars">Descargar log de fallos (<?= $avLogN ?>)</a><?php endif; ?></p>
<h2>Actualizar avatares puntuales</h2>
<form method="post" class="force">
  <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
  <label for="handles">@handles separados por espacio, coma o renglón (con o sin @)</label>
  <textarea id="handles" name="handles" rows="3" placeholder="@teocanna, termo200 ttrending48"><?= h($forceText ?? '') ?></textarea>
  <div class="acts">
    <button name="do" value="avforce_now">Actualizar ahora</button>
    <button name="do" value="avforce_queue">Poner primero en la cola</button>
  </div>
</form>
<?php if (!empty($forceRows)): ?>
<ul class="force-res"><?php foreach ($forceRows as [$fh, $fl]): ?><li><b>@<?= h($fh) ?></b>: <?= h($fl) ?></li><?php endforeach; ?></ul>
<?php endif; ?>
<h2>Accesos</h2>
<?php if (!$log): ?><p>Todavía no entró nadie.</p><?php else: ?>
<div class="scroll"><table><thead><tr><th>Cuenta</th><th>En la lista</th><th class="n">Logins</th><th>Primera vez</th><th>Última visita</th></tr></thead>
<tbody><?= $rows ?></tbody></table></div>
<?php endif; ?>
</main></body></html>
