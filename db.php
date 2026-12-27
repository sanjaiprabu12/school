<?php
// Render PostgreSQL connection and safe, repeatable schema initialization.
$databaseUrl = getenv('DATABASE_URL');
if (!$databaseUrl) throw new RuntimeException('DATABASE_URL is not configured.');
$parts = parse_url($databaseUrl);
if ($parts === false || empty($parts['host']) || empty($parts['user']) || !array_key_exists('pass', $parts) || empty($parts['path'])) {
    throw new RuntimeException('DATABASE_URL is invalid.');
}
$host = $parts['host']; $port = $parts['port'] ?? 5432;
$dbname = rawurldecode(ltrim($parts['path'], '/'));
$user = rawurldecode($parts['user']); $password = rawurldecode($parts['pass']);
$db = new PDO("pgsql:host={$host};port={$port};dbname={$dbname};sslmode=require", $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);
$pdo = $db;
$schema = [
    "CREATE TABLE IF NOT EXISTS fee_plans (id BIGSERIAL PRIMARY KEY, name VARCHAR(50) NOT NULL UNIQUE, amount NUMERIC(10,2) NOT NULL)",
    "CREATE TABLE IF NOT EXISTS admissions (id BIGSERIAL PRIMARY KEY, parent_name VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL, phone VARCHAR(20) NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'new', created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS students (id BIGSERIAL PRIMARY KEY, student_code VARCHAR(20) NOT NULL UNIQUE, full_name VARCHAR(100) NOT NULL, email VARCHAR(150) UNIQUE, password_hash VARCHAR(255) NOT NULL, plan_id BIGINT NOT NULL REFERENCES fee_plans(id))",
    "CREATE TABLE IF NOT EXISTS payments (id BIGSERIAL PRIMARY KEY, student_id BIGINT NOT NULL REFERENCES students(id), amount NUMERIC(10,2) NOT NULL, term VARCHAR(20) NOT NULL, utr_number VARCHAR(30) UNIQUE, status VARCHAR(20) NOT NULL DEFAULT 'pending', paid_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP)"
];
foreach ($schema as $statement) $db->exec($statement);
$db->exec("INSERT INTO fee_plans (name, amount) VALUES ('Primary School', 15000), ('Middle School', 22500), ('High School', 30000) ON CONFLICT (name) DO NOTHING");
