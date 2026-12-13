<?php
$rootDir = dirname(__DIR__);

require_once $rootDir . '/vendor/autoload.php';

if (class_exists(Dotenv\Dotenv::class)) {
    $dotenv = Dotenv\Dotenv::createImmutable($rootDir);
    $dotenv->safeLoad();
}

$modulo = $_GET['modulo'] ?? 'finanzas';
$accion = $_GET['accion'] ?? 'index';

switch ($modulo) {
    case 'finanzas':
        require_once $rootDir . '/app/controllers/FinanzasController.php';
        $controller = new FinanzasController();
        break;
    case 'clientes':
        require_once $rootDir . '/app/controllers/ClientesController.php';
        $controller = new ClientesController();
        break;
    case 'pedidos':
        require_once $rootDir . '/app/controllers/PedidosController.php';
        $controller = new PedidosController();
        break;
    default:
        http_response_code(404);
        die("Módulo no encontrado");
}

if (method_exists($controller, $accion)) {
    $controller->$accion();
} else {
    http_response_code(404);
    die("Acción no encontrada");
}