<?php
/**
 * Portal para Verificados X — settings TEMPLATE (verificadosx-app).
 * Copy this file as config.php and fill it in. Updates never overwrite config.php.
 * Keep config.php private.
 */
if (!defined('VXP')) { http_response_code(404); exit; }

return [
  // X app (console.x.com > your app > Keys and tokens > OAuth 1.0a "Consumer Keys").
  // Never share them.
  'api_key'    => 'PEGAR_API_KEY_ACA',
  'api_secret' => 'PEGAR_API_SECRET_ACA',
  'oauth_host' => 'https://api.x.com', // if login fails with 404: 'https://api.twitter.com'

  // Login method: '1.0a' (default: free, the @handle comes with the login) or
  // '2.0' (can open the X app on phones; ~US$0.01 per login for GET /2/users/me).
  'oauth'         => '1.0a',
  // OAuth 2.0 keys (console.x.com > your app > Keys and tokens > OAuth 2.0 "Client ID" / "Client Secret"). Only for '2.0'.
  'client_id'     => 'PEGAR_CLIENT_ID_ACA',
  'client_secret' => 'PEGAR_CLIENT_SECRET_ACA',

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
  'unavatar_key' => '',              // optional unavatar PRO key: loads all avatars fast (~US$0.001 each)

  // Random secret that signs the login cookies. Generated for you; changing it logs everyone out.
  'cookie_secret' => 'PEGAR_UN_TEXTO_LARGO_Y_ALEATORIO',
];
