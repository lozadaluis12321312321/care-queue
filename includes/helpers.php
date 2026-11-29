<?php
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function root_url(string $path = ''): string {
    // Resolve to the project root regardless of whether we're in /patient or /staff
    $root = preg_replace('#/(patient|staff)$#', '', BASE_URL);
    return $root . '/' . ltrim($path, '/');
}

function redirect(string $path): never {
    header('Location: ' . root_url($path));
    exit;
}

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }

function ui_icon(string $name, string $cls = 'icon'): string {
    $paths = [
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'check'    => '<circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/>',
        'alert'    => '<circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/>',
        'x'        => '<circle cx="12" cy="12" r="9"/><path d="m15 9-6 6m0-6 6 6"/>',
        'bell'     => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'users'    => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'pulse'    => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        'board'    => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8m-4-4v4"/>',
        'menu'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    ];
    $d = $paths[$name] ?? $paths['alert'];
    return '<svg class="' . e($cls) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

function render_flash(): void {
    $icons = ['success' => 'check', 'danger' => 'x', 'warning' => 'alert', 'info' => 'bell'];
    foreach ($_SESSION['flash'] ?? [] as [$type, $msg]) {
        $ic = ui_icon($icons[$type] ?? 'bell');
        echo '<div class="alert alert-' . e($type) . '" role="status">' . $ic . '<div>' . e($msg) . '</div></div>';
    }
    unset($_SESSION['flash']);
}

function fmt_date(?string $d): string { return $d ? date('M d, Y', strtotime($d)) : '—'; }
function fmt_time(?string $t): string { return $t ? date('h:i A', strtotime($t)) : '—'; }
function fmt_datetime(?string $dt): string { return $dt ? date('M d, Y h:i A', strtotime($dt)) : '—'; }

function status_badge(string $status): string {
    $map = [
        'pending'     => ['warning', 'clock'],
        'confirmed'   => ['info',    'check'],
        'in_progress' => ['primary', 'pulse'],
        'completed'   => ['success', 'check'],
        'cancelled'   => ['danger',  'x'],
        'no_show'     => ['muted',   'x'],
        'rescheduled' => ['muted',   'clock'],
        'waiting'     => ['warning', 'clock'],
        'called'      => ['primary', 'bell'],
        'serving'     => ['primary', 'pulse'],
        'done'        => ['success', 'check'],
        'skipped'     => ['muted',   'x'],
    ];
    [$cls, $icon] = $map[$status] ?? ['muted', 'alert'];
    return '<span class="badge badge-' . $cls . '">' . ui_icon($icon, 'icon icon-sm') . ' ' . e(ucwords(str_replace('_', ' ', $status))) . '</span>';
}

function notify(int $userId, string $type, string $title, string $message): void {
    db()->prepare('INSERT INTO notifications (user_id, type, title, message) VALUES (?,?,?,?)')
        ->execute([$userId, $type, $title, $message]);
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(403);
        die('Invalid request token.');
    }
}

/** Generate time slots for a given date/service, excluding already-booked ones. */
function available_slots(string $date, int $serviceId, ?int $doctorId): array {
    $pdo = db();
    $svc = $pdo->prepare('SELECT duration_minutes FROM services WHERE id=?');
    $svc->execute([$serviceId]);
    $duration = (int)($svc->fetchColumn() ?: 15);

    $dow = (int)date('w', strtotime($date));
    $start = '08:00'; $end = '17:00';
    if ($doctorId) {
        $sch = $pdo->prepare('SELECT start_time,end_time,is_available FROM doctor_schedules WHERE doctor_id=? AND day_of_week=?');
        $sch->execute([$doctorId, $dow]);
        $row = $sch->fetch();
        if (!$row || !$row['is_available']) return [];
        $start = substr($row['start_time'], 0, 5); $end = substr($row['end_time'], 0, 5);
    } elseif ($dow === 0) {
        return [];
    }

    $sql = 'SELECT appointment_time FROM appointments WHERE appointment_date=? AND status NOT IN ("cancelled","rescheduled","no_show")';
    $params = [$date];
    if ($doctorId) { $sql .= ' AND doctor_id=?'; $params[] = $doctorId; } else { $sql .= ' AND service_id=?'; $params[] = $serviceId; }
    $q = $pdo->prepare($sql); $q->execute($params);
    $booked = array_map(fn($t) => substr($t, 0, 5), $q->fetchAll(PDO::FETCH_COLUMN));

    $slots = [];
    $t = strtotime("$date $start"); $endTs = strtotime("$date $end");
    $now = time();
    while ($t + $duration * 60 <= $endTs) {
        $hm = date('H:i', $t);
        if (!in_array($hm, $booked) && $t > $now) $slots[] = $hm;
        $t += $duration * 60;
    }
    return $slots;
}
