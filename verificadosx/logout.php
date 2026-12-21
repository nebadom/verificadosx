<?php
/** Portal para Verificados X — log out (verificadosx-app v1.6.1) */
define('VXP', true);
require __DIR__ . '/lib.php';
clear_auth();
header('Location: ' . base_url());
