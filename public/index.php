<?php
require '../vendor/autoload.php';
use Latte\Engine;

// Iniciar sesión para manejar datos de usuario y errores
session_start();

// Si no hay usuario, creamos uno para la práctica
if (!isset($_SESSION['usuario'])) {
    $_SESSION['usuario'] = "Usuario Invitado";
}

// Configurar Latte y registrarlo en Flight para usarlo en las rutas
$latte = new Engine;
$latte->setTempDirectory('../cache');
Flight::set('view', $latte);

require '../app/config/routes.php';
Flight::start();