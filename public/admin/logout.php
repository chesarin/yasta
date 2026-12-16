<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/auth.php';

// Cierra la sesión por completo (panel y tienda) en este dispositivo
admin_session_start();
customer_logout();
$_SESSION = [];
session_destroy();
header('Location: ../');
