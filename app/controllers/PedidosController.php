<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Pedidos.php';

class PedidosController {
    private Pedido $modelo;

    public function __construct() {
        $db = Database::getConnection();
        $this->modelo = new Pedido($db);
    }

    public function index(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $estadoFiltro = $_GET['estado'] ?? '';
        $estadoFiltro = in_array($estadoFiltro, Pedido::ESTADOS_VALIDOS, true) ? $estadoFiltro : null;

        $pedidos  = $this->modelo->listar($estadoFiltro);
        $clientes = $this->modelo->obtenerClientesSelect();

        $flash = $_SESSION['flash_pedidos'] ?? null;
        unset($_SESSION['flash_pedidos']);

        require __DIR__ . '/../views/pedidos/index.php';
    }

    public function guardar(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?modulo=pedidos&accion=index');
            exit;
        }

        $clienteIdRaw  = $_POST['cliente_id'] ?? '';
        $clienteId     = ($clienteIdRaw !== '' && is_numeric($clienteIdRaw)) ? (int) $clienteIdRaw : null;
        $nombreCliente = trim($_POST['nombre_cliente'] ?? '');
        $tipoPedido    = $_POST['tipo_pedido'] ?? '';
        $fechaEntrega  = $_POST['fecha_entrega'] ?? '';
        $estado        = $_POST['estado'] ?? 'pendiente';
        $montoTotal    = is_numeric($_POST['monto_total'] ?? null) ? (float) $_POST['monto_total'] : -1;
        $montoAbonado  = is_numeric($_POST['monto_abonado'] ?? null) ? (float) $_POST['monto_abonado'] : -1;
        $moneda     = $_POST['moneda'] ?? 'USD';
        $tasaCambio = is_numeric($_POST['tasa_cambio'] ?? null) ? (float) $_POST['tasa_cambio'] : 1.0;
        $detalles = trim($_POST['detalles'] ?? '');
        
        $errores = [];
        if ($nombreCliente === '') {
            $errores[] = 'El nombre del cliente es obligatorio.';
        }
        if (!in_array($tipoPedido, Pedido::TIPOS_VALIDOS, true)) {
            $errores[] = 'Selecciona un tipo de pedido válido (costura, taza o resina).';
        }
        if (!in_array($estado, Pedido::ESTADOS_VALIDOS, true)) {
            $errores[] = 'Selecciona un estado de pedido válido.';
        }

        $fechaObj = DateTime::createFromFormat('Y-m-d', $fechaEntrega);
        if (!$fechaObj || $fechaObj->format('Y-m-d') !== $fechaEntrega) {
            $errores[] = 'Ingresa una fecha de entrega válida.';
        }

        if ($montoTotal < 0) {
            $errores[] = 'El monto total no puede ser negativo.';
        }
        if ($montoAbonado < 0) {
            $errores[] = 'El monto abonado no puede ser negativo.';
        }
        if ($montoTotal >= 0 && $montoAbonado >= 0 && $montoAbonado > $montoTotal) {
            $errores[] = 'El monto abonado no puede superar el monto total.';
        }

        if (!empty($errores)) {
            $_SESSION['flash_pedidos'] = [
                'tipo'    => 'error',
                'mensaje' => implode(' ', $errores)
            ];
            header('Location: index.php?modulo=pedidos&accion=index');
            exit;
        }

        if (!in_array($moneda, ['VES', 'USD'], true)) {
            $errores[] = 'Selecciona una moneda válida (USD o VES).';
        }
        if ($moneda === 'VES' && $tasaCambio <= 0) {
            $errores[] = 'Ingresa una tasa de cambio válida para montos en bolívares.';
        }
        if ($moneda === 'USD' && $tasaCambio <= 0) {
            $tasaCambio = 1.0;
        }
        $guardado = $this->modelo->crear([
            'cliente_id'     => $clienteId,
            'nombre_cliente' => $nombreCliente,
            'tipo_pedido'    => $tipoPedido,
            'detalles'       => $detalles !== '' ? $detalles : null,
            'fecha_entrega'  => $fechaEntrega,
            'estado'         => $estado,
            'moneda'         => $moneda,
            'tasa_cambio'    => round($tasaCambio, 4),
            'monto_total'    => round($montoTotal, 2),
            'monto_abonado'  => round($montoAbonado, 2)
        ]);

        $_SESSION['flash_pedidos'] = $guardado
            ? ['tipo' => 'ok', 'mensaje' => 'Pedido registrado correctamente.']
            : ['tipo' => 'error', 'mensaje' => 'No se pudo guardar el pedido en la base de datos.'];

        header('Location: index.php?modulo=pedidos&accion=index');
        exit;
    }

    public function actualizarEstado(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?modulo=pedidos&accion=index');
            exit;
        }

        $id           = isset($_POST['pedido_id']) ? (int) $_POST['pedido_id'] : 0;
        $estado       = $_POST['estado'] ?? '';
        $montoAbonado = is_numeric($_POST['monto_abonado'] ?? null) ? (float) $_POST['monto_abonado'] : -1;

        $montoTotal = $id > 0 ? $this->modelo->obtenerMontoTotal($id) : null;

        if ($montoTotal === null || !in_array($estado, Pedido::ESTADOS_VALIDOS, true) || $montoAbonado < 0) {
            $_SESSION['flash_pedidos'] = [
                'tipo'    => 'error',
                'mensaje' => 'Datos inválidos para actualizar el pedido.'
            ];
            header('Location: index.php?modulo=pedidos&accion=index');
            exit;
        }

        if ($montoAbonado > $montoTotal) {
            $_SESSION['flash_pedidos'] = [
                'tipo'    => 'error',
                'mensaje' => 'El monto abonado no puede exceder el monto total del pedido.'
            ];
            header('Location: index.php?modulo=pedidos&accion=index');
            exit;
        }

        $actualizado = $this->modelo->actualizarControl($id, $estado, round($montoAbonado, 2));

        $_SESSION['flash_pedidos'] = $actualizado
            ? ['tipo' => 'ok', 'mensaje' => 'Estado y abono del pedido actualizados.']
            : ['tipo' => 'error', 'mensaje' => 'No se pudo actualizar el pedido.'];

        header('Location: index.php?modulo=pedidos&accion=index');
        exit;
    }

    public function eliminar(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?modulo=pedidos&accion=index');
            exit;
        }

        $id = filter_var($_POST['pedido_id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id <= 0) {
            $_SESSION['flash_pedidos'] = [
                'tipo'    => 'error',
                'mensaje' => 'Selecciona un pedido válido para eliminar.'
            ];
            header('Location: index.php?modulo=pedidos&accion=index');
            exit;
        }

        $eliminado = $this->modelo->eliminar($id);
        $_SESSION['flash_pedidos'] = $eliminado
            ? ['tipo' => 'ok', 'mensaje' => 'Pedido eliminado correctamente.']
            : ['tipo' => 'error', 'mensaje' => 'No se encontró el pedido seleccionado.'];

        header('Location: index.php?modulo=pedidos&accion=index');
        exit;
    }
}