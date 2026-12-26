<?php
require __DIR__.'/config.php';
header('Content-Type: application/json');
function sai(array $d, int $c=200): never { http_response_code($c); echo json_encode($d); exit; }
$u = usuarioAtual();
if (!$u) sai(['ok'=>false,'msg'=>'Sessão expirada. Entre novamente.'],401);
if ($_SERVER['REQUEST_METHOD']!=='POST' || !hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF']??'')) sai(['ok'=>false,'msg'=>'Requisição inválida.'],403);
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$admin = (int)$u['id']===(int)q('SELECT MIN(id) FROM usuarios')->fetchColumn();
switch ($_GET['acao']??'') {
  case 'salvar':
    $k=(string)($in['chave']??''); $l=chaveLogin($u['nome']);
    if (!in_array($k,["data:$l","bk:$l"],true)) sai(['ok'=>false,'msg'=>'Chave inválida.'],400);
    $v=(int)($in['versao']??0);
    $atual=(int)q('SELECT versao FROM dados WHERE uid=? AND chave=?',[$u['id'],$k])->fetchColumn();
    if ($atual!==$v) sai(['ok'=>false,'msg'=>'Dados alterados em outra aba ou aparelho.'],409);
    $valor=json_encode($in['valor']??null);
    if ($k==="bk:$l") {  // backups vão para arquivos; o banco guarda só a versão
        try { gravarBackups((int)$u['id'],$u['nome'],(array)(json_decode(file_get_contents('php://input'))->valor??[])); }
        catch (RuntimeException $e) { sai(['ok'=>false,'msg'=>$e->getMessage()],500); }
        $valor='null';
    }
    q('INSERT OR REPLACE INTO dados VALUES(?,?,?,?)',[$u['id'],$k,$valor,$v+1]);
    sai(['ok'=>true,'versao'=>$v+1]);
  case 'usuarios':
    sai(['ok'=>true,'lista'=>$admin ? q('SELECT nome FROM usuarios ORDER BY id')->fetchAll(PDO::FETCH_COLUMN) : [$u['nome']]]);
  case 'criar':
    if (!$admin) sai(['ok'=>false,'msg'=>'Só o administrador cria usuários.']);
    sai(criarUsuario((string)($in['u']??''),(string)($in['p']??'')));
  case 'senha':
    $a=(string)($in['atual']??''); $n=(string)($in['nova']??'');
    if (!password_verify($a,$u['hash'])) sai(['ok'=>false,'msg'=>'A senha atual está incorreta.']);
    if (strlen($n)<6 || $n===$a) sai(['ok'=>false,'msg'=>'Use uma senha diferente, com 6 caracteres ou mais.']);
    q('UPDATE usuarios SET hash=? WHERE id=?',[password_hash($n,PASSWORD_DEFAULT),$u['id']]);
    sai(['ok'=>true]);
  case 'sair':
    session_destroy(); sai(['ok'=>true]);
  default: sai(['ok'=>false,'msg'=>'Ação desconhecida.'],404);
}
