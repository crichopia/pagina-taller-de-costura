<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api/index.php'));
$projectBaseUrl = str_replace('\\', '/', rtrim(dirname($scriptDir), '/\\'));
$projectBaseUrl = $projectBaseUrl === '' ? '/' : $projectBaseUrl . '/';
$meses = [
    1  => 'Enero', 2  => 'Febrero', 3  => 'Marzo', 4  => 'Abril',
    5  => 'Mayo', 6  => 'Junio', 7  => 'Julio', 8  => 'Agosto',
    9  => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finanzas - Taller de Costura</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($projectBaseUrl, ENT_QUOTES, 'UTF-8') ?>src/css/styles.css">
</head>
<body>
<div class="contenedor">
    <div class="barra-nav">
        <h1>Módulo de Finanzas</h1>
            <div style="display: flex; align-items: center; gap: 12px;">
                <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
            </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="<?= $flash['tipo'] === 'ok' ? 'alerta-ok' : 'alerta-error' ?>">
            <?= htmlspecialchars($flash['mensaje'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- Filtro por Mes y Año -->
    <form method="GET" action="index.php" class="filtro-mes">
        <input type="hidden" name="modulo" value="finanzas">
        <input type="hidden" name="accion" value="index">

        <label for="mes">Mes:</label>
        <select id="mes" name="mes">
            <?php foreach ($meses as $num => $nombre): ?>
                <option value="<?= $num ?>" <?= $num === $mes ? 'selected' : '' ?>>
                    <?= $nombre ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="anio">Año:</label>
        <input type="number" id="anio" name="anio" value="<?= $anio ?>" min="2000" max="2100">

        <button type="submit">Ver mes</button>
    </form>

    <!-- Totales del Mes -->
    <div class="tarjetas">
        <div class="tarjeta">
            <small>Ingresos del mes (<?= $meses[$mes] ?> <?= $anio ?>)</small>
            <strong class="badge-ingreso">$<?= number_format($totales['total_ingresos_usd'], 2) ?> USD</strong>
        </div>
        <div class="tarjeta">
            <small>Gastos del mes (<?= $meses[$mes] ?> <?= $anio ?>)</small>
            <strong class="badge-gasto">$<?= number_format($totales['total_gastos_usd'], 2) ?> USD</strong>
        </div>
        <div class="tarjeta">
            <small>Balance neto del mes</small>
            <strong>$<?= number_format($totales['balance_usd'], 2) ?> USD</strong>
        </div>
    </div>

    <!-- Formulario de Registro -->
    <div class="panel">
        <h2>Registrar ingreso o gasto</h2>
        <form method="POST" action="index.php?modulo=finanzas&accion=guardar" id="form-transaccion">
            <div class="form-grid">
                <div class="campo">
                    <label for="tipo">Tipo</label>
                    <select id="tipo" name="tipo" required>
                        <option value="ingreso">Ingreso</option>
                        <option value="gasto">Gasto</option>
                    </select>
                </div>

                <div class="campo">
                    <label for="fecha">Fecha</label>
                    <input type="date" id="fecha" name="fecha" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="campo">
                    <label for="descripcion">Descripción</label>
                    <input type="text" id="descripcion" name="descripcion" placeholder="Ej. Ajuste de vestido / Compra de hilos" required>
                </div>

                <div class="campo">
                    <label for="moneda">Moneda</label>
                    <select id="moneda" name="moneda" required>
                        <option value="VES">Bolívares (VES)</option>
                        <option value="USD">Dólares (USD)</option>
                    </select>
                </div>

                <div class="campo">
                    <label for="monto_original">Monto</label>
                    <input type="number" step="0.01" min="0.01" id="monto_original" name="monto_original" placeholder="0.00" required>
                </div>

                <div class="campo">
                    <label for="tasa_cambio">Tasa de cambio (Bs / USD)</label>
                    <input type="number" step="0.0001" min="0.0001" id="tasa_cambio" name="tasa_cambio" placeholder="Cargando tasa..." required>
                </div>
            </div>

            <div class="preview-conversion" id="preview-conversion">
                Equivalente estimado: <strong>$0.00 USD</strong>
            </div>

            <button type="submit">Guardar movimiento</button>
        </form>
    </div>

    <!-- Listado del Mes -->
    <div class="panel">
        <h2>Movimientos de <?= $meses[$mes] ?> <?= $anio ?></h2>
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Tipo</th>
                    <th>Descripción</th>
                    <th>Monto original</th>
                    <th>Tasa</th>
                    <th>Equivalente USD</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transacciones)): ?>
                    <tr>
                        <td colspan="6">No hay movimientos registrados en este mes.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transacciones as $t): ?>
                        <tr>
                            <td><?= htmlspecialchars($t['fecha'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="<?= $t['tipo'] === 'ingreso' ? 'badge-ingreso' : 'badge-gasto' ?>">
                                    <?= ucfirst(htmlspecialchars($t['tipo'], ENT_QUOTES, 'UTF-8')) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($t['descripcion'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?= number_format((float) $t['monto_original'], 2) ?>
                                <?= htmlspecialchars($t['moneda'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td><?= number_format((float) $t['tasa_cambio'], 4) ?></td>
                            <td><strong>$<?= number_format((float) $t['monto_usd'], 2) ?> USD</strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const inputMonto = document.getElementById('monto_original');
    const selectMoneda = document.getElementById('moneda');
    const inputTasa = document.getElementById('tasa_cambio');
    const preview = document.getElementById('preview-conversion');
    const STORAGE_KEY = 'tasa_dolar_oficial_cache';

    async function cargarTasaOficial() {
        const cacheGuardado = localStorage.getItem(STORAGE_KEY);
        if (cacheGuardado && !inputTasa.value) {
            inputTasa.value = cacheGuardado;
            actualizarConversion();
        }

        try {
            const resp = await fetch('https://ve.dolarapi.com/v1/dolares/oficial');
            if (!resp.ok) throw new Error('Error en DolarAPI');
            const data = await resp.json();
            if (data && typeof data.promedio === 'number' && data.promedio > 0) {
                const tasa = data.promedio.toFixed(4);
                inputTasa.value = tasa;
                localStorage.setItem(STORAGE_KEY, tasa);
                actualizarConversion();
            }
        } catch (err) {
            console.warn('No se pudo consultar DolarAPI en vivo, usando respaldo si existe.', err);
        }
    }

    function actualizarConversion() {
        const monto = parseFloat(inputMonto.value) || 0;
        const tasa = parseFloat(inputTasa.value) || 0;
        const moneda = selectMoneda.value;

        if (monto <= 0 || tasa <= 0) {
            preview.innerHTML = 'Equivalente estimado: <strong>$0.00 USD</strong>';
            return;
        }

        if (moneda === 'VES') {
            const usd = monto / tasa;
            preview.innerHTML = `Equivalente estimado: <strong>$${usd.toFixed(2)} USD</strong> (a tasa ${tasa.toFixed(4)} Bs/USD)`;
        } else {
            const ves = monto * tasa;
            preview.innerHTML = `Monto en dólares: <strong>$${monto.toFixed(2)} USD</strong> (equivale a <strong>Bs. ${ves.toFixed(2)}</strong>)`;
        }
    }

    inputMonto.addEventListener('input', actualizarConversion);
    selectMoneda.addEventListener('change', actualizarConversion);
    inputTasa.addEventListener('input', actualizarConversion);

    cargarTasaOficial();
})();
</script>
</body>
</html>