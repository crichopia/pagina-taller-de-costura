<?php
$moduloActual = $_GET['modulo'] ?? 'finanzas';
?>
<style>
    .btn-menu-toggle {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 14px;
        background: #1f2937;
        color: #fff;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
        font-weight: bold;
    }
    .btn-menu-toggle:hover { background: #374151; }

    .sidebar-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.5);
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.25s ease, visibility 0.25s ease;
        z-index: 998;
    }
    .sidebar-backdrop.abierto {
        opacity: 1;
        visibility: visible;
    }

    .sidebar-drawer {
        position: fixed;
        top: 0;
        left: 0;
        width: 270px;
        max-width: 85vw;
        height: 100vh;
        background: #111827;
        color: #f9fafb;
        transform: translateX(-100%);
        transition: transform 0.25s ease;
        z-index: 999;
        display: flex;
        flex-direction: column;
        box-shadow: 4px 0 18px rgba(0, 0, 0, 0.25);
    }
    .sidebar-drawer.abierto {
        transform: translateX(0);
    }

    .sidebar-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 18px 16px;
        border-bottom: 1px solid #1f2937;
    }
    .sidebar-titulo {
        font-size: 16px;
        font-weight: bold;
        color: #fff;
    }
    .btn-cerrar-menu {
        background: transparent;
        border: none;
        color: #9ca3af;
        font-size: 22px;
        line-height: 1;
        cursor: pointer;
        padding: 4px 8px;
    }
    .btn-cerrar-menu:hover { color: #fff; }

    .sidebar-nav {
        padding: 12px;
        display: flex;
        flex-direction: column;
        gap: 6px;
        overflow-y: auto;
    }
    .sidebar-seccion {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #9ca3af;
        margin: 8px 8px 4px;
    }
    .sidebar-link {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        color: #e5e7eb;
        text-decoration: none;
        border-radius: 6px;
        font-size: 14px;
        transition: background 0.15s ease;
    }
    .sidebar-link:hover {
        background: #1f2937;
        color: #fff;
    }
    .sidebar-link.activo {
        background: #0f766e;
        color: #fff;
        font-weight: bold;
    }
    #texto-boton {
        display: inline-block;
        @media (max-width: 720px) {
            display: none;
        }
    }
</style>

<button type="button" class="btn-menu-toggle" id="btnAbrirMenu" aria-controls="sidebarDrawer" aria-expanded="false">
    <i class="fa-solid fa-bars"></i> <span id="texto-boton">Módulos</span>
</button>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<aside class="sidebar-drawer" id="sidebarDrawer" aria-label="Menú principal de módulos">
    <div class="sidebar-header">
        <span class="sidebar-titulo">Taller de Costura</span>
        <button type="button" class="btn-cerrar-menu" id="btnCerrarMenu" aria-label="Cerrar menú">&times;</button>
    </div>

    <nav class="sidebar-nav">
        <span class="sidebar-seccion">Módulos activos</span>

        <a href="index.php?modulo=finanzas&accion=index"
            class="sidebar-link <?= $moduloActual === 'finanzas' ? 'activo' : '' ?>">
            <span>Gastos e Ingresos</span>
        </a>

        <a href="index.php?modulo=clientes&accion=index"
            class="sidebar-link <?= $moduloActual === 'clientes' ? 'activo' : '' ?>">
            <span>Fichas de Clientes</span>
        </a>

        <a href="index.php?modulo=pedidos&accion=index"
            class="sidebar-link <?= $moduloActual === 'pedidos' ? 'activo' : '' ?>">
            <span>Pedidos y Arreglos</span>
        </a>

        <span class="sidebar-seccion">Próximos módulos</span>
        <span class="sidebar-link" style="opacity: 0.5; cursor: default;">Inventario de Telas</span>
    </nav>
</aside>

<script>
(function () {
    const btnAbrir = document.getElementById('btnAbrirMenu');
    const btnCerrar = document.getElementById('btnCerrarMenu');
    const drawer = document.getElementById('sidebarDrawer');
    const backdrop = document.getElementById('sidebarBackdrop');

    if (!btnAbrir || !drawer || !backdrop) return;

    function abrirMenu() {
        drawer.classList.add('abierto');
        backdrop.classList.add('abierto');
        btnAbrir.setAttribute('aria-expanded', 'true');
    }

    function cerrarMenu() {
        drawer.classList.remove('abierto');
        backdrop.classList.remove('abierto');
        btnAbrir.setAttribute('aria-expanded', 'false');
    }

    btnAbrir.addEventListener('click', abrirMenu);
    if (btnCerrar) btnCerrar.addEventListener('click', cerrarMenu);
    backdrop.addEventListener('click', cerrarMenu);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawer.classList.contains('abierto')) {
            cerrarMenu();
        }
    });
})();
</script>