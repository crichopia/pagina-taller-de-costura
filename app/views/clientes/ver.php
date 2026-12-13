<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api/index.php'));
$projectBaseUrl = str_replace('\\', '/', rtrim(dirname($scriptDir), '/\\'));
$projectBaseUrl = $projectBaseUrl === '' ? '/' : $projectBaseUrl . '/';
?>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<title>Ficha de <?= htmlspecialchars($cliente['nombre'], ENT_QUOTES, 'UTF-8') ?> - Taller de Costura</title>
<body>
<div class="contenedor">
    <div class="barra-nav">
        <h1>Ficha de Cliente</h1>
        <div>
            <a href="index.php?modulo=clientes&accion=index">
                <i class="fa-solid fa-arrow-left"></i> 
                <span class="btn-text">Volver a clientes</span>
            </a>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="<?= $flash['tipo'] === 'ok' ? 'alerta-ok' : 'alerta-error' ?>">
            <?= htmlspecialchars($flash['mensaje'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- Datos de Contacto -->
    <div class="panel datos-contacto">
        <h2><?= htmlspecialchars($cliente['nombre'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p><strong>Teléfono:</strong> <?= htmlspecialchars($cliente['telefono'] ?: 'No registrado', ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Notas:</strong> <?= nl2br(htmlspecialchars($cliente['notas'] ?: 'Sin notas', ENT_QUOTES, 'UTF-8')) ?></p>
    </div>

    <!-- Agregar Medidas Dinámicamente -->
    <div class="panel">
        <h2>Registrar nuevas medidas</h2>
        <form method="POST" action="index.php?modulo=clientes&accion=guardarMedidas">
            <input type="hidden" name="cliente_id" value="<?= (int) $cliente['id'] ?>">

            <div id="contenedor-medidas">
                <div class="fila-medida">
                    <input type="text" name="nombre_medida[]" placeholder="Nombre de la medida (Ej. Contorno de cintura)" required>
                    <input type="number" step="0.01" min="0.01" name="valor_medida[]" placeholder="Medida (Ej. 74.5)" required>
                    <select name="unidad_medida[]">
                        <option value="cm">cm</option>
                        <option value="in">in</option>
                    </select>
                    <button type="button" class="btn-eliminar btn-quitar-fila">Quitar</button>
                </div>
            </div>

            <div class="botones-acciones">
                <button type="button" id="btn-agregar-fila" class="btn-secundario">+ Agregar otra medida</button>
                <button type="submit">Guardar medidas</button>
            </div>
        </form>
    </div>

    <!-- Tabla de Medidas Guardadas -->
    <div class="panel">
        <h2>Medidas registradas (<?= count($medidas) ?>)</h2>
        <table>
            <thead>
                <tr>
                    <th>Nombre de la medida</th>
                    <th>Medida</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($medidas)): ?>
                    <tr>
                        <td colspan="3">Este cliente aún no tiene medidas registradas.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($medidas as $m): ?>
                        <tr>
                            <td><?= htmlspecialchars($m['nombre_medida'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <strong><?= number_format((float) $m['valor'], 2) ?></strong>
                                <?= htmlspecialchars($m['unidad'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <form method="POST" action="index.php?modulo=clientes&accion=eliminarMedida" class="form-eliminar-medida" onsubmit="return confirm('¿Eliminar esta medida?');">
                                    <input type="hidden" name="cliente_id" value="<?= (int) $cliente['id'] ?>">
                                    <input type="hidden" name="medida_id" value="<?= (int) $m['id'] ?>">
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

<script>
(function () {
    const contenedor = document.getElementById('contenedor-medidas');
    const btnAgregar = document.getElementById('btn-agregar-fila');

    function crearFilaMedida() {
        const fila = document.createElement('div');
        fila.className = 'fila-medida';
        fila.innerHTML = `
            <input type="text" name="nombre_medida[]" placeholder="Nombre de la medida (Ej. Largo de manga)" required>
            <input type="number" step="0.01" min="0.01" name="valor_medida[]" placeholder="Medida (Ej. 58.0)" required>
            <select name="unidad_medida[]">
                <option value="cm">cm</option>
                <option value="in">in</option>
            </select>
            <button type="button" class="btn-eliminar btn-quitar-fila">Quitar</button>
        `;
        return fila;
    }

    btnAgregar.addEventListener('click', function () {
        contenedor.appendChild(crearFilaMedida());
    });

    contenedor.addEventListener('click', function (e) {
        if (!e.target.classList.contains('btn-quitar-fila')) return;
        const filas = contenedor.querySelectorAll('.fila-medida');
        if (filas.length > 1) {
            e.target.closest('.fila-medida').remove();
        } else {
            filas[0].querySelectorAll('input').forEach(inp => inp.value = '');
        }
    });
})();
</script>
</body>
</html>