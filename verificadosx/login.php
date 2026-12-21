<?php
/**
 * Portal para Verificados X — step 1 of "Sign in with X" (verificadosx-app v1.6.3)
 * OAuth 1.0a (default): request token → api.x.com/oauth/authenticate.
 * OAuth 2.0 ('oauth' => '2.0' in config.php): PKCE → x.com/i/oauth2/authorize.
 */
define('VXP', true);
require __DIR__ . '/lib.php';
session_name('vxp_login');
session_set_cookie_params(['path' => cookie_path(), 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

if (oauth_mode() === '2.0') {
  $state = b64url(random_bytes(24));
  $verifier = b64url(random_bytes(48));
  $_SESSION['req2'] = ['state' => $state, 'verifier' => $verifier, 'at' => time()];
  header('Location: ' . oauth2_authorize_url($state, $verifier));
  exit;
}

$r = oauth_post('/oauth/request_token', ['oauth_callback' => base_url() . 'callback.php']);
if (empty($r['oauth_token']) || ($r['oauth_callback_confirmed'] ?? '') !== 'true') {
  fail('X no confirmó la Callback URL. En la app de X tiene que figurar exactamente: ' . base_url() . 'callback.php');
}
$_SESSION['req'] = ['token' => $r['oauth_token'], 'secret' => $r['oauth_token_secret'], 'at' => time()];
header('Location: ' . rtrim(cfg('oauth_host'), '/') . '/oauth/authenticate?oauth_token=' . rawurlencode($r['oauth_token']));
