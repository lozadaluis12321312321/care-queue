<?php
require_once __DIR__ . '/../includes/config.php';
require_patient();
$u = current_user();

// Auto-generate reminders for appointments within the next 24 hours (if not already sent)
$up = db()->prepare('SELECT a.*, s.name AS service_name FROM appointments a JOIN services s ON s.id=a.service_id WHERE a.patient_id=? AND a.status IN ("pending","confirmed")
                     AND a.appointment_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 1 DAY)');
$up->execute([$u['id']]);
foreach ($up->fetchAll() as $a) {
    $msg = "You have a {$a['service_name']} appointment on " . fmt_date($a['appointment_date']) . ' at ' . fmt_time($a['appointment_time']) . '.';
    $chk = db()->prepare('SELECT id FROM notifications WHERE user_id=? AND type="reminder" AND message=?'); $chk->execute([$u['id'], $msg]);
    if (!$chk->fetch()) notify($u['id'], 'reminder', 'Appointment Reminder', $msg);
}

$rows = db()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC'); $rows->execute([$u['id']]); $rows = $rows->fetchAll();
db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$u['id']]);
$pageTitle = 'Reminders & Notifications';
include __DIR__ . '/../includes/header.php';
?>
<h1>Reminders &amp; Notifications</h1>
<p class="muted">Appointment reminders, queue updates, and status changes.</p>
<?php if (!$rows): ?><div class="card"><p class="muted">No notifications yet.</p></div><?php endif; ?>
<?php foreach ($rows as $n): ?>
  <div class="notif <?= e($n['type']) ?> <?= $n['is_read'] ? '' : 'unread' ?>">
    <div style="display:flex;justify-content:space-between;gap:1rem"><strong><?= e($n['title']) ?></strong><span class="small muted"><?= fmt_datetime($n['created_at']) ?></span></div>
    <div><?= e($n['message']) ?></div>
  </div>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
