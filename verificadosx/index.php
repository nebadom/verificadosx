<?php
/** Portal para Verificados X — login screen or the portal (verificadosx-app v1.5.3) */
define('VXP', true);
require __DIR__ . '/lib.php';
cfg(); // shows a clear message if config.php is missing or incomplete

$u = current_user();
if (!$u) {
  page('Portal para Verificados X',
    '<h1>Portal para Verificados X<span class="ck" aria-hidden="true"><svg width="62%" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span></h1>'
    . '<p>Iniciá sesión con tu cuenta de X para ver la lista. Solo se usa tu @usuario: no se publica nada ni se guarda ningún acceso a tu cuenta.</p>'
    . '<a class="btn" href="login.php"><svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>Iniciar sesión con X</a>');
}
$u = require_user();
log_seen($u);
require __DIR__ . '/view.php';
