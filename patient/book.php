<?php
require_once __DIR__ . '/../includes/config.php';
require_patient();
$u = current_user();
$services = db()->query('SELECT * FROM services WHERE is_active=1 ORDER BY name')->fetchAll();
$doctors = db()->query('SELECT * FROM doctors WHERE is_active=1 ORDER BY full_name')->fetchAll();

// Reschedule mode
$reschedule = null;
if (!empty($_GET['reschedule'])) {
    $r = db()->prepare('SELECT * FROM appointments WHERE id=? AND patient_id=? AND status IN ("pending","confirmed")');
    $r->execute([(int)$_GET['reschedule'], $u['id']]); $reschedule = $r->fetch();
}

$serviceId = (int)($_POST['service_id'] ?? $_GET['service_id'] ?? $reschedule['service_id'] ?? 0);
$doctorId = (int)($_POST['doctor_id'] ?? $_GET['doctor_id'] ?? $reschedule['doctor_id'] ?? 0) ?: null;
$date = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d', strtotime('+1 day'));
$slots = $serviceId ? available_slots($date, $serviceId, $doctorId) : [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    csrf_check();
    $time = $_POST['time'] ?? '';
    if (!$serviceId) $errors[] = 'Please select a service.';
    if (!$time || !in_array($time, $slots)) $errors[] = 'Please select an available time slot.';
    if (!$errors) {
        $pdo = db();
        $pdo->prepare('INSERT INTO appointments (patient_id, service_id, doctor_id, appointment_date, appointment_time, status, notes) VALUES (?,?,?,?,?,"pending",?)')
            ->execute([$u['id'], $serviceId, $doctorId, $date, $time . ':00', trim($_POST['notes'] ?? '')]);
        $newId = (int)$pdo->lastInsertId();
        $svcName = array_values(array_filter($services, fn($s) => $s['id'] == $serviceId))[0]['name'] ?? 'appointment';
        if ($reschedule) {
            $pdo->prepare('UPDATE appointments SET status="rescheduled", notes=CONCAT(COALESCE(notes,""), " [Moved to #",?,"]") WHERE id=?')->execute([$newId, $reschedule['id']]);
            notify($u['id'], 'status', 'Appointment Rescheduled', "Your $svcName appointment was moved to " . fmt_date($date) . ' at ' . fmt_time($time) . '.');
            flash('success', 'Appointment rescheduled successfully.');
        } else {
            notify($u['id'], 'reminder', 'Appointment Booked', "Your $svcName appointment is set for " . fmt_date($date) . ' at ' . fmt_time($time) . '. A reminder will be sent before your visit.');
            flash('success', 'Appointment booked! You will receive a queue number on the day of your visit.');
        }
        if ($date === date('Y-m-d')) {
            $qn = add_to_queue(['patient_id' => $u['id'], 'service_id' => $serviceId, 'appointment_id' => $newId, 'source' => 'appointment']);
            flash('info', 'Since your appointment is today, your queue number is ' . $qn['queue_number'] . '.');
        }
        redirect('patient/history.php');
    }
}
$pageTitle = $reschedule ? 'Reschedule Appointment' : 'Book Appointment';
include __DIR__ . '/../includes/header.php';
?>
<h1><?= e($pageTitle) ?></h1>
<?php if ($reschedule): ?><div class="alert alert-info"><?= ui_icon('calendar') ?><div>Rescheduling your <?= fmt_date($reschedule['appointment_date']) ?> <?= fmt_time($reschedule['appointment_time']) ?> appointment. Pick a new date and time below.</div></div><?php endif; ?>
<?php foreach ($errors as $er): ?><div class="alert alert-danger" role="alert"><?= ui_icon('x') ?><div><?= e($er) ?></div></div><?php endforeach; ?>

<div class="grid grid-2">
  <div class="card">
    <h2>1. Choose service, doctor &amp; date</h2>
    <form method="get">
      <?php if ($reschedule): ?><input type="hidden" name="reschedule" value="<?= $reschedule['id'] ?>"><?php endif; ?>
      <div class="form-group"><label for="book-service">Clinic service</label>
        <select id="book-service" name="service_id" required onchange="this.form.submit()">
          <option value="">— Select a service —</option>
          <?php foreach ($services as $s): ?><option value="<?= $s['id'] ?>" <?= $s['id'] == $serviceId ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= $s['duration_minutes'] ?> min)</option><?php endforeach; ?>
        </select></div>
      <div class="form-group"><label for="book-doctor">Preferred doctor (optional)</label>
        <select id="book-doctor" name="doctor_id" onchange="this.form.submit()">
          <option value="">Any available doctor</option>
          <?php foreach ($doctors as $d): ?><option value="<?= $d['id'] ?>" <?= $d['id'] == $doctorId ? 'selected' : '' ?>><?= e($d['full_name']) ?> — <?= e($d['specialty']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="form-group"><label for="book-date">Date</label><input id="book-date" type="date" name="date" value="<?= e($date) ?>" min="<?= date('Y-m-d') ?>" onchange="this.form.submit()"></div>
      <button class="btn btn-secondary">Check availability</button>
    </form>
  </div>
  <div class="card">
    <h2>2. Pick a time slot</h2>
    <?php if (!$serviceId): ?><div class="empty-state"><p>Select a clinic service on the left to see available time slots.</p></div>
    <?php elseif (!$slots): ?><div class="alert alert-warning"><?= ui_icon('alert') ?><div>No available slots on <?= fmt_date($date) ?>. The clinic may be closed (Sundays) or fully booked — try another date or doctor.</div></div>
    <?php else: ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="service_id" value="<?= $serviceId ?>">
      <input type="hidden" name="doctor_id" value="<?= $doctorId ?>">
      <input type="hidden" name="date" value="<?= e($date) ?>">
      <?php if ($reschedule): ?><input type="hidden" name="reschedule" value="<?= $reschedule['id'] ?>"><?php endif; ?>
      <p class="small muted"><?= count($slots) ?> slots available on <?= fmt_date($date) ?></p>
      <div class="slot-grid mb-2">
        <?php foreach ($slots as $sl): ?><label><input type="radio" name="time" value="<?= $sl ?>" required><span><?= fmt_time($sl) ?></span></label><?php endforeach; ?>
      </div>
      <div class="form-group"><label>Notes / Reason for visit (optional)</label><textarea name="notes" rows="2"><?= e($reschedule['notes'] ?? '') ?></textarea></div>
      <button name="confirm" value="1" class="btn btn-primary btn-block"><?= $reschedule ? 'Confirm Reschedule' : 'Confirm Appointment' ?></button>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
