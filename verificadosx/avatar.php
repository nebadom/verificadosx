<?php
/** Portal para Verificados X — serves a cached avatar: avatar.php?h=handle (verificadosx-app v1.6.1) */
define('VXP', true);
require __DIR__ . '/lib.php';
$h = (string)($_GET['h'] ?? '');
if (!current_user() || !valid_handle($h)) { http_response_code(404); exit; }
$f = avatar_file($h);
if (!is_file($f)) { http_response_code(404); exit; }
$info = @getimagesize($f);
$etag = '"' . filemtime($f) . '-' . filesize($f) . '"';
header('Content-Type: ' . ($info['mime'] ?? 'image/jpeg'));
header('Cache-Control: private, max-age=604800');
header('ETag: ' . $etag);
header('X-Content-Type-Options: nosniff');
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { http_response_code(304); exit; }
header('Content-Length: ' . filesize($f));
readfile($f);
