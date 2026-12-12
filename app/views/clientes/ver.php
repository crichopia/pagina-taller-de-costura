<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ficha de <?= htmlspecialchars($cliente['nombre'], ENT_QUOTES, 'UTF-8') ?> - Taller de Costura</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; background: #f6f7f9; color: #222; }
        .contenedor { max-width: 1000px; margin: 0 auto; }
        .barra-nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .barra-nav a { text-decoration: none; padding: 8px 14px; background: #1f2937; color: #fff; border-radius: 6px; font-size: 14px; }
        .panel { background: #fff; padding: 18px; border-radius: 8px; border: 1px solid #e5e7eb; margin-bottom: 20px; }
        .datos-contacto p { margin: 6px 0; font-size: 14px; }
        .fila-medida { display: grid; grid-template-columns: 2fr 1fr 90px auto; gap: 10px; margin-bottom: 10px; align-items: center; }
        .fila-medida input, .fila-medida select { padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; }
        button { padding: 10px 16px; background: #0f766e; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .btn-secundario { background: #334155; margin-right: 8px; }
        .btn-eliminar { background: #dc2626; padding: 6px 10px; font-size: 12px; }
        .botones-acciones{ margin-top: 12px; display: flex; justify-content: flex-start; @media (max-width: 720px) { justify-content: center; } }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { padding: 10px; border-bottom: 1px solid #e5e7eb; text-align: left; font-size: 14px; }
        th { background: #f8fafc; }
        .alerta-ok { padding: 10px 14px; background: #dcfce7; color: #166534; border-radius: 6px; margin-bottom: 16px; }
        .alerta-error { padding: 10px 14px; background: #fee2e2; color: #991b1b; border-radius: 6px; margin-bottom: 16px; }
        @media (max-width: 720px) { .fila-medida { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="contenedor">
    <div class="barra-nav">
        <h1>Ficha de Cliente</h1>
        <div>
            <a href="index.php?modulo=clientes&accion=index">Volver a clientes</a>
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
                                <form method="POST" action="index.php?modulo=clientes&accion=eliminarMedida" style="display:inline;" onsubmit="return confirm('¿Eliminar esta medida?');">
                                    <input type="hidden" name="cliente_id" value="<?= (int) $cliente['id'] ?>">
                                    <input type="hidden" name="medida_id" value="<?= (int) $m['id'] ?>">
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