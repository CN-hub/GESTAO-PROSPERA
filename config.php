<?php
declare(strict_types=1);
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]);
session_start();
header('Cache-Control: no-store');
$db = new PDO('sqlite:'.__DIR__.'/dados/gestao.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA busy_timeout=5000');
$db->exec('CREATE TABLE IF NOT EXISTS usuarios(id INTEGER PRIMARY KEY, nome TEXT, login TEXT UNIQUE, hash TEXT);
CREATE TABLE IF NOT EXISTS dados(uid INTEGER, chave TEXT, valor TEXT, versao INTEGER, PRIMARY KEY(uid,chave));
CREATE TABLE IF NOT EXISTS falhas(ip TEXT, quando INTEGER)');
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

function q(string $sql, array $p=[]): PDOStatement { global $db; $s=$db->prepare($sql); $s->execute($p); return $s; }
function chaveLogin(string $n): string { $n=trim($n); return function_exists('mb_strtolower') ? mb_strtolower($n) : strtolower($n); }
function criarUsuario(string $nome, string $senha): array {
    $nome=trim($nome);
    if (strlen($nome)<3) return ['ok'=>false,'msg'=>'O usuário precisa ter ao menos 3 caracteres.'];
    if (strlen($senha)<6) return ['ok'=>false,'msg'=>'A senha precisa ter ao menos 6 caracteres.'];
    try { q('INSERT INTO usuarios(nome,login,hash) VALUES(?,?,?)',[$nome,chaveLogin($nome),password_hash($senha,PASSWORD_DEFAULT)]); }
    catch (PDOException $e) { return ['ok'=>false,'msg'=>'Esse usuário já existe.']; }
    return ['ok'=>true];
}
function usuarioAtual(): ?array {
    return isset($_SESSION['uid']) ? (q('SELECT * FROM usuarios WHERE id=?',[$_SESSION['uid']])->fetch(PDO::FETCH_ASSOC) ?: null) : null;
}
