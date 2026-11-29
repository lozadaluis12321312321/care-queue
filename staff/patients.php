<?php
require_once __DIR__ . '/../includes/config.php';
require_staff();
$pdo = db();
$search = trim($_GET['q'] ?? '');
$view = (int)($_GET['view'] ?? 0);

if ($view) {
    $p = $pdo->prepare('SELECT * FROM users WHERE id=? AND role="patient"'); $p->execute([$view]); $patient = $p->fetch();
    if (!$patient) redirect('staff/patients.php');
    $h = $pdo->prepare('SELECT a.*, s.name AS service_name, d.full_name AS doctor_name, qe.queue_number FROM appointments a JOIN services s ON s.id=a.service_id LEFT JOIN doctors d ON d.id=a.doctor_id LEFT JOIN queue_entries qe ON qe.appointment_id=a.id WHERE a.patient_id=? ORDER BY a.appointment_date DESC, a.appointment_time DESC');
    $h->execute([$view]); $history = $h->fetchAll();
    $v = $pdo->prepare('SELECT qe.*, s.name AS service_name FROM queue_entries qe JOIN services s ON s.id=qe.service_id WHERE qe.patient_id=? AND qe.appointment_id IS NULL ORDER BY qe.queue_date DESC'); $v->execute([$view]); $visits = $v->fetchAll();
} else {
    $sql = 'SELECT u.*, COUNT(a.id) AS appt_count, MAX(a.appointment_date) AS last_visit FROM users u LEFT JOIN appointments a ON a.patient_id=u.id WHERE u.role="patient"';
    $params = [];
    if ($search) { $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)'; $params = ["%$search%", "%$search%", "%$search%"]; }
    $sql .= ' GROUP BY u.id ORDER BY u.full_name';
    $q = $pdo->prepare($sql); $q->execute($params); $patients = $q->fetchAll();
}
$pageTitle = 'Patient Records';
include __DIR__ . '/../includes/header.php';
?>
<?php if ($view): ?>
  <div class="card-header"><h1><?= e($patient['full_name']) ?></h1><a class="btn btn-outline" href="<?= root_url('staff/patients.php') ?>">← Back to patients</a></div>
  <div class="grid grid-4">
    <div class="stat"><div class="label">Email</div><div style="font-weight:600"><?= e($patient['email']) ?></div></div>
    <div class="stat"><div class="label">Phone</div><div style="font-weight:600"><?= e($patient['phone'] ?: '—') ?></div></div>
    <div class="stat"><div class="label">Birthdate</div><div style="font-weight:600"><?= fmt_date($patient['birthdate']) ?><?= $patient['birthdate'] ? ' (' . (new DateTime($patient['birthdate']))->diff(new DateTime())->y . ' y/o)' : '' ?></div></div>
    <div class="stat"><div class="label">Address</div><div style="font-weight:600"><?= e($patient['address'] ?: '—') ?></div></div>
  </div>
  <div class="card mt-2">
    <h2>Appointment History (<?= count($history) ?>)</h2>
    <?php if (!$history): ?><p class="muted">No appointments on record.</p><?php else: ?>
    <div class="table-wrap"><table>
      <tr><th>Date / Time</th><th>Service</th><th>Doctor</th><th>Queue</th><th>Status</th><th>Notes</th></tr>
      <?php foreach ($history as $a): ?>
      <tr><td><?= fmt_date($a['appointment_date']) ?> <span class="small muted"><?= fmt_time($a['appointment_time']) ?></span></td><td><?= e($a['service_name']) ?></td><td><?= e($a['doctor_name'] ?? '—') ?></td><td><?= e($a['queue_number'] ?? '—') ?></td><td><?= status_badge($a['status']) ?></td><td class="small muted"><?= e($a['notes'] ?? '') ?></td></tr>
      <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
  </div>
  <?php if ($visits): ?>
  <div class="card mt-2">
    <h2>Queue-only Visits (<?= count($visits) ?>)</h2>
    <div class="table-wrap"><table>
      <tr><th>Date</th><th>Queue</th><th>Service</th><th>Source</th><th>Status</th></tr>
      <?php foreach ($visits as $v): ?><tr><td><?= fmt_date($v['queue_date']) ?></td><td><?= e($v['queue_number']) ?></td><td><?= e($v['service_name']) ?></td><td><?= e($v['source']) ?></td><td><?= status_badge($v['status']) ?></td></tr><?php endforeach; ?>
    </table></div>
  </div>
  <?php endif; ?>
<?php else: ?>
  <div class="card-header">
    <h1>Patient Records</h1>
    <form method="get" class="actions"><input name="q" value="<?= e($search) ?>" placeholder="Search name, email, or phone" style="width:280px"><button class="btn btn-primary">Search</button></form>
  </div>
  <div class="card">
    <div class="table-wrap"><table>
      <tr><th>Name</th><th>Contact</th><th>Birthdate</th><th>Appointments</th><th>Last Visit</th><th>Registered</th><th></th></tr>
      <?php foreach ($patients as $p): ?>
      <tr><td><strong><?= e($p['full_name']) ?></strong></td><td><?= e($p['email']) ?><br><span class="small muted"><?= e($p['phone']) ?></span></td><td><?= fmt_date($p['birthdate']) ?></td><td><?= $p['appt_count'] ?></td><td><?= fmt_date($p['last_visit']) ?></td><td><?= fmt_date($p['created_at']) ?></td>
        <td><a class="btn btn-sm btn-outline" href="?view=<?= $p['id'] ?>">View History</a></td></tr>
      <?php endforeach; ?>
      <?php if (!$patients): ?><tr><td colspan="7" class="muted">No patients found.</td></tr><?php endif; ?>
    </table></div>
  </div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
