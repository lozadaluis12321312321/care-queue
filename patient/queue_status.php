<?php
require_once __DIR__ . '/../includes/config.php';
require_patient();
$u = current_user(); $today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['leave'])) {
    csrf_check();
    $c = db()->prepare('SELECT id FROM queue_entries WHERE id=? AND patient_id=? AND status="waiting"'); $c->execute([(int)$_POST['leave'], $u['id']]);
    if ($c->fetch()) { set_queue_status((int)$_POST['leave'], 'cancelled'); flash('info', 'You have left the queue.'); }
    redirect('patient/queue_status.php');
}

$q = db()->prepare('SELECT qe.*, s.name AS service_name FROM queue_entries qe JOIN services s ON s.id=qe.service_id WHERE qe.patient_id=? AND qe.queue_date=? AND qe.status IN ("waiting","called","serving") ORDER BY qe.sequence_no LIMIT 1');
$q->execute([$u['id'], $today]); $mine = $q->fetch();
$serving = now_serving($today);
$waiting = queue_list($today, 'waiting');
$pageTitle = 'My Queue Status';
$refresh = 15;
include __DIR__ . '/../includes/header.php';
?>
<div class="card-header"><h1>My Queue Status</h1><span class="small muted">Auto-refreshes every 15s · <?= date('h:i:s A') ?></span></div>

<?php if (!$mine): ?>
  <div class="empty-state">
    <p>You are not in today's queue right now.</p>
    <div class="actions" style="justify-content:center"><a class="btn btn-primary" href="<?= root_url('patient/join_queue.php') ?>">Join today's queue</a><a class="btn btn-secondary" href="<?= root_url('patient/book.php') ?>">Book a visit</a></div>
  </div>
<?php else: $pos = $mine['status'] === 'waiting' ? queue_position($mine) : 0; ?>
  <div class="grid grid-2">
    <div class="queue-hero">
      <div class="label">Your queue number</div>
      <div class="num"><?= e($mine['queue_number']) ?></div>
      <div><?= e($mine['service_name']) ?></div>
      <div class="mt-2"><?= status_badge($mine['status']) ?></div>
    </div>
    <div>
      <?php if ($mine['status'] !== 'waiting'): ?>
        <div class="alert alert-success"><?= ui_icon('check') ?><div><strong>It's your turn!</strong> Please proceed to the consultation room now.</div></div>
      <?php endif; ?>
      <div class="grid grid-2">
        <div class="stat accent"><div class="label">Now serving</div><div class="value"><?= $serving ? e($serving[0]['queue_number']) : 'None' ?></div></div>
        <div class="stat warn"><div class="label">People ahead</div><div class="value"><?= $pos ?></div></div>
        <div class="stat"><div class="label">Estimated wait</div><div class="value" style="font-size:1.5rem;padding-top:.3rem">~<?= $pos * 15 ?> min</div></div>
        <div class="stat"><div class="label">Joined at</div><div class="value" style="font-size:1.5rem;padding-top:.3rem"><?= fmt_time($mine['joined_at']) ?></div></div>
      </div>
      <?php if ($mine['status'] === 'waiting'): ?>
        <p class="small muted mt-2">Tip: Arrive at the clinic when there are about 2–3 people ahead of you.</p>
        <form method="post" onsubmit="return confirm('Leave the queue?')"><?= csrf_field() ?><button name="leave" value="<?= $mine['id'] ?>" class="btn btn-secondary btn-sm">Leave queue</button></form>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<div class="card mt-2">
  <h2>Today's waiting list</h2>
  <?php if (!$waiting): ?><div class="empty-state"><p>No one is waiting right now.</p></div><?php else: ?>
  <div class="table-wrap"><table>
    <tr><th>#</th><th>Queue no.</th><th>Service</th><th>Joined</th></tr>
    <?php foreach ($waiting as $i => $w): ?>
      <tr<?= $mine && $w['id'] == $mine['id'] ? ' class="row-highlight"' : '' ?>>
        <td><?= $i + 1 ?></td><td><?= e($w['queue_number']) ?><?= $mine && $w['id'] == $mine['id'] ? ' (You)' : '' ?></td><td><?= e($w['service_name']) ?></td><td><?= fmt_time($w['joined_at']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
