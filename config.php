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

// Cada backup é um arquivo em dados/backups/<id do usuário>/
function pastaBackup(int $uid): string {
    $p=__DIR__.'/dados/backups/'.$uid;
    if (!is_dir($p) && !mkdir($p,0700,true) && !is_dir($p)) throw new RuntimeException('Sem permissão para criar a pasta de backups.');
    return $p;
}
function gravarBackups(int $uid, string $usuario, array $lista): void {
    $p=pastaBackup($uid); $manter=[];
    foreach ($lista as $b) {
        $id=(int)($b->id??0); if (!$id) continue;
        $tipo=preg_replace('/[^a-z-]/','',(string)($b->tipo??'auto'));
        $f=$p.'/'.date('Y-m-d_H-i-s',intdiv($id,1000))."_{$tipo}_{$id}.json";
        $manter[]=$f;
        if (is_file($f)) continue;
        $j=json_encode(['app'=>'gestao-prospera','usuario'=>$usuario]+(array)$b, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
        if (file_put_contents($f,$j,LOCK_EX)===false) throw new RuntimeException('Não foi possível gravar o backup.');
    }
    // remove os excluídos na tela e os que passaram do limite de 24
    foreach (array_diff(glob($p.'/*.json')?:[],$manter) as $velho) unlink($velho);
}
function lerBackups(int $uid): array {
    $l=[];
    foreach (glob(pastaBackup($uid).'/*.json')?:[] as $f) { $b=json_decode((string)file_get_contents($f)); if (isset($b->id,$b->data)) $l[]=$b; }
    usort($l,fn($a,$b)=>$b->id<=>$a->id);
    return $l;
}
