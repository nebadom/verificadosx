<?php
/**
 * Portal para Verificados X — settings TEMPLATE (verificadosx-app).
 * Copy this file as config.php and fill it in. Updates never overwrite config.php.
 * Keep config.php private.
 */
if (!defined('VXP')) { http_response_code(404); exit; }

return [
  // ---- X login
  // Method: '2.0' (can open the X app on phones; ~US$0.01 per login for GET /2/users/me)
  //      or '1.0a' (free: the @handle comes with the login; opens X's page in the browser).
  'oauth'         => '2.0',

  // OAuth 2.0 keys: console.x.com > your app > Keys and tokens > OAuth 2.0 "Client ID" / "Client Secret".
  'client_id'     => 'PEGAR_CLIENT_ID_ACA',
  'client_secret' => 'PEGAR_CLIENT_SECRET_ACA',

  // OAuth 1.0a keys: console.x.com > your app > Keys and tokens > OAuth 1.0a "Consumer Keys".
  // Keep them even if you use 2.0, so you can switch back by changing 'oauth' only.
  'api_key'       => 'PEGAR_API_KEY_ACA',
  'api_secret'    => 'PEGAR_API_SECRET_ACA',
  'oauth_host'    => 'https://api.x.com', // 1.0a only. If login fails with 404: 'https://api.twitter.com'

  // Never share any of these keys.

  // Who can enter: 'any' = any X account (stage 1) · 'members' = only the list + admins + moderators (stage 2)
  'access_mode' => 'any',
  'admins'      => ['Argenpoirot', 'nebadom'],
  'moderators'  => [],               // stage 2

  'session_days' => 30,

  // Google Sheet (first tab is read). Must be shared as "Anyone with the link can view".
  'sheet_id'    => '14s4qWqQhaM_tZyMorCDFLtIK_pD_YfOSFB1rskPkHI4',
  'cache_hours' => 24,
  // Same key as the Sheet's "Actualizar portal en nebadom.com" menu (PORTAL_REFRESH_URL).
  'refresh_key' => 'PEGAR_CLAVE_DEL_MENU_DE_LA_PLANILLA',

  // Avatars (unavatar.io, cached on this server). Free tier: ~25 per day per server IP.
  'avatar_daily' => 20,
  'avatar_batch' => 10,             // avatars requested at the same time by "Cargar avatares ahora"
  'unavatar_key' => '',             // optional unavatar key: free up to ~50 per day, then ~US$0.01 per avatar

  // Random secret that signs the login cookies. Generated for you; changing it logs everyone out.
  'cookie_secret' => 'PEGAR_UN_TEXTO_LARGO_Y_ALEATORIO',
];
