
<?php

$url = parse_url(getenv("DATABASE_URL"));

$host = $url["host"];
$port = $url["port"] ?? 5432;
$dbname = ltrim($url["path"], "/");
$user = rawurldecode($url["user"]);
$password = rawurldecode($url["pass"]);

try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $user,
        $password
    );

    echo "Database Connected Successfully";

} catch (PDOException $e) {
    error_log($e->getMessage());
    echo "Database Connection Failed";
}
?>
