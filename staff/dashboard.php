<?php
require_once __DIR__ . '/../includes/config.php';
require_staff();
$today = date('Y-m-d'); $pdo = db();
$stat = fn(string $sql, array $p = []) => (int)(($s = $pdo->prepare($sql)) && $s->execute($p) ? $s->fetchColumn() : 0);

$apptToday = $stat('SELECT COUNT(*) FROM appointments WHERE appointment_date=? AND status NOT IN ("cancelled","rescheduled")', [$today]);
$pendingToday = $stat('SELECT COUNT(*) FROM appointments WHERE appointment_date=? AND status="pending"', [$today]);
$waiting = $stat('SELECT COUNT(*) FROM queue_entries WHERE queue_date=? AND status="waiting"', [$today]);
$served = $stat('SELECT COUNT(*) FROM queue_entries WHERE queue_date=? AND status="done"', [$today]);
$walkins = $stat('SELECT COUNT(*) FROM queue_entries WHERE queue_date=? AND source="walkin"', [$today]);
$patients = $stat('SELECT COUNT(*) FROM users WHERE role="patient"');
$serving = now_serving($today);
$nextUp = queue_list($today, 'waiting');

$ap = $pdo->prepare('SELECT a.*, s.name AS service_name, u.full_name AS patient_name, d.full_name AS doctor_name FROM appointments a JOIN services s ON s.id=a.service_id JOIN users u ON u.id=a.patient_id LEFT JOIN doctors d ON d.id=a.doctor_id
                     WHERE a.appointment_date=? AND a.status NOT IN ("cancelled","rescheduled") ORDER BY a.appointment_time LIMIT 8');
$ap->execute([$today]); $appts = $ap->fetchAll();
$pageTitle = 'Staff Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="card-header">
  <div><h1>Clinic Dashboard</h1><p class="muted"><?= date('l, F d, Y') ?></p></div>
  <div class="actions">
    <form method="post" action="<?= root_url('staff/queue.php') ?>"><?= csrf_field() ?><button name="next" value="1" class="btn btn-success btn-lg">Call Next Patient</button></form>
    <a class="btn btn-primary" href="<?= root_url('staff/walkin.php') ?>">+ Walk-in</a>
  </div>
</div>

<div class="grid grid-4">
  <div class="stat accent"><div class="label">Now Serving</div><div class="value"><?= $serving ? e($serving[0]['queue_number']) : '—' ?></div><?php if ($serving): ?><div class="small muted"><?= e($serving[0]['patient_name']) ?></div><?php endif; ?></div>
  <div class="stat warn"><div class="label">Waiting in Queue</div><div class="value"><?= $waiting ?></div></div>
  <div class="stat ok"><div class="label">Served Today</div><div class="value"><?= $served ?></div></div>
  <div class="stat"><div class="label">Appointments Today</div><div class="value"><?= $apptToday ?></div><div class="small muted"><?= $pendingToday ?> pending confirmation</div></div>
  <div class="stat"><div class="label">Walk-ins Today</div><div class="value"><?= $walkins ?></div></div>
  <div class="stat"><div class="label">Registered Patients</div><div class="value"><?= $patients ?></div></div>
  <div class="stat"><div class="label">Up Next</div><div class="value"><?= $nextUp ? e($nextUp[0]['queue_number']) : '—' ?></div><?php if ($nextUp): ?><div class="small muted"><?= e($nextUp[0]['patient_name']) ?></div><?php endif; ?></div>
  <div class="stat"><div class="label">Est. Queue Clear Time</div><div class="value" style="font-size:1.5rem;padding-top:.3rem">~<?= $waiting * 15 ?> min</div></div>
</div>

<div class="grid grid-2 mt-2">
  <div class="card">
    <div class="card-header"><h2>Today's Queue</h2><a class="small" href="<?= root_url('staff/queue.php') ?>">Manage queue →</a></div>
    <?php if (!$nextUp): ?><p class="muted">Nobody is waiting.</p><?php else: ?>
    <div class="table-wrap"><table>
      <tr><th>#</th><th>Queue</th><th>Patient</th><th>Service</th><th>Source</th></tr>
      <?php foreach (array_slice($nextUp, 0, 8) as $i => $w): ?>
      <tr><td><?= $i + 1 ?></td><td><strong><?= e($w['queue_number']) ?></strong></td><td><?= e($w['patient_name']) ?></td><td><?= e($w['service_name']) ?></td><td><span class="badge badge-muted"><?= e($w['source']) ?></span></td></tr>
      <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
  </div>
  <div class="card">
    <div class="card-header"><h2>Today's Appointments</h2><a class="small" href="<?= root_url('staff/appointments.php') ?>">Manage all →</a></div>
    <?php if (!$appts): ?><p class="muted">No appointments scheduled today.</p><?php else: ?>
    <div class="table-wrap"><table>
      <tr><th>Time</th><th>Patient</th><th>Service</th><th>Status</th></tr>
      <?php foreach ($appts as $a): ?>
      <tr><td><?= fmt_time($a['appointment_time']) ?></td><td><?= e($a['patient_name']) ?></td><td><?= e($a['service_name']) ?></td><td><?= status_badge($a['status']) ?></td></tr>
      <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
