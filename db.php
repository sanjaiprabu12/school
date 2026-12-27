<?php
// Shared PostgreSQL connection for the Render-hosted school website.
$databaseUrl = getenv("DATABASE_URL");

if (!$databaseUrl) {
    error_log("DATABASE_URL is not configured.");
    http_response_code(500);
    exit("Database configuration is missing.");
}

$parts = parse_url($databaseUrl);

if (
    $parts === false ||
    empty($parts["host"]) ||
    empty($parts["user"]) ||
    !array_key_exists("pass", $parts) ||
    empty($parts["path"])
) {
    error_log("DATABASE_URL is invalid.");
    http_response_code(500);
    exit("Database configuration is invalid.");
}

$host = $parts["host"];
$port = $parts["port"] ?? 5432;
$dbname = rawurldecode(ltrim($parts["path"], "/"));
$user = rawurldecode($parts["user"]);
$password = rawurldecode($parts["pass"]);

try {
    $pdo = new PDO(
        "pgsql:host={$host};port={$port};dbname={$dbname}",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    error_log("PostgreSQL connection failed: " . $e->getMessage());
    http_response_code(500);
    exit("Database connection failed.");
}
