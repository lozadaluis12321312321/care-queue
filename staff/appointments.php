<?php
require_once __DIR__ . '/../includes/config.php';
require_staff();
$pdo = db();
$date = $_GET['date'] ?? date('Y-m-d');
$statusF = $_GET['status'] ?? '';
$doctors = $pdo->query('SELECT * FROM doctors WHERE is_active=1 ORDER BY full_name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)$_POST['id'];
    $a = $pdo->prepare('SELECT a.*, s.name AS service_name FROM appointments a JOIN services s ON s.id=a.service_id WHERE a.id=?'); $a->execute([$id]); $appt = $a->fetch();
    if ($appt && isset($_POST['status']) && in_array($_POST['status'], ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled', 'no_show'])) {
        $pdo->prepare('UPDATE appointments SET status=? WHERE id=?')->execute([$_POST['status'], $id]);
        if (in_array($_POST['status'], ['cancelled', 'completed', 'no_show'])) {
            $qs = $_POST['status'] === 'completed' ? 'done' : ($_POST['status'] === 'no_show' ? 'skipped' : 'cancelled');
            $pdo->prepare('UPDATE queue_entries SET status=?, completed_at=NOW() WHERE appointment_id=? AND status IN ("waiting","called","serving")')->execute([$qs, $id]);
        }
        notify((int)$appt['patient_id'], 'status', 'Appointment ' . ucwords(str_replace('_', ' ', $_POST['status'])),
               "Your {$appt['service_name']} appointment on " . fmt_date($appt['appointment_date']) . ' at ' . fmt_time($appt['appointment_time']) . ' is now ' . str_replace('_', ' ', $_POST['status']) . '.');
        flash('success', 'Appointment status updated.');
    }
    if ($appt && isset($_POST['doctor_id'])) {
        $pdo->prepare('UPDATE appointments SET doctor_id=? WHERE id=?')->execute([(int)$_POST['doctor_id'] ?: null, $id]);
        flash('success', 'Doctor assigned.');
    }
    redirect('staff/appointments.php?date=' . urlencode($date) . '&status=' . urlencode($statusF));
}

$sql = 'SELECT a.*, s.name AS service_name, u.full_name AS patient_name, u.phone, d.full_name AS doctor_name, qe.queue_number FROM appointments a JOIN services s ON s.id=a.service_id JOIN users u ON u.id=a.patient_id
        LEFT JOIN doctors d ON d.id=a.doctor_id LEFT JOIN queue_entries qe ON qe.appointment_id=a.id WHERE 1=1';
$params = [];
if ($date !== 'all') { $sql .= ' AND a.appointment_date=?'; $params[] = $date; }
if ($statusF) { $sql .= ' AND a.status=?'; $params[] = $statusF; }
$sql .= ' ORDER BY a.appointment_date, a.appointment_time';
$q = $pdo->prepare($sql); $q->execute($params); $rows = $q->fetchAll();
$pageTitle = 'Appointment Management';
include __DIR__ . '/../includes/header.php';
?>
<div class="card-header">
  <h1>Appointment Management</h1>
  <form method="get" class="actions" style="align-items:center">
    <input type="date" name="date" value="<?= $date === 'all' ? '' : e($date) ?>" style="width:auto">
    <select name="status" style="width:auto"><option value="">All statuses</option>
      <?php foreach (['pending', 'confirmed', 'in_progress', 'completed', 'cancelled', 'no_show', 'rescheduled'] as $s): ?><option value="<?= $s ?>" <?= $statusF === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-primary">Filter</button>
    <a class="btn btn-outline" href="?date=<?= date('Y-m-d') ?>">Today</a>
    <a class="btn btn-outline" href="?date=all">All dates</a>
  </form>
</div>
<div class="card">
  <p class="muted small"><?= count($rows) ?> appointment(s) <?= $date === 'all' ? 'in total' : 'on ' . fmt_date($date) ?></p>
  <?php if (!$rows): ?><p class="muted">No appointments found.</p><?php else: ?>
  <div class="table-wrap"><table>
    <tr><th>Date / Time</th><th>Patient</th><th>Service</th><th>Doctor</th><th>Queue</th><th>Status</th><th>Notes</th><th>Update Status</th></tr>
    <?php foreach ($rows as $a): ?>
    <tr>
      <td><strong><?= fmt_date($a['appointment_date']) ?></strong><br><span class="small muted"><?= fmt_time($a['appointment_time']) ?></span></td>
      <td><?= e($a['patient_name']) ?><br><span class="small muted"><?= e($a['phone']) ?></span></td>
      <td><?= e($a['service_name']) ?></td>
      <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>">
        <select name="doctor_id" onchange="this.form.submit()" style="width:auto;padding:.3rem"><option value="">Unassigned</option>
          <?php foreach ($doctors as $d): ?><option value="<?= $d['id'] ?>" <?= $d['id'] == $a['doctor_id'] ? 'selected' : '' ?>><?= e($d['full_name']) ?></option><?php endforeach; ?>
        </select></form></td>
      <td><?= e($a['queue_number'] ?? '—') ?></td>
      <td><?= status_badge($a['status']) ?></td>
      <td class="small muted"><?= e($a['notes'] ?? '') ?></td>
      <td class="actions">
        <?php if (in_array($a['status'], ['pending'])): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><button name="status" value="confirmed" class="btn btn-sm btn-primary">Confirm</button></form><?php endif; ?>
        <?php if (in_array($a['status'], ['pending', 'confirmed', 'in_progress'])): ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><button name="status" value="completed" class="btn btn-sm btn-success">Complete</button></form>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><button name="status" value="no_show" class="btn btn-sm btn-outline">No Show</button></form>
          <form method="post" onsubmit="return confirm('Cancel this appointment?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><button name="status" value="cancelled" class="btn btn-sm btn-danger">Cancel</button></form>
        <?php else: ?><span class="small muted">—</span><?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
