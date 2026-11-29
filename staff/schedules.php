<?php
require_once __DIR__ . '/../includes/config.php';
require_staff();
$pdo = db();
$days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['add_doctor'])) {
        $pdo->prepare('INSERT INTO doctors (full_name, specialty) VALUES (?,?)')->execute([trim($_POST['full_name']), trim($_POST['specialty'])]);
        $did = (int)$pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time) VALUES (?,?,"08:00:00","17:00:00")');
        for ($d = 1; $d <= 6; $d++) $ins->execute([$did, $d]);
        flash('success', 'Doctor added with default Mon–Sat 8AM–5PM schedule.');
    } elseif (isset($_POST['toggle_doctor'])) {
        $pdo->prepare('UPDATE doctors SET is_active=1-is_active WHERE id=?')->execute([(int)$_POST['toggle_doctor']]);
        flash('success', 'Doctor availability updated.');
    } elseif (isset($_POST['save_schedule'])) {
        $did = (int)$_POST['doctor_id'];
        $pdo->prepare('DELETE FROM doctor_schedules WHERE doctor_id=?')->execute([$did]);
        $ins = $pdo->prepare('INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, is_available) VALUES (?,?,?,?,?)');
        foreach ($days as $i => $_) {
            $on = !empty($_POST['day'][$i]);
            $ins->execute([$did, $i, ($_POST['start'][$i] ?: '08:00') . ':00', ($_POST['end'][$i] ?: '17:00') . ':00', $on ? 1 : 0]);
        }
        flash('success', 'Schedule saved.');
    } elseif (isset($_POST['add_service'])) {
        $pdo->prepare('INSERT INTO services (name, description, duration_minutes, queue_prefix) VALUES (?,?,?,?)')
            ->execute([trim($_POST['name']), trim($_POST['description']), (int)$_POST['duration'], strtoupper(substr(trim($_POST['prefix']) ?: 'A', 0, 1))]);
        flash('success', 'Service added.');
    } elseif (isset($_POST['toggle_service'])) {
        $pdo->prepare('UPDATE services SET is_active=1-is_active WHERE id=?')->execute([(int)$_POST['toggle_service']]);
        flash('success', 'Service updated.');
    }
    redirect('staff/schedules.php' . (isset($_POST['doctor_id']) ? '?doctor=' . (int)$_POST['doctor_id'] : ''));
}

$doctors = $pdo->query('SELECT * FROM doctors ORDER BY full_name')->fetchAll();
$services = $pdo->query('SELECT * FROM services ORDER BY name')->fetchAll();
$selected = (int)($_GET['doctor'] ?? ($doctors[0]['id'] ?? 0));
$sched = [];
if ($selected) {
    $s = $pdo->prepare('SELECT * FROM doctor_schedules WHERE doctor_id=?'); $s->execute([$selected]);
    foreach ($s->fetchAll() as $r) $sched[(int)$r['day_of_week']] = $r;
}
$pageTitle = 'Schedule Management';
include __DIR__ . '/../includes/header.php';
?>
<h1>Schedule Management</h1>
<p class="muted">Manage doctor availability and clinic services.</p>

<div class="grid grid-2">
  <div class="card">
    <h2>Doctors</h2>
    <div class="table-wrap"><table>
      <tr><th>Name</th><th>Specialty</th><th>Status</th><th></th></tr>
      <?php foreach ($doctors as $d): ?>
      <tr<?= $d['id'] == $selected ? ' class="row-highlight"' : '' ?>>
        <td><a href="?doctor=<?= $d['id'] ?>"><strong><?= e($d['full_name']) ?></strong></a></td><td><?= e($d['specialty']) ?></td>
        <td><?= $d['is_active'] ? '<span class="badge badge-success">Available</span>' : '<span class="badge badge-muted">On Leave</span>' ?></td>
        <td><form method="post"><?= csrf_field() ?><button name="toggle_doctor" value="<?= $d['id'] ?>" class="btn btn-sm btn-outline"><?= $d['is_active'] ? 'Set On Leave' : 'Set Available' ?></button></form></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <h3 class="mt-3">Add Doctor</h3>
    <form method="post" class="form-row" style="align-items:end">
      <?= csrf_field() ?>
      <div class="form-group"><label>Full Name</label><input name="full_name" required placeholder="Dr. Juan Dela Cruz"></div>
      <div class="form-group"><label>Specialty</label><input name="specialty" placeholder="General Medicine"></div>
      <div class="form-group"><button name="add_doctor" value="1" class="btn btn-primary">Add</button></div>
    </form>
  </div>

  <div class="card">
    <?php $doc = array_values(array_filter($doctors, fn($d) => $d['id'] == $selected))[0] ?? null; ?>
    <h2>Weekly Schedule<?= $doc ? ' — ' . e($doc['full_name']) : '' ?></h2>
    <?php if ($doc): ?>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="doctor_id" value="<?= $selected ?>">
      <div class="table-wrap"><table>
        <tr><th>Day</th><th>Available</th><th>Start</th><th>End</th></tr>
        <?php foreach ($days as $i => $dn): $r = $sched[$i] ?? null; $on = $r ? (bool)$r['is_available'] : false; ?>
        <tr>
          <td><strong><?= $dn ?></strong></td>
          <td><input type="checkbox" name="day[<?= $i ?>]" value="1" <?= $on ? 'checked' : '' ?> style="width:auto"></td>
          <td><input type="time" name="start[<?= $i ?>]" value="<?= $r ? substr($r['start_time'], 0, 5) : '08:00' ?>"></td>
          <td><input type="time" name="end[<?= $i ?>]" value="<?= $r ? substr($r['end_time'], 0, 5) : '17:00' ?>"></td>
        </tr>
        <?php endforeach; ?>
      </table></div>
      <button name="save_schedule" value="1" class="btn btn-primary mt-2">Save Schedule</button>
    </form>
    <?php else: ?><p class="muted">Select a doctor to edit their schedule.</p><?php endif; ?>
  </div>
</div>

<div class="card mt-2">
  <h2>Clinic Services</h2>
  <div class="table-wrap"><table>
    <tr><th>Prefix</th><th>Service</th><th>Description</th><th>Duration</th><th>Status</th><th></th></tr>
    <?php foreach ($services as $s): ?>
    <tr><td><span class="badge badge-primary"><?= e($s['queue_prefix']) ?></span></td><td><strong><?= e($s['name']) ?></strong></td><td class="small muted"><?= e($s['description']) ?></td><td><?= $s['duration_minutes'] ?> min</td>
      <td><?= $s['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-muted">Inactive</span>' ?></td>
      <td><form method="post"><?= csrf_field() ?><button name="toggle_service" value="<?= $s['id'] ?>" class="btn btn-sm btn-outline"><?= $s['is_active'] ? 'Deactivate' : 'Activate' ?></button></form></td></tr>
    <?php endforeach; ?>
  </table></div>
  <h3 class="mt-3">Add Service</h3>
  <form method="post" class="form-row" style="align-items:end">
    <?= csrf_field() ?>
    <div class="form-group"><label>Name</label><input name="name" required></div>
    <div class="form-group"><label>Description</label><input name="description"></div>
    <div class="form-group"><label>Duration (min)</label><input type="number" name="duration" value="15" min="5"></div>
    <div class="form-group"><label>Queue Prefix</label><input name="prefix" maxlength="1" placeholder="F"></div>
    <div class="form-group"><button name="add_service" value="1" class="btn btn-primary">Add</button></div>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
