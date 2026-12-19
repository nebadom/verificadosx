<?php
/** Portal para Verificados X — step 2: verifier → user_id + screen_name, sets the 30-day cookie (verificadosx-app v1.5.4) */
define('VXP', true);
require __DIR__ . '/lib.php';
session_name('vxp_login');
session_set_cookie_params(['path' => cookie_path(), 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

if (isset($_GET['denied'])) fail('Cancelaste el inicio de sesión en X.');
$req = $_SESSION['req'] ?? null;
$tok = (string)($_GET['oauth_token'] ?? '');
$ver = (string)($_GET['oauth_verifier'] ?? '');
if (!$req || !$tok || !$ver || !hash_equals($req['token'], $tok) || time() - $req['at'] > 900) {
  fail('El inicio de sesión venció o no coincide. Probá de nuevo.');
}
$_SESSION = [];
session_destroy();

$r = oauth_post('/oauth/access_token', ['oauth_token' => $tok, 'oauth_verifier' => $ver], $req['secret']);
if (empty($r['screen_name']) || empty($r['user_id'])) fail('X no devolvió el usuario.');
// The X tokens in $r are not stored: only the id and @handle are kept.
$u = ['id' => (string)$r['user_id'], 'handle' => (string)$r['screen_name']];
if (!may_enter($u['handle'])) fail('Tu cuenta @' . $u['handle'] . ' no figura en la lista de Verificados X.');
set_auth($u);
log_login($u);
header('Location: ' . base_url());
