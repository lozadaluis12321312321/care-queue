<?php
require_once __DIR__ . '/../includes/config.php';
require_staff();
$pdo = db();
$mode = $_GET['mode'] ?? 'daily';
$date = $_GET['date'] ?? date('Y-m-d');
$month = $_GET['month'] ?? date('Y-m');

if ($mode === 'daily') { $from = $to = $date; $label = fmt_date($date); }
else { $from = "$month-01"; $to = date('Y-m-t', strtotime($from)); $label = date('F Y', strtotime($from)); }

$count = function (string $table, string $dateCol, string $extra = '') use ($pdo, $from, $to): int {
    $q = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE $dateCol BETWEEN ? AND ? $extra"); $q->execute([$from, $to]); return (int)$q->fetchColumn();
};
$appt = [
    'total' => $count('appointments', 'appointment_date'),
    'completed' => $count('appointments', 'appointment_date', 'AND status="completed"'),
    'cancelled' => $count('appointments', 'appointment_date', 'AND status="cancelled"'),
    'no_show' => $count('appointments', 'appointment_date', 'AND status="no_show"'),
    'pending' => $count('appointments', 'appointment_date', 'AND status IN ("pending","confirmed")'),
];
$queue = [
    'total' => $count('queue_entries', 'queue_date'),
    'served' => $count('queue_entries', 'queue_date', 'AND status="done"'),
    'skipped' => $count('queue_entries', 'queue_date', 'AND status="skipped"'),
    'walkin' => $count('queue_entries', 'queue_date', 'AND source="walkin"'),
    'online' => $count('queue_entries', 'queue_date', 'AND source="online"'),
    'appointment' => $count('queue_entries', 'queue_date', 'AND source="appointment"'),
];
$w = $pdo->prepare('SELECT AVG(TIMESTAMPDIFF(MINUTE, joined_at, called_at)) FROM queue_entries WHERE queue_date BETWEEN ? AND ? AND called_at IS NOT NULL'); $w->execute([$from, $to]);
$avgWait = round((float)$w->fetchColumn());
$sv = $pdo->prepare('SELECT AVG(TIMESTAMPDIFF(MINUTE, called_at, completed_at)) FROM queue_entries WHERE queue_date BETWEEN ? AND ? AND status="done" AND called_at IS NOT NULL'); $sv->execute([$from, $to]);
$avgService = round((float)$sv->fetchColumn());

$bs = $pdo->prepare('SELECT s.name, COUNT(a.id) AS appts, SUM(a.status="completed") AS done FROM services s LEFT JOIN appointments a ON a.service_id=s.id AND a.appointment_date BETWEEN ? AND ? GROUP BY s.id ORDER BY appts DESC'); $bs->execute([$from, $to]); $byService = $bs->fetchAll();
$bd = $pdo->prepare('SELECT d.full_name, COUNT(a.id) AS appts, SUM(a.status="completed") AS done FROM doctors d LEFT JOIN appointments a ON a.doctor_id=d.id AND a.appointment_date BETWEEN ? AND ? GROUP BY d.id ORDER BY appts DESC'); $bd->execute([$from, $to]); $byDoctor = $bd->fetchAll();
$trend = [];
if ($mode === 'monthly') {
    $t = $pdo->prepare('SELECT appointment_date AS d, COUNT(*) AS c FROM appointments WHERE appointment_date BETWEEN ? AND ? GROUP BY appointment_date ORDER BY d'); $t->execute([$from, $to]); $trend = $t->fetchAll();
}
$maxTrend = max(array_column($trend, 'c') ?: [1]);
$pageTitle = 'Reports';
include __DIR__ . '/../includes/header.php';
?>
<div class="card-header no-print">
  <h1>Reports</h1>
  <form method="get" class="actions" style="align-items:center">
    <select name="mode" style="width:auto" onchange="this.form.submit()"><option value="daily" <?= $mode === 'daily' ? 'selected' : '' ?>>Daily</option><option value="monthly" <?= $mode === 'monthly' ? 'selected' : '' ?>>Monthly</option></select>
    <?php if ($mode === 'daily'): ?><input type="date" name="date" value="<?= e($date) ?>" style="width:auto"><?php else: ?><input type="month" name="month" value="<?= e($month) ?>" style="width:auto"><?php endif; ?>
    <button class="btn btn-primary">Generate</button>
    <button type="button" class="btn btn-outline" onclick="window.print()">Print / PDF</button>
  </form>
</div>

<div class="card">
  <h2><?= $mode === 'daily' ? 'Daily' : 'Monthly' ?> Report — <?= $label ?></h2>
  <p class="small muted">Generated <?= date('M d, Y h:i A') ?> by <?= e(current_user()['full_name']) ?></p>

  <h3 class="mt-2">Appointments</h3>
  <div class="grid grid-4">
    <div class="stat"><div class="label">Total</div><div class="value"><?= $appt['total'] ?></div></div>
    <div class="stat ok"><div class="label">Completed</div><div class="value"><?= $appt['completed'] ?></div></div>
    <div class="stat warn"><div class="label">Pending / Confirmed</div><div class="value"><?= $appt['pending'] ?></div></div>
    <div class="stat" style="--primary-dark:var(--danger)"><div class="label">Cancelled / No-show</div><div class="value"><?= $appt['cancelled'] + $appt['no_show'] ?></div></div>
  </div>

  <h3 class="mt-3">Queue</h3>
  <div class="grid grid-4">
    <div class="stat"><div class="label">Total Queue Entries</div><div class="value"><?= $queue['total'] ?></div></div>
    <div class="stat ok"><div class="label">Patients Served</div><div class="value"><?= $queue['served'] ?></div></div>
    <div class="stat accent"><div class="label">Avg. Waiting Time</div><div class="value"><?= $avgWait ?><small style="font-size:1rem"> min</small></div></div>
    <div class="stat accent"><div class="label">Avg. Service Time</div><div class="value"><?= $avgService ?><small style="font-size:1rem"> min</small></div></div>
    <div class="stat"><div class="label">From Appointments</div><div class="value"><?= $queue['appointment'] ?></div></div>
    <div class="stat"><div class="label">Joined Online</div><div class="value"><?= $queue['online'] ?></div></div>
    <div class="stat"><div class="label">Walk-ins</div><div class="value"><?= $queue['walkin'] ?></div></div>
    <div class="stat warn"><div class="label">Skipped / No-show</div><div class="value"><?= $queue['skipped'] ?></div></div>
  </div>

  <div class="grid grid-2 mt-3">
    <div>
      <h3>By Service</h3>
      <div class="table-wrap"><table><tr><th>Service</th><th>Appointments</th><th>Completed</th></tr>
        <?php foreach ($byService as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= $r['appts'] ?></td><td><?= (int)$r['done'] ?></td></tr><?php endforeach; ?>
      </table></div>
    </div>
    <div>
      <h3>By Doctor</h3>
      <div class="table-wrap"><table><tr><th>Doctor</th><th>Appointments</th><th>Completed</th></tr>
        <?php foreach ($byDoctor as $r): ?><tr><td><?= e($r['full_name']) ?></td><td><?= $r['appts'] ?></td><td><?= (int)$r['done'] ?></td></tr><?php endforeach; ?>
      </table></div>
    </div>
  </div>

  <?php if ($mode === 'monthly' && $trend): ?>
  <h3 class="mt-3">Appointments per Day</h3>
  <div style="display:flex;align-items:flex-end;gap:4px;height:140px;border-bottom:1px solid var(--border);padding-bottom:4px">
    <?php foreach ($trend as $t): ?>
      <div title="<?= fmt_date($t['d']) ?>: <?= $t['c'] ?>" style="flex:1;background:var(--primary);height:<?= round($t['c'] / $maxTrend * 100) ?>%;border-radius:4px 4px 0 0;position:relative;min-width:12px">
        <span class="small" style="position:absolute;top:-1.2rem;left:0;right:0;text-align:center"><?= $t['c'] ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <div style="display:flex;gap:4px" class="small muted"><?php foreach ($trend as $t): ?><div style="flex:1;text-align:center;min-width:12px"><?= date('j', strtotime($t['d'])) ?></div><?php endforeach; ?></div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
