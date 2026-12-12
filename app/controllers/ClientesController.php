<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Cliente.php';

class ClientesController {
    private Cliente $modelo;

    public function __construct() {
        $db = Database::getConnection();
        $this->modelo = new Cliente($db);
    }

    public function index(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $clientes = $this->modelo->listarTodos();

        $flash = $_SESSION['flash_clientes'] ?? null;
        unset($_SESSION['flash_clientes']);

        require __DIR__ . '/../views/clientes/index.php';
    }

    public function guardar(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?modulo=clientes&accion=index');
            exit;
        }

        $nombre   = trim($_POST['nombre'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $notas    = trim($_POST['notas'] ?? '');

        $errores = [];
        if ($nombre === '') {
            $errores[] = 'El nombre del cliente es obligatorio.';
        }

        if (!empty($errores)) {
            $_SESSION['flash_clientes'] = [
                'tipo'    => 'error',
                'mensaje' => implode(' ', $errores)
            ];
            header('Location: index.php?modulo=clientes&accion=index');
            exit;
        }

        $nuevoId = $this->modelo->crear([
            'nombre'   => $nombre,
            'telefono' => $telefono,
            'notas'    => $notas
        ]);

        if ($nuevoId !== false) {
            $_SESSION['flash_clientes'] = [
                'tipo'    => 'ok',
                'mensaje' => 'Cliente registrado correctamente.'
            ];
            header("Location: index.php?modulo=clientes&accion=ver&id={$nuevoId}");
            exit;
        }

        $_SESSION['flash_clientes'] = [
            'tipo'    => 'error',
            'mensaje' => 'No se pudo registrar el cliente en la base de datos.'
        ];
        header('Location: index.php?modulo=clientes&accion=index');
        exit;
    }

    public function eliminarCliente(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?modulo=clientes&accion=index');
            exit;
        }

        $clienteId = isset($_POST['cliente_id']) ? (int) $_POST['cliente_id'] : 0;

        if ($clienteId > 0 && $this->modelo->eliminarCliente($clienteId)) {
            $_SESSION['flash_clientes'] = [
                'tipo'    => 'ok',
                'mensaje' => 'cliente eliminado.'
            ];
        } else {
            $_SESSION['flash_clientes'] = [
                'tipo'    => 'error',
                'mensaje' => 'No se pudo eliminar el cliente.'
            ];
        }

        header('Location: index.php?modulo=clientes&accion=index');
        exit;
    }

    public function ver(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0) {
            $_SESSION['flash_clientes'] = [
                'tipo'    => 'error',
                'mensaje' => 'Cliente no válido.'
            ];
            header('Location: index.php?modulo=clientes&accion=index');
            exit;
        }

        $cliente = $this->modelo->obtenerPorId($id);
        if (!$cliente) {
            $_SESSION['flash_clientes'] = [
                'tipo'    => 'error',
                'mensaje' => 'No se encontró la ficha del cliente.'
            ];
            header('Location: index.php?modulo=clientes&accion=index');
            exit;
        }

        $medidas = $this->modelo->obtenerMedidas($id);

        $flash = $_SESSION['flash_clientes'] ?? null;
        unset($_SESSION['flash_clientes']);

        require __DIR__ . '/../views/clientes/ver.php';
    }

    public function guardarMedidas(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?modulo=clientes&accion=index');
            exit;
        }

        $clienteId = isset($_POST['cliente_id']) ? (int) $_POST['cliente_id'] : 0;
        $nombres   = $_POST['nombre_medida'] ?? [];
        $valores   = $_POST['valor_medida'] ?? [];
        $unidades  = $_POST['unidad_medida'] ?? [];

        if ($clienteId <= 0 || !$this->modelo->obtenerPorId($clienteId)) {
            $_SESSION['flash_clientes'] = [
                'tipo'    => 'error',
                'mensaje' => 'Cliente no válido para registrar medidas.'
            ];
            header('Location: index.php?modulo=clientes&accion=index');
            exit;
        }

        $medidasValidas = [];
        $totalFilas = max(count((array) $nombres), count((array) $valores));

        for ($i = 0; $i < $totalFilas; $i++) {
            $nombreMedida = trim((string) ($nombres[$i] ?? ''));
            $valorRaw     = $valores[$i] ?? null;
            $unidad       = in_array(($unidades[$i] ?? 'cm'), ['cm', 'in'], true) ? $unidades[$i] : 'cm';

            // Ignorar filas completamente vacías adicionales
            if ($nombreMedida === '' && ($valorRaw === '' || $valorRaw === null)) {
                continue;
            }

            $valorNum = is_numeric($valorRaw) ? (float) $valorRaw : 0;

            if ($nombreMedida === '' || $valorNum <= 0) {
                $_SESSION['flash_clientes'] = [
                    'tipo'    => 'error',
                    'mensaje' => 'Cada medida debe tener un nombre y un valor numérico mayor a cero.'
                ];
                header("Location: index.php?modulo=clientes&accion=ver&id={$clienteId}");
                exit;
            }

            $medidasValidas[] = [
                'nombre_medida' => $nombreMedida,
                'valor'         => round($valorNum, 2),
                'unidad'        => $unidad
            ];
        }

        if (empty($medidasValidas)) {
            $_SESSION['flash_clientes'] = [
                'tipo'    => 'error',
                'mensaje' => 'Ingresa al menos una medida válida antes de guardar.'
            ];
            header("Location: index.php?modulo=clientes&accion=ver&id={$clienteId}");
            exit;
        }

        $guardado = $this->modelo->agregarMedidas($clienteId, $medidasValidas);

        $_SESSION['flash_clientes'] = $guardado
            ? ['tipo' => 'ok', 'mensaje' => 'Medidas guardadas correctamente en la ficha del cliente.']
            : ['tipo' => 'error', 'mensaje' => 'Ocurrió un error al guardar las medidas.'];

        header("Location: index.php?modulo=clientes&accion=ver&id={$clienteId}");
        exit;
    }

    public function eliminarMedida(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?modulo=clientes&accion=index');
            exit;
        }

        $clienteId = isset($_POST['cliente_id']) ? (int) $_POST['cliente_id'] : 0;
        $medidaId  = isset($_POST['medida_id']) ? (int) $_POST['medida_id'] : 0;

        if ($clienteId > 0 && $medidaId > 0 && $this->modelo->eliminarMedida($medidaId, $clienteId)) {
            $_SESSION['flash_clientes'] = [
                'tipo'    => 'ok',
                'mensaje' => 'Medida eliminada.'
            ];
        } else {
            $_SESSION['flash_clientes'] = [
                'tipo'    => 'error',
                'mensaje' => 'No se pudo eliminar la medida.'
            ];
        }

        header("Location: index.php?modulo=clientes&accion=ver&id={$clienteId}");
        exit;
    }
}