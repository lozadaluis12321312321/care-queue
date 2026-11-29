<?php
require_once __DIR__ . '/includes/config.php';
if (is_logged_in()) redirect(is_staff() ? 'staff/dashboard.php' : 'patient/dashboard.php');
$pageTitle = 'Home';
$serving = now_serving(date('Y-m-d'));
$waiting = count(queue_list(date('Y-m-d'), 'waiting'));
include __DIR__ . '/includes/header.php';
$patientFeatures = [
    ['Appointment Booking', 'Choose a service, date, and available time slot.'],
    ['Queue Number', 'Get a queue number instantly after booking or joining.'],
    ['Queue Monitoring', "See who's being served and how many are ahead of you."],
    ['Reminders', 'Receive reminders about upcoming appointments.'],
    ['History', 'Review all your previous appointments.'],
    ['Reschedule / Cancel', 'Move or cancel appointments when necessary.'],
];
$staffFeatures = [
    ['Appointment Management', "View and organize the day's appointments."],
    ['Next Patient', 'Call the next patient in queue with one click.'],
    ['Walk-in Registration', 'Add patients who arrive without appointments.'],
    ['Schedule Management', 'Manage doctor and staff availability.'],
    ['Reports', 'Daily and monthly appointment and queue reports.'],
    ['Queue Board', 'Public display for the clinic waiting area.'],
];
?>
<section class="hero">
  <div class="hero-text">
    <span class="eyebrow"><?= ui_icon('pulse', 'icon icon-sm') ?> Digital clinic appointment &amp; queue management</span>
    <h1>Skip the line. Book, queue, and track your clinic visit online.</h1>
    <p>CareQueue connects patients with clinic staff through one calm, easy-to-use platform from your phone or computer.</p>
    <div class="hero-actions">
      <a class="btn btn-primary btn-lg" href="<?= root_url('register.php') ?>">Book a visit</a>
      <a class="btn btn-secondary btn-lg" href="<?= root_url('login.php') ?>">Login</a>
    </div>
  </div>
  <div class="hero-card">
    <div class="hero-card-label"><?= ui_icon('pulse', 'icon icon-sm') ?> Live clinic status</div>
    <div class="hero-now">
      <div class="label">Now serving</div>
      <?php if ($serving): ?>
        <div class="num"><?= e($serving[0]['queue_number']) ?></div>
      <?php else: ?>
        <div class="num-empty">No one is being served right now</div>
      <?php endif; ?>
    </div>
    <div class="hero-meta">
      <div><div class="label"><?= ui_icon('users', 'icon icon-sm') ?> Waiting</div><div class="val"><?= $waiting ?></div></div>
      <div><div class="label"><?= ui_icon('clock', 'icon icon-sm') ?> Est. wait</div><div class="val">~<?= $waiting * 15 ?> min</div></div>
      <div><div class="label"><?= ui_icon('calendar', 'icon icon-sm') ?> Hours</div><div class="val">Mon–Sat<br><span class="small">8 AM – 5 PM</span></div></div>
    </div>
    <a class="btn btn-secondary btn-block" href="<?= root_url('display.php') ?>"><?= ui_icon('board', 'icon icon-sm') ?> Open the public queue board</a>
  </div>
</section>

<section class="section">
  <div class="section-head"><h2>How CareQueue works</h2><p class="muted">From booking to consultation in five simple steps.</p></div>
  <div class="steps">
    <?php foreach (['Book or join the queue online', 'Receive your queue number', 'Monitor your status from your phone', 'Arrive at the clinic when it is almost your turn', 'Consultation'] as $i => $s): ?>
      <div class="step"><div class="step-no"><?= $i + 1 ?></div><div><?= e($s) ?></div></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="section">
  <div class="grid grid-2">
    <div>
      <div class="section-head"><span class="eyebrow">For Patients</span><h2>Less waiting, more visibility</h2></div>
      <div class="feature-list">
        <?php foreach ($patientFeatures as [$t, $d]): ?><div class="feature"><h3><?= e($t) ?></h3><p class="small muted"><?= e($d) ?></p></div><?php endforeach; ?>
      </div>
    </div>
    <div>
      <div class="section-head"><span class="eyebrow">For Clinic Staff</span><h2>One place to run the day</h2></div>
      <div class="feature-list">
        <?php foreach ($staffFeatures as [$t, $d]): ?><div class="feature"><h3><?= e($t) ?></h3><p class="small muted"><?= e($d) ?></p></div><?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="compare">
    <div class="compare-col">
      <div class="label">Traditional process</div>
      <div class="flow"><span>Patient</span><span class="arrow">→</span><span>Visit / contact clinic</span><span class="arrow">→</span><span>Register</span><span class="arrow">→</span><span>Wait</span><span class="arrow">→</span><span>Check queue</span><span class="arrow">→</span><span>Consultation</span></div>
    </div>
    <div class="compare-col active">
      <div class="label">With CareQueue</div>
      <div class="flow"><span>Patient</span><span class="arrow">→</span><span>Book / join queue</span><span class="arrow">→</span><span>Receive queue number</span><span class="arrow">→</span><span>Monitor status</span><span class="arrow">→</span><span>Arrive at clinic</span><span class="arrow">→</span><span>Consultation</span></div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
