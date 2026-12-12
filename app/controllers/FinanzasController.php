<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Transaccion.php';

class FinanzasController {
    private Transaccion $modelo;

    public function __construct() {
        $db = Database::getConnection();
        $this->modelo = new Transaccion($db);
    }

    public function index(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $mes  = isset($_GET['mes']) ? max(1, min(12, (int) $_GET['mes'])) : (int) date('n');
        $anio = isset($_GET['anio']) ? max(2000, min(2100, (int) $_GET['anio'])) : (int) date('Y');

        $transacciones = $this->modelo->obtenerPorMes($mes, $anio);
        $totales       = $this->modelo->obtenerTotalesMes($mes, $anio);

        $flash = $_SESSION['flash_finanzas'] ?? null;
        unset($_SESSION['flash_finanzas']);

        require __DIR__ . '/../views/finanzas/index.php';
    }

    public function guardar(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?modulo=finanzas&accion=index');
            exit;
        }

        $tipo        = $_POST['tipo'] ?? '';
        $descripcion = trim($_POST['descripcion'] ?? '');
        $montoRaw    = (float) ($_POST['monto_original'] ?? 0);
        $moneda      = $_POST['moneda'] ?? '';
        $tasaRaw     = (float) ($_POST['tasa_cambio'] ?? 0);
        $fecha       = $_POST['fecha'] ?? date('Y-m-d');

        $mesRedirect  = (int) date('n', strtotime($fecha ?: 'now'));
        $anioRedirect = (int) date('Y', strtotime($fecha ?: 'now'));

        $errores = [];
        if (!in_array($tipo, ['ingreso', 'gasto'], true)) {
            $errores[] = 'Selecciona un tipo válido (ingreso o gasto).';
        }
        if ($descripcion === '') {
            $errores[] = 'La descripción es obligatoria.';
        }
        if ($montoRaw <= 0) {
            $errores[] = 'El monto debe ser mayor a cero.';
        }
        if (!in_array($moneda, ['VES', 'USD'], true)) {
            $errores[] = 'Selecciona una moneda válida (VES o USD).';
        }
        if ($tasaRaw <= 0) {
            $errores[] = 'La tasa de cambio debe ser mayor a cero.';
        }

        $fechaObj = DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$fechaObj || $fechaObj->format('Y-m-d') !== $fecha) {
            $errores[] = 'La fecha no tiene un formato válido.';
        }

        if (!empty($errores)) {
            $_SESSION['flash_finanzas'] = [
                'tipo'    => 'error',
                'mensaje' => implode(' ', $errores)
            ];
            header("Location: index.php?modulo=finanzas&accion=index&mes={$mesRedirect}&anio={$anioRedirect}");
            exit;
        }

        // Cálculo en servidor para mantener consistencia financiera
        $montoUsd = $moneda === 'VES'
            ? round($montoRaw / $tasaRaw, 2)
            : round($montoRaw, 2);

        $guardado = $this->modelo->crear([
            'tipo'           => $tipo,
            'descripcion'    => $descripcion,
            'monto_original' => round($montoRaw, 2),
            'moneda'         => $moneda,
            'tasa_cambio'    => round($tasaRaw, 4),
            'monto_usd'      => $montoUsd,
            'fecha'          => $fecha
        ]);

        $_SESSION['flash_finanzas'] = $guardado
            ? ['tipo' => 'ok', 'mensaje' => 'Movimiento registrado correctamente.']
            : ['tipo' => 'error', 'mensaje' => 'No se pudo guardar el movimiento en la base de datos.'];

        header("Location: index.php?modulo=finanzas&accion=index&mes={$mesRedirect}&anio={$anioRedirect}");
        exit;
    }
}