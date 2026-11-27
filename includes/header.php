<?php
require_once __DIR__ . '/../config.php';

$flash = getFlash();
$selfBase = basename($_SERVER['PHP_SELF'] ?? '');
$isHistorialPage = $selfBase === 'historial.php';
$isPublicLanding = in_array($selfBase, ['index.php', 'historial.php'], true);
$isLoginPage = $selfBase === 'login.php';
$isBoletaStandalone = !empty($boletaStandaloneView);
$isAuthArea = !$isPublicLanding && !$isLoginPage && !$isBoletaStandalone && isLoggedIn();
if (!isset($pageTitle)) {
    $pageTitle = 'Beauty Secrets — Reservas';
}
$navFile = $selfBase;
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Great+Vibes&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(assetUrl('assets/css/styles.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('assets/css/beauty.css')) ?>">
</head>
<body class="theme-beauty<?= $isBoletaStandalone ? ' boleta-standalone' : '' ?><?= $selfBase === 'staff_attendance.php' ? ' staff-attendance-page' : '' ?>">
<?php if ($isBoletaStandalone): ?>
    <main class="container boleta-standalone-main">
        <?php if ($flash): ?>
            <div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>
<?php elseif ($isAuthArea): ?>
    <div class="app-layout">
        <aside class="sidebar" id="appSidebar">
            <div class="brand sidebar-brand">
                <div>
                    <h1 class="brand-script">Beauty Secrets</h1>
                    <p>Panel</p>
                </div>
            </div>
            <nav class="sidebar-nav">
                <?php if (canAccessModule('dashboard')): ?><a class="<?= $navFile === 'dashboard.php' ? 'is-active' : '' ?>" href="dashboard.php">Inicio</a><?php endif; ?>
                <?php if (canAccessModule('appointments')): ?><a class="<?= $navFile === 'appointments.php' ? 'is-active' : '' ?>" href="appointments.php">Reservas</a><?php endif; ?>
                <?php if (canAccessModule('calendar')): ?><a class="<?= $navFile === 'calendar.php' ? 'is-active' : '' ?>" href="calendar.php">Calendario</a><?php endif; ?>
                <?php if (canAccessModule('services')): ?><a class="<?= $navFile === 'services.php' ? 'is-active' : '' ?>" href="services.php">Servicios</a><?php endif; ?>
                <?php if (canAccessModule('money')): ?><a class="<?= $navFile === 'money.php' ? 'is-active' : '' ?>" href="money.php">Caja</a><?php endif; ?>
                <?php if (canAccessModule('products')): ?><a class="<?= $navFile === 'products.php' ? 'is-active' : '' ?>" href="products.php">Productos</a><?php endif; ?>
                <?php if (canAccessModule('expenses')): ?><a class="<?= $navFile === 'expenses.php' ? 'is-active' : '' ?>" href="expenses.php">Costos</a><?php endif; ?>
                <?php if (canAccessModule('reports')): ?><a class="<?= $navFile === 'reports.php' ? 'is-active' : '' ?>" href="reports.php">Reportes</a><?php endif; ?>
                <?php if (canAccessModule('whatsapp')): ?><a class="<?= $navFile === 'whatsapp.php' ? 'is-active' : '' ?>" href="whatsapp.php">WhatsApp</a><?php endif; ?>
                <?php if (canAccessModule('staff_blocks')): ?><a class="<?= $navFile === 'staff_blocks.php' ? 'is-active' : '' ?>" href="staff_blocks.php">Bloqueos</a><?php endif; ?>
                <?php if (canAccessModule('clients')): ?><a class="<?= $navFile === 'clients.php' ? 'is-active' : '' ?>" href="clients.php">Clientas</a><?php endif; ?>
                <?php if (canAccessModule('staff_attendance')): ?><a class="<?= $navFile === 'staff_attendance.php' ? 'is-active' : '' ?>" href="staff_attendance.php">Personal</a><?php endif; ?>
                <?php if (isAdmin() && canAccessModule('users')): ?><a class="<?= $navFile === 'users.php' ? 'is-active' : '' ?>" href="users.php">Usuarios</a><?php endif; ?>
                <a href="logout.php">Salir</a>
            </nav>
        </aside>
        <div class="app-main">
            <header class="topbar app-topbar">
                <button type="button" class="menu-toggle" id="menuToggle" aria-label="Abrir menu">Menú</button>
                <div class="brand">
                    <div>
                        <h1 class="brand-script">Beauty Secrets</h1>
                        <p><?= e($_SESSION['user']['full_name'] ?? '') ?></p>
                    </div>
                </div>
            </header>
            <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
            <main class="container">
                <?php if ($flash): ?>
                    <div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
                <?php endif; ?>
<?php else: ?>
    <header class="topbar topbar-public">
        <div class="brand brand-public">
            <div>
                <h1 class="brand-script">Beauty Secrets</h1>
                <p>Salón de belleza · Reservas</p>
            </div>
        </div>
        <?php if ($isHistorialPage || $isLoginPage): ?>
        <nav class="public-nav">
            <?php if ($isHistorialPage): ?>
                <a href="index.php" class="public-nav-login">Reservar</a>
                <a href="login.php" class="public-nav-login">Ingresar</a>
            <?php else: ?>
                <a href="index.php" class="public-nav-login">Sitio público</a>
            <?php endif; ?>
        </nav>
        <?php endif; ?>
    </header>
    <main class="container container-public">
        <?php if ($flash): ?>
            <div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>
<?php endif; ?>
