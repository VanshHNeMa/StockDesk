<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$name=trim($argv[1]??''); $email=trim($argv[2]??''); $password=getenv('STOCK_ADMIN_PASSWORD') ?: '';
if ($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<6) {
    fwrite(STDERR,"Usage: set STOCK_ADMIN_PASSWORD to a 6+ character password, then run: php setup/create_admin.php \"Full Name\" admin@example.com\n"); exit(2);
}
$count=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
if ($count>0) { fwrite(STDERR,"An administrator already exists. Sign in and use User Management.\n"); exit(3); }
$stmt=$pdo->prepare("INSERT INTO users(full_name,email,password_hash,role,status) VALUES(?,?,?,'admin','active')");
$stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
fwrite(STDOUT,"Administrator account created. Remove STOCK_ADMIN_PASSWORD from your environment and sign in.\n");
