<?php
require_once __DIR__ . '/../includes/config.php';
require_staff();
$services = db()->query('SELECT * FROM services WHERE is_active=1 ORDER BY name')->fetchAll();
$ticket = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? ''); $phone = trim($_POST['phone'] ?? ''); $sid = (int)$_POST['service_id'];
    $patientId = null;
    if (!empty($_POST['email'])) {
        $q = db()->prepare('SELECT id, full_name FROM users WHERE email=? AND role="patient"'); $q->execute([trim($_POST['email'])]);
        if ($p = $q->fetch()) { $patientId = $p['id']; $name = $name ?: $p['full_name']; }
    }
    if ($name === '' && !$patientId) {
        flash('danger', 'Patient name is required.');
    } else {
        $r = add_to_queue(['patient_id' => $patientId, 'walkin_name' => $patientId ? null : $name, 'walkin_phone' => $patientId ? null : $phone, 'service_id' => $sid, 'source' => 'walkin']);
        $svc = array_values(array_filter($services, fn($s) => $s['id'] == $sid))[0] ?? null;
        $ticket = ['number' => $r['queue_number'], 'name' => $name, 'service' => $svc['name'] ?? '', 'ahead' => count(queue_list(date('Y-m-d'), 'waiting')) - 1];
    }
}
$pageTitle = 'Walk-in Registration';
include __DIR__ . '/../includes/header.php';
?>
<h1>Walk-in Registration</h1>
<p class="muted">Register patients who arrive without an appointment and issue them a queue number.</p>
<div class="grid grid-2">
  <div class="card">
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-group"><label>Patient Name</label><input name="name" placeholder="Full name" autofocus></div>
      <div class="form-row">
        <div class="form-group"><label>Mobile Number</label><input name="phone" placeholder="09XXXXXXXXX"></div>
        <div class="form-group"><label>Registered Email (optional)</label><input type="email" name="email" placeholder="Links to existing account"></div>
      </div>
      <div class="form-group"><label>Service</label><select name="service_id" required>
        <?php foreach ($services as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
      </select></div>
      <button class="btn btn-primary btn-lg btn-block">Issue Queue Number</button>
    </form>
  </div>
  <div>
    <?php if ($ticket): ?>
      <div class="queue-ticket">
        <div class="brand" style="justify-content:center"><span class="brand-mark">CQ</span> Care<strong>Queue</strong></div>
        <div class="muted small mt-1"><?= date('l, M d, Y · h:i A') ?></div>
        <div class="num"><?= e($ticket['number']) ?></div>
        <div><strong><?= e($ticket['name']) ?></strong></div>
        <div class="muted"><?= e($ticket['service']) ?></div>
        <div class="small muted mt-1"><?= max(0, $ticket['ahead']) ?> patient(s) ahead · est. ~<?= max(0, $ticket['ahead']) * 15 ?> min wait</div>
        <div class="small muted">Please wait for your number to be called.</div>
      </div>
      <div class="actions mt-2 no-print" style="justify-content:center">
        <button class="btn btn-outline" onclick="window.print()">Print Ticket</button>
        <a class="btn btn-primary" href="<?= root_url('staff/queue.php') ?>">Go to Queue</a>
      </div>
    <?php else: ?>
      <div class="card"><h3>Current queue</h3><p class="muted"><strong><?= count(queue_list(date('Y-m-d'), 'waiting')) ?></strong> patient(s) waiting right now.</p>
      <p class="small muted">Tip: if the patient has a CareQueue account, enter their email to link this visit to their history.</p></div>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
