<?php
require '../vendor/autoload.php';
use Latte\Engine;

// Iniciar sesión para manejar datos de usuario y errores
session_start();
// Definimos el usuario 
$_SESSION['usuario'] = "Habib";
// Configurar Latte y registrarlo en Flight para usarlo en las rutas - Esto es por defecto
$latte = new Engine;
$latte->setTempDirectory('../cache');
Flight::set('view', $latte);

require '../app/config/routes.php';
Flight::start();