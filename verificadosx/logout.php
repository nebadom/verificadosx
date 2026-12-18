<?php
/** Portal para Verificados X — log out (verificadosx-app v1.5.3) */
define('VXP', true);
require __DIR__ . '/lib.php';
clear_auth();
header('Location: ' . base_url());
