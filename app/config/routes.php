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
        //Filtro por TIPO (si no coincide, siguiente)
        if ($s_tipo !== '' && strpos(strtolower($tipo), $s_tipo) === false) {
            continue;
        }
        foreach ($regiones as $region => $pokemones) {
            //Filtro por REGIÓN
            if ($s_region !== '' && strpos(strtolower($region), $s_region) === false) {
                continue;
            }
            //Filtro por NOMBRE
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

// RUTA DASHBOARD
Flight::route('/dashboard', function () {
    $latte = Flight::get('view');
    
    $errores = $_SESSION['errores'] ?? [];
    $datos = $_SESSION['datos_temporales'] ?? ['tipo' => '', 'region' => '', 'nombre' => ''];

    // Limpiamos la sesión después de leer para que no aparezcan errores al recargar
    unset($_SESSION['errores']);
    unset($_SESSION['datos_temporales']);

    $latte->render('../app/views/dashboard.latte', [
        'title' => 'Dashboard',
        'usuario' => $_SESSION['usuario'],
        'errores' => $errores,
        'form' => $datos // Pasamos los datos a la plantilla
    ]);
});
//RUTA PROCESAR INSERCIÓN (POST)
Flight::route('POST /insertar', function () {
    $tipo = strtolower(trim(Flight::request()->data->tipo));
    $region = trim(Flight::request()->data->region);
    $nombre = trim(Flight::request()->data->nombre);
    
    $errores = [];

    //Verificación: No NULL / No vacíos
    if (empty($tipo) || empty($region) || empty($nombre)) {
        $errores[] = "Todos los campos son obligatorios.";
    }
    //Verificación: No caracteres numéricos en el nombre
    if (preg_match('~[0-9]~', $nombre)) {
        $errores[] = "El nombre del Pokémon no puede contener números.";
    }
    //Verificación: Longitud mínima
    if (strlen($nombre) < 3 || strlen($nombre) > 50 ) {
        $errores[] = "El nombre debe tener entre 3 y 50 caracteres.";
    }
    // Cargar datos actuales para duplicados
    $data = json_decode(file_get_contents('../data/pokemones.json'), true);

    //Verificación: No duplicados
    if (isset($data[$tipo][$region]) && in_array($nombre, $data[$tipo][$region])) {
        $errores[] = "El Pokémon '$nombre' ya existe en $region para el tipo $tipo.";
    }

    // Si hay errores, volver al dashboard
    if (!empty($errores)) {
        $_SESSION['errores'] = $errores;
        
        // Guardamos los datos enviados para repintar el formulario
        $_SESSION['datos_temporales'] = [
            'tipo' => $tipo,
            'region' => $region,
            'nombre' => $nombre
        ];
        
        Flight::redirect('/dashboard');
        return;
    }
    // Si la inserción es exitosa, limpiamos los datos temporales por si acaso
    unset($_SESSION['datos_temporales']);

    // Si todo está bien, insertar
    $data[$tipo][$region][] = $nombre;
    file_put_contents('../data/pokemones.json', json_encode($data, JSON_PRETTY_PRINT));
    Flight::redirect('/');
});