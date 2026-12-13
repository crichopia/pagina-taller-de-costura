<?php
$etiquetasTipo = [
    'costura' => 'Costura',
    'taza'    => 'Taza',
    'resina'  => 'Resina',
    'dtf'     => 'DTF'
];
$etiquetasEstado = [
    'pendiente'  => 'Pendiente',
    'en_proceso' => 'En proceso',
    'listo'      => 'Listo',
    'entregado'  => 'Entregado',
    'cancelado'  => 'Cancelado'
];
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api/index.php'));
$projectBaseUrl = str_replace('\\', '/', rtrim(dirname($scriptDir), '/\\'));
$projectBaseUrl = $projectBaseUrl === '' ? '/' : $projectBaseUrl . '/';
$pageTitle = 'Pedidos - Taller de Costura';
?>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<body class="vista-pedidos">
<div class="contenedor">

    <div class="barra-nav">
        <h1>Registro y Control de Pedidos</h1>
            <div style="display: flex; align-items: center; gap: 12px;">
                <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
            </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="<?= $flash['tipo'] === 'ok' ? 'alerta-ok' : 'alerta-error' ?>">
            <?= htmlspecialchars($flash['mensaje'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- Formulario Nuevo Pedido -->
    <div class="panel">
        <h2>Registrar nuevo pedido</h2>
        <form method="POST" action="index.php?modulo=pedidos&accion=guardar">
            <div class="form-grid">
                <div class="campo">
                    <label for="cliente_id">Cliente registrado (opcional)</label>
                    <select id="cliente_id" name="cliente_id">
                        <option value="">-- Seleccionar cliente --</option>
                        <?php foreach ($clientes as $cli): ?>
                            <option value="<?= (int) $cli['id'] ?>" data-nombre="<?= htmlspecialchars($cli['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($cli['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="nombre_cliente">Nombre del cliente *</label>
                    <input type="text" id="nombre_cliente" name="nombre_cliente" placeholder="Ej. Ana Gómez" required>
                </div>

                <div class="campo">
                    <label for="tipo_pedido">Tipo de pedido *</label>
                    <select id="tipo_pedido" name="tipo_pedido" required>
                        <option value="costura">Costura</option>
                        <option value="taza">Taza</option>
                        <option value="resina">Resina</option>
                        <option value="dtf">DTF</option>
                    </select>
                </div>

                <div class="campo" style="grid-column: 1 / -1;">
                    <label for="detalles">Detalles del pedido</label>
                    <input type="text" id="detalles" name="detalles" placeholder="Ej. Talla M, color azul marino, nombre bordado en el pecho">
                </div>

                <div class="campo">
                    <label for="fecha_entrega">Fecha de entrega *</label>
                    <input type="date" id="fecha_entrega" name="fecha_entrega" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="campo">
                    <label for="estado">Estado del pedido *</label>
                    <select id="estado" name="estado" required>
                        <?php foreach ($etiquetasEstado as $clave => $texto): ?>
                            <option value="<?= $clave ?>"><?= $texto ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="moneda">Moneda (Total y Abono) *</label>
                    <select id="moneda" name="moneda" required>
                        <option value="USD">Dólares (USD)</option>
                        <option value="VES">Bolívares (VES)</option>
                    </select>
                </div>

                <div class="campo" id="campo-tasa" style="display: none;">
                    <label for="tasa_cambio">Tasa de cambio (Bs / USD) *</label>
                    <input type="number" step="0.0001" min="0.0001" id="tasa_cambio" name="tasa_cambio" value="1.0000">
                </div>

                <div class="campo">
                    <label for="monto_total" id="label-total">Monto total (USD) *</label>
                    <input type="number" step="0.01" min="0" id="monto_total" name="monto_total" placeholder="0.00" required>
                </div>

                <div class="campo">
                    <label for="monto_abonado" id="label-abonado">Monto abonado (USD) *</label>
                    <input type="number" step="0.01" min="0" id="monto_abonado" name="monto_abonado" value="0.00" required>
                </div>
            <button type="submit" class="btn-guardar-form">Guardar pedido</button>
        </form>
        <p id="resumen-moneda-pedido" style="margin-top: 10px; font-size: 13px; color: #374151; width: 100%;"></p>
    </div>

    <!-- Filtro y Listado de Pedidos -->
    <div class="panel">
        <h2>Pedidos registrados (<?= count($pedidos) ?>)</h2>

        <form method="GET" action="index.php" class="filtro-bar">
            <input type="hidden" name="modulo" value="pedidos">
            <input type="hidden" name="accion" value="index">

            <label for="filtro-estado">Filtrar por estado:</label>
            <select id="filtro-estado" name="estado">
                <option value="">Todos</option>
                <?php foreach ($etiquetasEstado as $clave => $texto): ?>
                    <option value="<?= $clave ?>" <?= $estadoFiltro === $clave ? 'selected' : '' ?>>
                        <?= $texto ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Filtrar</button>
        </form>
        
        <div class="tabla-scroll">
        <table>
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Tipo</th>
                    <th>Detalles</th>
                    <th>Entrega</th>
                    <th>Total</th>
                    <th>Abonado</th>
                    <th>Control de estado y abono</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pedidos)): ?>
                    <tr>
                        <td colspan="8">No hay pedidos registrados con este criterio.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pedidos as $p): ?>
                        <?php
                            $simbolo = $p['moneda'] === 'VES' ? 'Bs.' : '$';
                            $sufijo  = $p['moneda'] === 'VES' ? ' VES' : ' USD';
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($p['nombre_cliente'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><?= htmlspecialchars($etiquetasTipo[$p['tipo_pedido']] ?? $p['tipo_pedido'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="text-align:justify; max-width: 300px;">
                                <?= htmlspecialchars($p['detalles'] ?: '—', ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td><?= htmlspecialchars($p['fecha_entrega'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $simbolo . ' ' . number_format((float) $p['monto_total'], 2) . $sufijo ?></td>
                            <td><?= $simbolo . ' ' . number_format((float) $p['monto_abonado'], 2) . $sufijo ?></td>
                            <td>
                                <form method="POST" action="index.php?modulo=pedidos&accion=actualizarEstado" class="inline-control">
                                    <input type="hidden" name="pedido_id" value="<?= (int) $p['id'] ?>">

                                    <select name="estado" aria-label="Estado del pedido">
                                        <?php foreach ($etiquetasEstado as $clave => $texto): ?>
                                            <option value="<?= $clave ?>" <?= $p['estado'] === $clave ? 'selected' : '' ?>>
                                                <?= $texto ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <input type="number"
                                            step="0.01"
                                            min="0"
                                            max="<?= htmlspecialchars((string) $p['monto_total'], ENT_QUOTES, 'UTF-8') ?>"
                                            name="monto_abonado"
                                            value="<?= number_format((float) $p['monto_abonado'], 2, '.', '') ?>"
                                            aria-label="Monto abonado">

                                    <button type="submit" class="btn-actualizar">Actualizar</button>
                                </form>
                            </td>
                            <td>
                                <form method="POST" action="index.php?modulo=pedidos&accion=eliminar" class="inline-control" onsubmit="return confirm('¿Eliminar este pedido? Esta acción no se puede deshacer.');">
                                    <input type="hidden" name="pedido_id" value="<?= (int) $p['id'] ?>">
                                    <button type="submit" class="btn-eliminar">
                                        <i class="fa-solid fa-trash"></i> 
                                        <span class="btn-text">Eliminar</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<script>
(function () {
    const selectCliente = document.getElementById('cliente_id');
    const inputNombre = document.getElementById('nombre_cliente');

    if (!selectCliente || !inputNombre) return;

    selectCliente.addEventListener('change', function () {
        const opcion = selectCliente.options[selectCliente.selectedIndex];
        const nombreCli = opcion ? opcion.getAttribute('data-nombre') : '';
        if (nombreCli) {
            inputNombre.value = nombreCli;
        }
    });
})();
(function () {
    const selectMoneda = document.getElementById('moneda');
    const campoTasa = document.getElementById('campo-tasa');
    const inputTasa = document.getElementById('tasa_cambio');
    const inputTotal = document.getElementById('monto_total');
    const inputAbonado = document.getElementById('monto_abonado');
    const labelTotal = document.getElementById('label-total');
    const labelAbonado = document.getElementById('label-abonado');
    const resumen = document.getElementById('resumen-moneda-pedido');

    if (!selectMoneda || !inputTotal || !inputAbonado) return;

    async function obtenerTasaOficial() {
        try {
            const resp = await fetch('https://ve.dolarapi.com/v1/dolares/oficial');
            if (!resp.ok) return;
            const data = await resp.json();
            if (data && typeof data.promedio === 'number' && data.promedio > 0) {
                if (selectMoneda.value === 'VES' && (!parseFloat(inputTasa.value) || parseFloat(inputTasa.value) === 1)) {
                    inputTasa.value = data.promedio.toFixed(4);
                }
                inputTasa.dataset.oficial = data.promedio.toFixed(4);
                actualizarVistaMoneda();
            }
        } catch (e) {
            // Sin bloqueo si falla la red
        }
    }

    function actualizarVistaMoneda() {
        const moneda = selectMoneda.value;
        const total = parseFloat(inputTotal.value) || 0;
        const abonado = parseFloat(inputAbonado.value) || 0;
        const tasa = parseFloat(inputTasa.value) || 0;

        if (moneda === 'VES') {
            campoTasa.style.display = 'flex';
            labelTotal.textContent = 'Monto total (VES) *';
            labelAbonado.textContent = 'Monto abonado (VES) *';
            if (inputTasa.dataset.oficial && (!tasa || tasa === 1)) {
                inputTasa.value = inputTasa.dataset.oficial;
            }
            const tasaActual = parseFloat(inputTasa.value) || 0;
            const totalUsd = tasaActual > 0 ? total / tasaActual : 0;
            const abonadoUsd = tasaActual > 0 ? abonado / tasaActual : 0;
            resumen.textContent = `Referencia en USD (tasa ${tasaActual.toFixed(4)}): Total $${totalUsd.toFixed(2)} | Abonado $${abonadoUsd.toFixed(2)}`;
        } else {
            campoTasa.style.display = 'none';
            labelTotal.textContent = 'Monto total (USD) *';
            labelAbonado.textContent = 'Monto abonado (USD) *';
            const tasaRef = parseFloat(inputTasa.dataset.oficial) || 0;
            resumen.textContent = tasaRef > 0
                ? `Referencia en Bs. (tasa ${tasaRef.toFixed(4)}): Total Bs. ${(total * tasaRef).toFixed(2)} | Abonado Bs. ${(abonado * tasaRef).toFixed(2)}`
                : '';
        }
    }

    selectMoneda.addEventListener('change', actualizarVistaMoneda);
    inputTasa.addEventListener('input', actualizarVistaMoneda);
    inputTotal.addEventListener('input', actualizarVistaMoneda);
    inputAbonado.addEventListener('input', actualizarVistaMoneda);

    obtenerTasaOficial();
    actualizarVistaMoneda();
})();
</script>
</body>
</html>