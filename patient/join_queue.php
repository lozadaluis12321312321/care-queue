<?php
require_once __DIR__ . '/../includes/config.php';
require_patient();
$u = current_user(); $today = date('Y-m-d');
$services = db()->query('SELECT * FROM services WHERE is_active=1 ORDER BY name')->fetchAll();

$existing = db()->prepare('SELECT qe.*, s.name AS service_name FROM queue_entries qe JOIN services s ON s.id=qe.service_id WHERE qe.patient_id=? AND qe.queue_date=? AND qe.status IN ("waiting","called","serving")');
$existing->execute([$u['id'], $today]); $mine = $existing->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$mine) {
    csrf_check();
    $sid = (int)$_POST['service_id'];
    if (date('w') == 0) { flash('danger', 'The clinic is closed on Sundays.'); redirect('patient/join_queue.php'); }
    $r = add_to_queue(['patient_id' => $u['id'], 'service_id' => $sid, 'source' => 'online']);
    flash('success', 'You have joined today\'s queue. Your queue number is ' . $r['queue_number'] . '.');
    redirect('patient/queue_status.php');
}
$waiting = count(queue_list($today, 'waiting'));
$serving = now_serving($today);
$pageTitle = 'Join Queue';
include __DIR__ . '/../includes/header.php';
?>
<h1>Join Today's Queue</h1>
<p class="muted">Get a queue number before you arrive at the clinic — no appointment needed.</p>
<div class="grid grid-2">
  <div class="card">
    <?php if ($mine): ?>
      <div class="alert alert-info"><?= ui_icon('bell') ?><div>You are already in today's queue.</div></div>
      <div class="queue-ticket"><div class="label muted">Your queue number</div><div class="num"><?= e($mine['queue_number']) ?></div><div><?= e($mine['service_name']) ?> · <?= status_badge($mine['status']) ?></div></div>
      <a class="btn btn-primary btn-block mt-2" href="<?= root_url('patient/queue_status.php') ?>">Monitor my queue status</a>
    <?php else: ?>
      <h2>Select a service</h2>
      <form method="post">
        <?= csrf_field() ?>
        <div class="form-group"><label for="join-service">Clinic service</label><select id="join-service" name="service_id" required>
          <?php foreach ($services as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?> — <?= e($s['description']) ?></option><?php endforeach; ?>
        </select></div>
        <button class="btn btn-primary btn-lg btn-block">Get my queue number</button>
      </form>
    <?php endif; ?>
  </div>
  <div class="card">
    <h2>Live clinic status</h2>
    <div class="grid grid-2">
      <div class="stat accent"><div class="label">Now Serving</div><div class="value"><?= $serving ? e($serving[0]['queue_number']) : '—' ?></div></div>
      <div class="stat warn"><div class="label">Currently Waiting</div><div class="value"><?= $waiting ?></div></div>
    </div>
    <p class="small muted mt-2">Estimated wait: ~<?= $waiting * 15 ?> minutes (based on 15 min per patient). Clinic hours: Mon–Sat, 8:00 AM – 5:00 PM.</p>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
