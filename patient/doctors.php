<?php
/**
 * patient/doctors.php
 * ------------------
 * Patient: browse available doctors and click "Book Appointment".
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('patient');
require_once __DIR__ . '/../includes/functions.php';

$specializationFilter = clean($_GET['specialization'] ?? '');
$search = clean($_GET['q'] ?? '');

$doctors = get_all_doctors();

// Filter
if ($specializationFilter !== '') {
    $doctors = array_filter($doctors, fn($d) => $d['specialization'] === $specializationFilter);
}
if ($search !== '') {
    $doctors = array_filter($doctors, function ($d) use ($search) {
        return stripos($d['name'], $search) !== false
            || stripos($d['specialization'], $search) !== false;
    });
}

// Build list of distinct specializations for the filter dropdown
$specializations = array_unique(array_column(get_all_doctors(), 'specialization'));
sort($specializations);

$page_title = 'Available Doctors';
$active = 'doctors';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <form method="GET" class="filters">
        <select name="specialization">
            <option value="">All specializations</option>
            <?php foreach ($specializations as $s): ?>
                <option value="<?= htmlspecialchars($s) ?>" <?= $specializationFilter === $s ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search name or specialization">
        <button class="btn btn-sm">Filter</button>
        <?php if ($specializationFilter || $search): ?>
            <a href="<?= htmlspecialchars(base_url() . 'patient/doctors.php') ?>" class="btn btn-sm btn-secondary">Clear</a>
        <?php endif; ?>
    </form>
</div>

<?php if (empty($doctors)): ?>
    <div class="card"><p class="text-muted">No doctors match your filter.</p></div>
<?php else: ?>
    <div class="doctor-grid">
        <?php foreach ($doctors as $d): ?>
            <div class="doctor-card">
                <h3><?= htmlspecialchars($d['name']) ?></h3>
                <div class="specialization"><?= htmlspecialchars($d['specialization']) ?></div>
                <dl>
                    <dt>Qualification:</dt><dd><?= htmlspecialchars($d['qualification'] ?? '-') ?></dd>
                    <dt>Experience:</dt><dd><?= (int)$d['experience'] ?> years</dd>
                    <dt>Fee:</dt><dd><?= htmlspecialchars(number_format((float)$d['consultation_fee'], 2)) ?></dd>
                    <dt>Availability:</dt><dd><?= htmlspecialchars($d['availability'] ?? '-') ?></dd>
                </dl>
                <a href="<?= htmlspecialchars(base_url() . 'patient/book.php?doctor_id=' . (int)$d['id']) ?>"
                   class="btn btn-sm">Book Appointment</a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
