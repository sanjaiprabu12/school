<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function reply($ok, $msg) {
    echo json_encode(['ok' => $ok, 'message' => $msg], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function field($key) { return trim((string)($_POST[$key] ?? '')); }
function runQuery($sql, $args = []) {
    global $db;
    $statement = $db->prepare($sql);
    $statement->execute($args);
    return $statement;
}
try {
    require __DIR__ . '/db.php';
    $action = field('action');
    if ($action === 'admission') {
        $parent = field('parent_name'); $email = field('email'); $phone = field('phone');
        if ($parent === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '') reply(false, 'Please fill all fields correctly.');
        runQuery('INSERT INTO admissions (parent_name, email, phone) VALUES (?, ?, ?)', [$parent, $email, $phone]);
        reply(true, 'Admission request saved.');
    }
    if ($action === 'login') {
        $login = field('user');
        $student = runQuery('SELECT * FROM students WHERE student_code = ? OR email = ? LIMIT 1', [$login, $login])->fetch();
        if (!$student || !password_verify((string)($_POST['password'] ?? ''), $student['password_hash'])) reply(false, 'Wrong ID or password.');
        reply(true, 'Welcome, ' . $student['full_name']);
    }
    if ($action === 'payment') {
        $utr = field('utr');
        if (!preg_match('/^\\d{12}$/', $utr)) reply(false, 'UTR must be 12 digits.');
        $student = runQuery('SELECT s.id, p.name, p.amount FROM students s JOIN fee_plans p ON p.id = s.plan_id WHERE s.student_code = ?', [field('student_code')])->fetch();
        if (!$student) reply(false, 'Student ID not found.');
        if ($student['name'] !== field('plan')) reply(false, 'This student is in ' . $student['name'] . '. Choose that fee.');
        runQuery('INSERT INTO payments (student_id, amount, term, utr_number) VALUES (?, ?, ?, ?)', [$student['id'], $student['amount'], date('Y-m'), $utr]);
        reply(true, 'Payment reference saved. The school will verify it.');
    }
    reply(false, 'Unknown request.');
} catch (Throwable $error) {
    error_log('School API error: ' . $error->getMessage());
    if ($error instanceof PDOException && $error->getCode() === '23505') reply(false, 'This record was already submitted.');
    reply(false, 'The server could not process this request. Please try again.');
}
