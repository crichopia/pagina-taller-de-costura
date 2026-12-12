<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api/index.php'));
$projectBaseUrl = str_replace('\\', '/', rtrim(dirname($scriptDir), '/\\'));
$projectBaseUrl = $projectBaseUrl === '' ? '/' : $projectBaseUrl . '/';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fichas de Clientes - Taller de Costura</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($projectBaseUrl, ENT_QUOTES, 'UTF-8') ?>src/css/style.css">
</head>
<body>
<div class="contenedor">
    <div class="barra-nav">
        <h1>Fichas de Clientes</h1>
        <div class="barra-nav">
            <div class="acciones-nav">
                <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
            </div>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="<?= $flash['tipo'] === 'ok' ? 'alerta-ok' : 'alerta-error' ?>">
            <?= htmlspecialchars($flash['mensaje'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- Formulario Nuevo Cliente -->
    <div class="panel">
        <h2>Registrar nuevo cliente</h2>
        <form method="POST" action="index.php?modulo=clientes&accion=guardar">
            <div class="form-grid">
                <div class="campo">
                    <label for="nombre">Nombre completo *</label>
                    <input type="text" id="nombre" name="nombre" placeholder="Ej. María Pérez" required>
                </div>

                <div class="campo">
                    <label for="telefono">Teléfono / WhatsApp</label>
                    <input type="text" id="telefono" name="telefono" placeholder="Ej. 0414-0000000">
                </div>

                <div class="campo full">
                    <label for="notas">Notas adicionales</label>
                    <textarea id="notas" name="notas" rows="2" placeholder="Preferencias de ajuste, postura o observaciones"></textarea>
                </div>
            </div>

            <button type="submit">Guardar cliente</button>
        </form>
    </div>

    <!-- Listado de Clientes -->
    <div class="panel">
        <h2>Clientes registrados (<?= count($clientes) ?>)</h2>
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Teléfono</th>
                    <th>Medidas</th>
                    <th>Ficha</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($clientes)): ?>
                    <tr>
                        <td colspan="4">Aún no hay clientes registrados.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($clientes as $c): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><?= htmlspecialchars($c['telefono'] ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) $c['total_medidas'] ?></td>
                            <td>
                                <a class="btn-ver" href="index.php?modulo=clientes&accion=ver&id=<?= (int) $c['id'] ?>">
                                    Ver ficha y medidas
                                </a>
                            </td>
                            <td>
                                <form method="POST" action="index.php?modulo=clientes&accion=eliminarCliente" onsubmit="return confirm('¿Está seguro de eliminar este cliente? Esta acción no se puede deshacer.');">
                                    <input type="hidden" name="cliente_id" value="<?= (int) $c['id'] ?>">
                                    <button type="submit" class="btn-eliminar">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>