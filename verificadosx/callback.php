<?php
/**
 * Portal para Verificados X — step 2: X sends the user back here; sets the 30-day cookie (verificadosx-app v1.6.3)
 * Handles both methods: OAuth 2.0 (?code=&state=) and OAuth 1.0a (?oauth_token=&oauth_verifier=).
 * No X token is stored: only the account ID and @handle are kept.
 */
define('VXP', true);
require __DIR__ . '/lib.php';
session_name('vxp_login');
session_set_cookie_params(['path' => cookie_path(), 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

if (isset($_GET['denied']) || ($_GET['error'] ?? '') === 'access_denied') fail('Cancelaste el inicio de sesión en X.');

if (isset($_GET['code']) || isset($_GET['state']) || isset($_GET['error'])) {
  // ---- OAuth 2.0
  if (isset($_GET['error'])) fail('X no autorizó el inicio de sesión (' . (string)$_GET['error'] . ').');
  $req = $_SESSION['req2'] ?? null;
  $state = (string)($_GET['state'] ?? '');
  $code = (string)($_GET['code'] ?? '');
  if (!$req || !$code || !hash_equals($req['state'], $state) || time() - $req['at'] > 900) {
    fail('El inicio de sesión venció o no coincide. Probá de nuevo.');
  }
  $_SESSION = [];
  session_destroy();
  $u = oauth2_user($code, $req['verifier']);
} else {
  // ---- OAuth 1.0a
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
  $u = ['id' => (string)$r['user_id'], 'handle' => (string)$r['screen_name']];
}

if (!may_enter($u['handle'])) fail('Tu cuenta @' . $u['handle'] . ' no figura en la lista de Verificados X.');
set_auth($u);
log_login($u);
header('Location: ' . base_url());
