<?php
/** Portal para Verificados X — step 1 of "Sign in with X": request token → X (verificadosx-app v1.5.3) */
define('VXP', true);
require __DIR__ . '/lib.php';
session_name('vxp_login');
session_set_cookie_params(['path' => cookie_path(), 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
$r = oauth_post('/oauth/request_token', ['oauth_callback' => base_url() . 'callback.php']);
if (empty($r['oauth_token']) || ($r['oauth_callback_confirmed'] ?? '') !== 'true') {
  fail('X no confirmó la Callback URL. En la app de X tiene que figurar exactamente: ' . base_url() . 'callback.php');
}
$_SESSION['req'] = ['token' => $r['oauth_token'], 'secret' => $r['oauth_token_secret'], 'at' => time()];
header('Location: ' . rtrim(cfg('oauth_host'), '/') . '/oauth/authenticate?oauth_token=' . rawurlencode($r['oauth_token']));
