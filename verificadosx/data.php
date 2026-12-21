<?php
/**
 * Portal para Verificados X — list data as JSON (verificadosx-app v1.7.1)
 * Needs a logged-in user, or ?refresh=<refresh_key> (the Sheet's "Actualizar portal" menu), which also forces a fresh read.
 * "av" lists the avatars already cached on this server. After answering, a few missing avatars are downloaded.
 */
define('VXP', true);
require __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$key = (string)($_GET['refresh'] ?? '');
$byKey = $key !== '' && hash_equals((string)cfg('refresh_key'), $key);
if (!$byKey) {
  $u = current_user();
  if (!$u || !may_enter($u['handle'])) { http_response_code(401); echo json_encode(['error' => 'Iniciá sesión.']); exit; }
}
$data = get_data($byKey);
if (isset($data['error'])) { http_response_code(502); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
$data['av'] = (object)avatar_index();
echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

// Send the answer first, then fetch a few avatars in the background of this request.
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
else { if (ob_get_level()) @ob_end_flush(); flush(); }
ignore_user_abort(true);
@set_time_limit(60);
avatars_tick($data);
