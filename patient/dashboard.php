<?php
require_once __DIR__ . '/../includes/config.php';
require_patient();
$u = current_user(); $today = date('Y-m-d');

$up = db()->prepare('SELECT a.*, s.name AS service_name, d.full_name AS doctor_name FROM appointments a JOIN services s ON s.id=a.service_id LEFT JOIN doctors d ON d.id=a.doctor_id
                     WHERE a.patient_id=? AND a.appointment_date>=? AND a.status IN ("pending","confirmed","in_progress") ORDER BY a.appointment_date, a.appointment_time LIMIT 5');
$up->execute([$u['id'], $today]); $upcoming = $up->fetchAll();

$q = db()->prepare('SELECT qe.*, s.name AS service_name FROM queue_entries qe JOIN services s ON s.id=qe.service_id WHERE qe.patient_id=? AND qe.queue_date=? AND qe.status IN ("waiting","called","serving") ORDER BY qe.sequence_no LIMIT 1');
$q->execute([$u['id'], $today]); $myQueue = $q->fetch();

$n = db()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 4'); $n->execute([$u['id']]); $notifs = $n->fetchAll();
$total = db()->prepare('SELECT COUNT(*) FROM appointments WHERE patient_id=?'); $total->execute([$u['id']]);
$serving = now_serving($today);
$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="card-header">
  <div><h1>Hello, <?= e(explode(' ', $u['full_name'])[0]) ?>!</h1><p class="muted"><?= date('l, F d, Y') ?></p></div>
  <div class="actions">
    <a class="btn btn-primary" href="<?= root_url('patient/book.php') ?>">+ Book Appointment</a>
    <a class="btn btn-accent" href="<?= root_url('patient/join_queue.php') ?>">Join Today's Queue</a>
  </div>
</div>

<div class="grid grid-4">
  <div class="stat accent"><div class="label">Now Serving</div><div class="value"><?= $serving ? e($serving[0]['queue_number']) : '—' ?></div></div>
  <div class="stat"><div class="label">My Queue Number</div><div class="value"><?= $myQueue ? e($myQueue['queue_number']) : '—' ?></div></div>
  <div class="stat warn"><div class="label">People Ahead of Me</div><div class="value"><?= $myQueue && $myQueue['status'] === 'waiting' ? queue_position($myQueue) : ($myQueue ? '0' : '—') ?></div></div>
  <div class="stat ok"><div class="label">Total Appointments</div><div class="value"><?= (int)$total->fetchColumn() ?></div></div>
</div>

<?php if ($myQueue): ?>
<div class="card mt-2">
  <div class="card-header"><h2>Your Queue Today</h2><a class="btn btn-sm btn-outline" href="<?= root_url('patient/queue_status.php') ?>">View live status →</a></div>
  <p>Queue <strong><?= e($myQueue['queue_number']) ?></strong> for <?= e($myQueue['service_name']) ?> · <?= status_badge($myQueue['status']) ?>
  <?php if ($myQueue['status'] !== 'waiting'): ?><strong class="mt-1" style="display:block;color:var(--primary-dark)">It's your turn! Please proceed to the consultation room.</strong><?php endif; ?></p>
</div>
<?php endif; ?>

<div class="grid grid-2 mt-2">
  <div class="card">
    <div class="card-header"><h2>Upcoming Appointments</h2><a class="small" href="<?= root_url('patient/history.php') ?>">View all</a></div>
    <?php if (!$upcoming): ?><p class="muted">No upcoming appointments. <a href="<?= root_url('patient/book.php') ?>">Book one now</a>.</p><?php endif; ?>
    <div class="table-wrap"><table>
      <?php foreach ($upcoming as $a): ?>
      <tr>
        <td><strong><?= fmt_date($a['appointment_date']) ?></strong><br><span class="small muted"><?= fmt_time($a['appointment_time']) ?></span></td>
        <td><?= e($a['service_name']) ?><br><span class="small muted"><?= e($a['doctor_name'] ?? 'Any available doctor') ?></span></td>
        <td><?= status_badge($a['status']) ?></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
  </div>
  <div class="card">
    <div class="card-header"><h2>Recent Reminders</h2><a class="small" href="<?= root_url('patient/notifications.php') ?>">View all</a></div>
    <?php if (!$notifs): ?><p class="muted">No notifications yet.</p><?php endif; ?>
    <?php foreach ($notifs as $nt): ?>
      <div class="notif <?= e($nt['type']) ?> <?= $nt['is_read'] ? '' : 'unread' ?>"><strong><?= e($nt['title']) ?></strong><br><span class="small"><?= e($nt['message']) ?></span><br><span class="small muted"><?= fmt_datetime($nt['created_at']) ?></span></div>
    <?php endforeach; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
