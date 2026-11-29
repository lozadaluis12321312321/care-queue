<?php
require_once __DIR__ . '/../includes/config.php';
require_staff();
$today = date('Y-m-d');
$services = db()->query('SELECT * FROM services WHERE is_active=1 ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['next'])) {
        $sid = (int)($_POST['service_filter'] ?? 0) ?: null;
        $n = call_next_patient($today, $sid);
        flash($n ? 'success' : 'info', $n ? "Now serving {$n['queue_number']}." : 'No patients waiting in the queue.');
    } elseif (isset($_POST['action'], $_POST['id'])) {
        $allowed = ['called', 'serving', 'done', 'skipped', 'cancelled', 'waiting'];
        if (in_array($_POST['action'], $allowed)) {
            set_queue_status((int)$_POST['id'], $_POST['action']);
            if ($_POST['action'] === 'waiting') db()->prepare('UPDATE queue_entries SET called_at=NULL, completed_at=NULL WHERE id=?')->execute([(int)$_POST['id']]);
            flash('success', 'Queue entry updated.');
        }
    } elseif (isset($_POST['issue_appt'])) {
        $a = db()->prepare('SELECT * FROM appointments WHERE id=? AND appointment_date=?'); $a->execute([(int)$_POST['issue_appt'], $today]);
        if (($appt = $a->fetch()) && !db()->query('SELECT id FROM queue_entries WHERE appointment_id=' . (int)$appt['id'])->fetch()) {
            $r = add_to_queue(['patient_id' => $appt['patient_id'], 'service_id' => $appt['service_id'], 'appointment_id' => $appt['id'], 'source' => 'appointment']);
            db()->prepare('UPDATE appointments SET status="confirmed" WHERE id=? AND status="pending"')->execute([$appt['id']]);
            flash('success', "Queue number {$r['queue_number']} issued (patient checked in).");
        }
    }
    redirect('staff/queue.php');
}

$serving = now_serving($today);
$waiting = queue_list($today, 'waiting');
$finished = array_filter(queue_list($today), fn($q) => in_array($q['status'], ['done', 'skipped', 'cancelled']));
$notCheckedIn = db()->prepare('SELECT a.*, s.name AS service_name, u.full_name AS patient_name FROM appointments a JOIN services s ON s.id=a.service_id JOIN users u ON u.id=a.patient_id
                               LEFT JOIN queue_entries qe ON qe.appointment_id=a.id WHERE a.appointment_date=? AND a.status IN ("pending","confirmed") AND qe.id IS NULL ORDER BY a.appointment_time');
$notCheckedIn->execute([$today]); $notCheckedIn = $notCheckedIn->fetchAll();
$pageTitle = 'Queue Management';
$refresh = 30;
include __DIR__ . '/../includes/header.php';
?>
<div class="card-header">
  <div><h1>Queue Management</h1><p class="muted"><?= date('l, F d, Y') ?> · auto-refreshes every 30s</p></div>
  <form method="post" class="actions" style="align-items:center">
    <?= csrf_field() ?>
    <select name="service_filter" style="width:auto"><option value="">Any service</option><?php foreach ($services as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select>
    <button name="next" value="1" class="btn btn-success btn-lg">Call Next Patient</button>
    <a class="btn btn-primary" href="<?= root_url('staff/walkin.php') ?>">+ Walk-in</a>
    <a class="btn btn-outline" href="<?= root_url('display.php') ?>" target="_blank">Open Board</a>
  </form>
</div>

<div class="grid grid-2">
  <div class="queue-hero">
    <div class="label">Now serving</div>
    <div class="num"><?= $serving ? e($serving[0]['queue_number']) : '—' ?></div>
    <?php if ($serving): $s = $serving[0]; ?>
      <div style="font-size:1.2rem"><?= e($s['patient_name']) ?> · <?= e($s['service_name']) ?></div>
      <div class="small muted">Called at <?= fmt_time($s['called_at']) ?> · <?= e($s['patient_phone'] ?? '') ?></div>
      <div class="actions mt-2" style="justify-content:center">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button name="action" value="done" class="btn btn-success">Mark done</button></form>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button name="action" value="skipped" class="btn btn-warning">Skip (no show)</button></form>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button name="action" value="waiting" class="btn btn-secondary">Return to queue</button></form>
      </div>
    <?php else: ?><div class="muted">No one is being served right now. Click "Call Next Patient".</div><?php endif; ?>
  </div>
  <div class="card">
    <h2>Appointments not yet checked in (<?= count($notCheckedIn) ?>)</h2>
    <p class="small muted">Issue a queue number when the patient confirms or arrives.</p>
    <?php if (!$notCheckedIn): ?><p class="muted">All of today's appointments have queue numbers.</p><?php else: ?>
    <div class="table-wrap"><table>
      <?php foreach ($notCheckedIn as $a): ?>
      <tr><td><?= fmt_time($a['appointment_time']) ?></td><td><?= e($a['patient_name']) ?><br><span class="small muted"><?= e($a['service_name']) ?></span></td><td><?= status_badge($a['status']) ?></td>
        <td><form method="post"><?= csrf_field() ?><button name="issue_appt" value="<?= $a['id'] ?>" class="btn btn-sm btn-primary">Check in</button></form></td></tr>
      <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
  </div>
</div>

<div class="card mt-2">
  <h2>Waiting (<?= count($waiting) ?>)</h2>
  <?php if (!$waiting): ?><p class="muted">The queue is empty.</p><?php else: ?>
  <div class="table-wrap"><table>
    <tr><th>#</th><th>Queue</th><th>Patient</th><th>Contact</th><th>Service</th><th>Source</th><th>Joined</th><th>Actions</th></tr>
    <?php foreach ($waiting as $i => $w): ?>
    <tr>
      <td><?= $i + 1 ?></td><td><strong style="font-size:1.1rem"><?= e($w['queue_number']) ?></strong></td>
      <td><?= e($w['patient_name']) ?><?= $w['patient_id'] ? '' : ' <span class="small muted">(walk-in)</span>' ?></td>
      <td class="small"><?= e($w['patient_phone'] ?? '—') ?></td><td><?= e($w['service_name']) ?></td>
      <td><span class="badge badge-muted"><?= e($w['source']) ?></span></td><td><?= fmt_time($w['joined_at']) ?></td>
      <td class="actions">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $w['id'] ?>"><button name="action" value="serving" class="btn btn-sm btn-primary">Call</button></form>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $w['id'] ?>"><button name="action" value="skipped" class="btn btn-sm btn-outline">Skip</button></form>
        <form method="post" onsubmit="return confirm('Remove from queue?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $w['id'] ?>"><button name="action" value="cancelled" class="btn btn-sm btn-danger">Remove</button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</div>

<div class="card mt-2">
  <h2>Completed / Skipped Today (<?= count($finished) ?>)</h2>
  <?php if (!$finished): ?><p class="muted">None yet.</p><?php else: ?>
  <div class="table-wrap"><table>
    <tr><th>Queue</th><th>Patient</th><th>Service</th><th>Status</th><th>Called</th><th>Finished</th><th></th></tr>
    <?php foreach ($finished as $f): ?>
    <tr><td><strong><?= e($f['queue_number']) ?></strong></td><td><?= e($f['patient_name']) ?></td><td><?= e($f['service_name']) ?></td><td><?= status_badge($f['status']) ?></td><td><?= fmt_time($f['called_at']) ?></td><td><?= fmt_time($f['completed_at']) ?></td>
      <td><?php if ($f['status'] === 'skipped'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $f['id'] ?>"><button name="action" value="waiting" class="btn btn-sm btn-outline">Re-queue</button></form><?php endif; ?></td></tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
