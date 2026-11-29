<?php
require_once __DIR__ . '/../includes/config.php';
require_patient();
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    csrf_check();
    $id = (int)$_POST['cancel'];
    $c = db()->prepare('SELECT a.*, s.name AS service_name FROM appointments a JOIN services s ON s.id=a.service_id WHERE a.id=? AND a.patient_id=? AND a.status IN ("pending","confirmed")');
    $c->execute([$id, $u['id']]);
    if ($a = $c->fetch()) {
        db()->prepare('UPDATE appointments SET status="cancelled" WHERE id=?')->execute([$id]);
        db()->prepare('UPDATE queue_entries SET status="cancelled", completed_at=NOW() WHERE appointment_id=? AND status="waiting"')->execute([$id]);
        notify($u['id'], 'status', 'Appointment Cancelled', "Your {$a['service_name']} appointment on " . fmt_date($a['appointment_date']) . ' has been cancelled.');
        flash('success', 'Appointment cancelled.');
    }
    redirect('patient/history.php');
}

$q = db()->prepare('SELECT a.*, s.name AS service_name, d.full_name AS doctor_name, qe.queue_number FROM appointments a JOIN services s ON s.id=a.service_id LEFT JOIN doctors d ON d.id=a.doctor_id
                    LEFT JOIN queue_entries qe ON qe.appointment_id=a.id WHERE a.patient_id=? ORDER BY a.appointment_date DESC, a.appointment_time DESC');
$q->execute([$u['id']]); $rows = $q->fetchAll();
$pageTitle = 'Appointment History';
include __DIR__ . '/../includes/header.php';
?>
<div class="card-header"><h1>My Appointments</h1><a class="btn btn-primary" href="<?= root_url('patient/book.php') ?>">+ Book New</a></div>
<div class="card">
  <?php if (!$rows): ?><div class="empty-state"><p>You have no appointments yet.</p><a class="btn btn-primary" href="<?= root_url('patient/book.php') ?>">Book your first visit</a></div><?php else: ?>
  <div class="table-wrap"><table>
    <tr><th>Date &amp; Time</th><th>Service</th><th>Doctor</th><th>Queue No.</th><th>Status</th><th>Notes</th><th>Actions</th></tr>
    <?php foreach ($rows as $a): $upcoming = $a['appointment_date'] >= date('Y-m-d') && in_array($a['status'], ['pending', 'confirmed']); ?>
    <tr>
      <td><strong><?= fmt_date($a['appointment_date']) ?></strong><br><span class="small muted"><?= fmt_time($a['appointment_time']) ?></span></td>
      <td><?= e($a['service_name']) ?></td>
      <td><?= e($a['doctor_name'] ?? 'Any available') ?></td>
      <td><?= e($a['queue_number'] ?? '—') ?></td>
      <td><?= status_badge($a['status']) ?></td>
      <td class="small muted"><?= e($a['notes'] ?? '') ?></td>
      <td class="actions">
        <?php if ($upcoming): ?>
          <a class="btn btn-sm btn-outline" href="<?= root_url('patient/book.php?reschedule=' . $a['id']) ?>">Reschedule</a>
          <form method="post" onsubmit="return confirm('Cancel this appointment?')"><?= csrf_field() ?><button name="cancel" value="<?= $a['id'] ?>" class="btn btn-sm btn-danger">Cancel</button></form>
        <?php else: ?><span class="small muted">—</span><?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
