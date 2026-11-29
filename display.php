<?php
require_once __DIR__ . '/includes/config.php';
$today = date('Y-m-d');
$serving = now_serving($today);
$waiting = queue_list($today, 'waiting');
$doneCount = count(queue_list($today, 'done'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="refresh" content="10">
<title>Queue Board · CareQueue</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= root_url('assets/style.css') ?>?v=<?= time() ?>">
</head>
<body class="board">
<main class="board-wrap">
  <div class="board-header">
    <h1>Care<span style="color:var(--primary)">Queue</span> · Live Queue Board</h1>
    <div class="clock"><?= date('l, M d, Y') ?> · <span id="clock"><?= date('h:i:s A') ?></span></div>
  </div>
  <div class="board-grid">
    <div>
      <div class="board-serving">
        <div class="label">Now serving</div>
        <?php if ($serving): ?>
          <div class="num"><?= e($serving[0]['queue_number']) ?></div>
          <div class="name"><?= e($serving[0]['patient_name']) ?> · <?= e($serving[0]['service_name']) ?></div>
          <div class="label" style="margin-top:.5rem">Please proceed to the consultation room</div>
        <?php else: ?>
          <div class="num-empty">No one is being served right now</div>
          <div class="name muted">Please take a seat — the next number will appear here.</div>
        <?php endif; ?>
      </div>
      <div class="board-list board-stats">
        <div><div class="v warn"><?= count($waiting) ?></div><div class="l">Waiting</div></div>
        <div><div class="v ok"><?= $doneCount ?></div><div class="l">Served today</div></div>
        <div><div class="v"><?= $waiting ? e($waiting[0]['queue_number']) : '—' ?></div><div class="l">Up next</div></div>
      </div>
    </div>
    <div class="board-list">
      <h2>Waiting list</h2>
      <?php if (!$waiting): ?><div class="empty-state"><p>The waiting list is currently empty.</p></div><?php endif; ?>
      <?php foreach (array_slice($waiting, 0, 10) as $i => $w): ?>
        <div class="board-row">
          <span class="n"><?= e($w['queue_number']) ?></span>
          <span class="s"><?= e($w['service_name']) ?></span>
          <span class="s">#<?= $i + 1 ?></span>
        </div>
      <?php endforeach; ?>
      <?php if (count($waiting) > 10): ?><p class="muted text-center mt-2">+<?= count($waiting) - 10 ?> more waiting</p><?php endif; ?>
    </div>
  </div>
  <div class="text-center mt-3">
    <p class="muted small mb-2">Auto-refreshes every 10 seconds</p>
    <a class="btn btn-secondary btn-sm" href="<?= root_url('index.php') ?>">Back to CareQueue</a>
  </div>
</main>
<script>
setInterval(() => { document.getElementById('clock').textContent = new Date().toLocaleTimeString('en-US'); }, 1000);
(function () {
  var k = 'cq_scroll_' + location.pathname + location.search;
  var y = sessionStorage.getItem(k);
  if (y !== null) {
    window.scrollTo(0, parseInt(y, 10) || 0);
    sessionStorage.removeItem(k);
  }
  window.addEventListener('pagehide', function () {
    sessionStorage.setItem(k, String(window.scrollY));
  });
  document.addEventListener('animationstart', function (e) {
    e.target.style.willChange = 'transform, opacity';
  });
  document.addEventListener('animationend', function (e) {
    e.target.style.willChange = '';
  });
})();
</script>
</body>
</html>
