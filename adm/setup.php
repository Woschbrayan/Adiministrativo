<?php

// Cria as tabelas e o primeiro administrador: php setup.php voce@example.com

if (PHP_SAPI !== 'cli') {
    exit;
}
if (!filter_var($argv[1] ?? '', FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Uso: php setup.php voce@example.com\n");
    exit(1);
}

$name = getenv('DB_NAME') ?: 'celke';
$connect = fn (): PDO => new PDO(
    'mysql:host=' . (getenv('DB_HOST') ?: '127.0.0.1') . ';port=' . (getenv('DB_PORT') ?: 3306) . ";dbname=$name;charset=utf8mb4",
    getenv('DB_USER') ?: 'root',
    getenv('DB_PASSWORD') ?: ''
);
$pdo = $connect();
if (!$pdo->query("SHOW TABLES LIKE 'adms_users'")->fetch()) {
    $pdo->exec(file_get_contents(dirname(__DIR__) . '/database.sql'));
    // Uma nova conexão garante que todos os comandos terminaram.
    $pdo = $connect();
    echo "Tabelas criadas em $name.\n";
}

$found = $pdo->prepare('SELECT 1 FROM adms_users WHERE email = ? OR user = ?');
$found->execute([$argv[1], $argv[1]]);
if ($found->fetch()) {
    fwrite(STDERR, "Já existe um usuário com este e-mail.\n");
    exit(1);
}

$password = bin2hex(random_bytes(8));
$pdo->prepare("INSERT INTO adms_users (name, nickname, email, user, password, adms_sits_user_id, created) VALUES ('Administrador', 'Admin', ?, ?, ?, 1, NOW())")
    ->execute([$argv[1], $argv[1], password_hash($password, PASSWORD_DEFAULT)]);
echo "Usuário: {$argv[1]}\nSenha: $password\n";
