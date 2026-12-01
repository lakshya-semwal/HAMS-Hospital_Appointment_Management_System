<?php
/**
 * includes/header.php
 * -------------------
 * Shared HTML header, navigation sidebar, and flash message rendering.
 *
 * Expected variables BEFORE including:
 *   $page_title   (string)  Title shown in the browser tab
 *   $active       (string)  Nav item key for highlighting (e.g. 'dashboard')
 *
 * The current_user() array is fetched automatically.
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$user       = current_user();
$page_title = isset($page_title) ? $page_title : 'Hospital Appointment System';
$active     = isset($active) ? $active : '';
$flash      = get_flash();

$role = $user['role'] ?? 'guest';

/**
 * Inline SVG icon helper (Feather-style, stroke = currentColor).
 * Keeps the sidebar crisp on every screen without any icon font.
 */
function nav_icon(string $name): string
{
    $paths = [
        'dashboard'    => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
        'patients'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'doctors'      => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'appointments' => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'logs'         => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><line x1="8" y1="12" x2="16" y2="12"/><line x1="8" y1="16" x2="13" y2="16"/>',
        'backup'       => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>',
        'restore'      => '<polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10"/><path d="M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/>',
        'profile'      => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'logout'       => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
    ];

    $d = $paths[$name] ?? $paths['dashboard'];

    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" '
         . 'stroke="currentColor" stroke-width="2" stroke-linecap="round" '
         . 'stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

// Build navigation per role
if ($role === 'admin') {
    $nav_items = [
        ['key' => 'dashboard',   'label' => 'Dashboard',  'url' => base_url() . 'admin/dashboard.php',  'icon' => 'dashboard'],
        ['key' => 'patients',    'label' => 'Patients',    'url' => base_url() . 'admin/patients.php',   'icon' => 'patients'],
        ['key' => 'doctors',     'label' => 'Doctors',     'url' => base_url() . 'admin/doctors.php',    'icon' => 'doctors'],
        ['key' => 'appointments','label' => 'Appointments','url' => base_url() . 'admin/appointments.php','icon' => 'appointments'],
        ['key' => 'logs',        'label' => 'Activity Logs','url' => base_url() . 'admin/logs.php',      'icon' => 'logs'],
        ['key' => 'backup',      'label' => 'Backup',      'url' => base_url() . 'admin/backup.php',     'icon' => 'backup'],
        ['key' => 'restore',     'label' => 'Restore',     'url' => base_url() . 'admin/restore.php',    'icon' => 'restore'],
    ];
} elseif ($role === 'doctor') {
    $nav_items = [
        ['key' => 'dashboard',   'label' => 'Dashboard',   'url' => base_url() . 'doctor/dashboard.php',    'icon' => 'dashboard'],
        ['key' => 'appointments','label' => 'Appointments','url' => base_url() . 'doctor/appointments.php','icon' => 'appointments'],
    ];
} elseif ($role === 'patient') {
    $nav_items = [
        ['key' => 'dashboard',   'label' => 'Dashboard',   'url' => base_url() . 'patient/dashboard.php',   'icon' => 'dashboard'],
        ['key' => 'doctors',     'label' => 'View Doctors','url' => base_url() . 'patient/doctors.php',    'icon' => 'doctors'],
        ['key' => 'appointments','label' => 'My Appointments','url' => base_url() . 'patient/appointments.php','icon' => 'appointments'],
        ['key' => 'profile',     'label' => 'Profile',     'url' => base_url() . 'patient/profile.php',     'icon' => 'profile'],
    ];
} else {
    $nav_items = [];
}

// Initials for the avatar
$initials = 'U';
if (!empty($user['name'])) {
    $parts    = preg_split('/\s+/', trim($user['name']));
    $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
}

$todayLabel = date('D, d M Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Hospital Appointment System</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(base_url() . 'assets/css/style.css') ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='%230d9488'/><text x='50' y='72' font-size='62' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'>+</text></svg>">
</head>
<body>
<div class="app-shell">

    <!-- ===== Sidebar ===== -->
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <span class="brand-mark">+</span>
            <div class="brand-text">
                <strong>HAMS</strong>
                <small>Hospital Appointment System</small>
            </div>
        </div>

        <nav class="nav">
            <?php foreach ($nav_items as $item): ?>
                <a href="<?= htmlspecialchars($item['url']) ?>"
                   class="nav-item <?= $active === $item['key'] ? 'is-active' : '' ?>">
                    <span class="nav-icon"><?= nav_icon($item['icon']) ?></span>
                    <span><?= htmlspecialchars($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="user-chip">
                <span class="user-avatar"><?= htmlspecialchars($initials) ?></span>
                <div>
                    <div class="uc-name"><?= htmlspecialchars($user['name'] ?? 'Guest') ?></div>
                    <div class="uc-role"><?= htmlspecialchars(ucfirst($role)) ?> account</div>
                </div>
            </div>
            <a href="<?= htmlspecialchars(base_url() . 'logout.php') ?>" class="nav-item nav-logout">
                <span class="nav-icon"><?= nav_icon('logout') ?></span>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- ===== Main ===== -->
    <main class="main">
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" aria-label="Toggle menu">&#9776;</button>
            <h1 class="page-heading"><?= htmlspecialchars($page_title) ?></h1>
            <div class="topbar-user">
                <span class="topbar-date"><?= htmlspecialchars($todayLabel) ?></span>
                <span class="role-pill role-<?= htmlspecialchars($role) ?>"><?= htmlspecialchars(ucfirst($role)) ?></span>
                <span class="user-avatar" title="<?= htmlspecialchars($user['name'] ?? 'Guest') ?>"><?= htmlspecialchars($initials) ?></span>
                <span class="user-name"><?= htmlspecialchars($user['name'] ?? 'Guest') ?></span>
            </div>
        </header>

        <div class="content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>">
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
            <?php endif; ?>
