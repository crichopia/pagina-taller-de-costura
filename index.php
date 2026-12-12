<?php
// Cargar Composer desde la raíz del proyecto.
require_once __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__, null, false);
$dotenv->safeLoad();// Enrutador principal (Front Controller).
// public/index.php (Ejemplo básico de enrutamiento)
$modulo = $_GET['modulo'] ?? 'finanzas';
$accion = $_GET['accion'] ?? 'index';

switch ($modulo) {
    case 'finanzas':
        require_once __DIR__ . '/app/controllers/FinanzasController.php';
        $controller = new FinanzasController();
        break;
    case 'clientes':
        require_once __DIR__ . '/app/controllers/ClientesController.php';
        $controller = new ClientesController();
        break;
    default:
        die("Módulo no encontrado");
}

if (method_exists($controller, $accion)) {
    $controller->$accion();
}