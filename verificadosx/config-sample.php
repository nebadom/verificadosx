<?php
/**
 * Portal para Verificados X — settings TEMPLATE (verificadosx-app).
 * Copy this file as config.php and fill it in. Updates never overwrite config.php.
 * Keep config.php private.
 */
if (!defined('VXP')) { http_response_code(404); exit; }

return [
  // X app (console.x.com > your app > Keys and tokens > OAuth 1.0a "Consumer Keys").
  // Copy them from test/config.php. Never share them.
  'api_key'    => 'PEGAR_API_KEY_ACA',
  'api_secret' => 'PEGAR_API_SECRET_ACA',
  'oauth_host' => 'https://api.x.com', // if login fails with 404: 'https://api.twitter.com'

  // Who can enter: 'any' = any X account (stage 1) · 'members' = only the list + admins + moderators (stage 2)
  'access_mode' => 'any',
  'admins'      => ['tu_handle', 'otro_admin'], // @handles without "@"
  'moderators'  => [],               // stage 2

  'session_days' => 30,

  // Google Sheet (first tab is read). Must be shared as "Anyone with the link can view".
  'sheet_id'    => 'PEGAR_ID_DE_LA_PLANILLA', // the long ID in the Sheet's URL: docs.google.com/spreadsheets/d/<ID>/edit
  'cache_hours' => 24,
  // Secret key for data.php?refresh=… (e.g. an Apps Script menu in the Sheet that refreshes the portal's cache).
  'refresh_key' => 'PEGAR_CLAVE_DEL_MENU_DE_LA_PLANILLA',

  // Avatars (unavatar.io, cached on this server). Free tier: ~25 per day per server IP.
  'avatar_daily' => 20,
  'unavatar_key' => '',              // optional unavatar PRO key: loads all avatars fast (~US$0.001 each)

  // Random secret that signs the login cookies. Generated for you; changing it logs everyone out.
  'cookie_secret' => 'PEGAR_UN_TEXTO_LARGO_Y_ALEATORIO',
];
