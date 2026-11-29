<?php
/** Queue engine: number generation, position, calling next patient. */

function generate_queue_number(string $date, int $serviceId): array {
    $pdo = db();
    $p = $pdo->prepare('SELECT queue_prefix FROM services WHERE id=?'); $p->execute([$serviceId]);
    $prefix = $p->fetchColumn() ?: 'A';
    $c = $pdo->prepare('SELECT COUNT(*) FROM queue_entries WHERE queue_date=? AND service_id=?'); $c->execute([$date, $serviceId]);
    $number = $prefix . str_pad((string)((int)$c->fetchColumn() + 1), 3, '0', STR_PAD_LEFT);
    $s = $pdo->prepare('SELECT COALESCE(MAX(sequence_no),0)+1 FROM queue_entries WHERE queue_date=?'); $s->execute([$date]);
    return [$number, (int)$s->fetchColumn()];
}

function add_to_queue(array $data): array {
    $pdo = db();
    $date = $data['queue_date'] ?? date('Y-m-d');
    [$number, $seq] = generate_queue_number($date, (int)$data['service_id']);
    $pdo->prepare('INSERT INTO queue_entries (queue_date, queue_number, sequence_no, patient_id, walkin_name, walkin_phone, service_id, appointment_id, source)
                   VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([$date, $number, $seq, $data['patient_id'] ?? null, $data['walkin_name'] ?? null, $data['walkin_phone'] ?? null,
                   $data['service_id'], $data['appointment_id'] ?? null, $data['source'] ?? 'online']);
    $id = (int)$pdo->lastInsertId();
    if (!empty($data['patient_id'])) {
        notify((int)$data['patient_id'], 'queue', 'Queue Number Issued', "Your queue number for " . fmt_date($date) . " is $number.");
    }
    return ['id' => $id, 'queue_number' => $number];
}

/** How many people are waiting ahead of this entry. */
function queue_position(array $entry): int {
    $q = db()->prepare('SELECT COUNT(*) FROM queue_entries WHERE queue_date=? AND status="waiting" AND sequence_no<?');
    $q->execute([$entry['queue_date'], $entry['sequence_no']]);
    return (int)$q->fetchColumn();
}

function now_serving(string $date): array {
    $q = db()->prepare('SELECT qe.*, s.name AS service_name, COALESCE(u.full_name, qe.walkin_name) AS patient_name
                        FROM queue_entries qe JOIN services s ON s.id=qe.service_id LEFT JOIN users u ON u.id=qe.patient_id
                        WHERE qe.queue_date=? AND qe.status IN ("called","serving") ORDER BY qe.called_at DESC');
    $q->execute([$date]);
    return $q->fetchAll();
}

function queue_list(string $date, ?string $status = null): array {
    $sql = 'SELECT qe.*, s.name AS service_name, COALESCE(u.full_name, qe.walkin_name) AS patient_name, COALESCE(u.phone, qe.walkin_phone) AS patient_phone
            FROM queue_entries qe JOIN services s ON s.id=qe.service_id LEFT JOIN users u ON u.id=qe.patient_id WHERE qe.queue_date=?';
    $params = [$date];
    if ($status) { $sql .= ' AND qe.status=?'; $params[] = $status; }
    $sql .= ' ORDER BY qe.sequence_no';
    $q = db()->prepare($sql); $q->execute($params);
    return $q->fetchAll();
}

function call_next_patient(string $date, ?int $serviceId = null): ?array {
    $pdo = db();
    // Finish any currently serving entries
    $pdo->prepare('UPDATE queue_entries SET status="done", completed_at=NOW() WHERE queue_date=? AND status IN ("called","serving")')->execute([$date]);
    $sql = 'SELECT * FROM queue_entries WHERE queue_date=? AND status="waiting"';
    $params = [$date];
    if ($serviceId) { $sql .= ' AND service_id=?'; $params[] = $serviceId; }
    $sql .= ' ORDER BY sequence_no LIMIT 1';
    $q = $pdo->prepare($sql); $q->execute($params);
    $next = $q->fetch();
    if (!$next) return null;
    set_queue_status((int)$next['id'], 'serving');
    return $next;
}

function set_queue_status(int $id, string $status): void {
    $pdo = db();
    $q = $pdo->prepare('SELECT * FROM queue_entries WHERE id=?'); $q->execute([$id]);
    $entry = $q->fetch();
    if (!$entry) return;
    $extra = '';
    if (in_array($status, ['called', 'serving'])) $extra = ', called_at=NOW()';
    if (in_array($status, ['done', 'skipped', 'cancelled'])) $extra = ', completed_at=NOW()';
    $pdo->prepare("UPDATE queue_entries SET status=? $extra WHERE id=?")->execute([$status, $id]);

    if ($entry['appointment_id']) {
        $apptStatus = match ($status) { 'serving', 'called' => 'in_progress', 'done' => 'completed', 'skipped' => 'no_show', 'cancelled' => 'cancelled', default => null };
        if ($apptStatus) $pdo->prepare('UPDATE appointments SET status=? WHERE id=?')->execute([$apptStatus, $entry['appointment_id']]);
    }
    if ($entry['patient_id']) {
        $msgs = [
            'serving' => ["It's your turn!", "Queue {$entry['queue_number']} is now being served. Please proceed to the consultation room."],
            'called' => ["You're being called", "Queue {$entry['queue_number']} has been called. Please approach the counter."],
            'done' => ['Visit Completed', "Your visit (Queue {$entry['queue_number']}) has been marked as completed. Thank you!"],
            'skipped' => ['Queue Skipped', "Queue {$entry['queue_number']} was skipped because you were not present. Please approach the staff."],
        ];
        if (isset($msgs[$status])) notify((int)$entry['patient_id'], 'queue', ...$msgs[$status]);
    }
}
