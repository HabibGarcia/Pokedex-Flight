<?php
// --- RUTA INICIO ---
Flight::route('/', function () {
    $latte = Flight::get('view');
    $datosJson = json_decode(file_get_contents('../data/pokemones.json'), true);
    
    // Capturar los tres campos de búsqueda
    $s_tipo   = strtolower(trim(Flight::request()->query->tipo));
    $s_region = strtolower(trim(Flight::request()->query->region));
    $s_nombre = strtolower(trim(Flight::request()->query->nombre));

    $resultados = [];

    foreach ($datosJson as $tipo => $regiones) {
        // 1. Filtro por TIPO (si se envió y no coincide, saltamos este tipo)
        if ($s_tipo !== '' && strpos(strtolower($tipo), $s_tipo) === false) {
            continue;
        }
        foreach ($regiones as $region => $pokemones) {
            // 2. Filtro por REGIÓN
            if ($s_region !== '' && strpos(strtolower($region), $s_region) === false) {
                continue;
            }

            // 3. Filtro por NOMBRE
            $pokemonesFiltrados = [];
            foreach ($pokemones as $p) {
                if ($s_nombre === '' || strpos(strtolower($p), $s_nombre) !== false) {
                    $pokemonesFiltrados[] = $p;
                }
            }

            // Solo añadimos al resultado si hay pokémones que pasaron el filtro de nombre
            if (!empty($pokemonesFiltrados)) {
                $resultados[$tipo][$region] = $pokemonesFiltrados;
            }
        }
    }

    $latte->render('../app/views/home.latte', [
        'title' => 'Buscador de Pokémon',
        'usuario' => $_SESSION['usuario'],
        'pokemones' => $resultados,
        'filtros' => Flight::request()->query // Para mantener los valores en los inputs
    ]);
});

// --- RUTA DASHBOARD ---
Flight::route('/dashboard', function () {
    $latte = Flight::get('view');
    
    // Recuperar errores de la sesión si existen
    $errores = $_SESSION['errores'] ?? [];
    unset($_SESSION['errores']); // Limpiar errores después de leerlos

    $latte->render('../app/views/dashboard.latte', [
        'title' => 'Dashboard',
        'usuario' => $_SESSION['usuario'],
        'errores' => $errores
    ]);
});

// --- RUTA PROCESAR INSERCIÓN (POST) ---
Flight::route('POST /insertar', function () {
    $tipo = strtolower(trim(Flight::request()->data->tipo));
    $region = trim(Flight::request()->data->region);
    $nombre = trim(Flight::request()->data->nombre);
    
    $errores = [];

    // 1. Verificación: No NULL / No vacíos
    if (empty($tipo) || empty($region) || empty($nombre)) {
        $errores[] = "Todos los campos son obligatorios.";
    }

    // 2. Verificación: No caracteres numéricos en el nombre
    if (preg_match('~[0-9]~', $nombre)) {
        $errores[] = "El nombre del Pokémon no puede contener números.";
    }

    // 3. Verificación: Longitud mínima (ejemplo 3 caracteres)
    if (strlen($nombre) < 3) {
        $errores[] = "El nombre debe tener al menos 3 caracteres.";
    }

    // Cargar datos actuales para duplicados
    $data = json_decode(file_get_contents('../data/pokemones.json'), true);

    // 4. Verificación: No duplicados
    if (isset($data[$tipo][$region]) && in_array($nombre, $data[$tipo][$region])) {
        $errores[] = "El Pokémon '$nombre' ya existe en $region para el tipo $tipo.";
    }

    // Si hay errores, volver al dashboard
    if (!empty($errores)) {
        $_SESSION['errores'] = $errores;
        Flight::redirect('/dashboard');
        return;
    }

    // Si todo está bien, insertar
    $data[$tipo][$region][] = $nombre;
    file_put_contents('../data/pokemones.json', json_encode($data, JSON_PRETTY_PRINT));

    Flight::redirect('/');
});