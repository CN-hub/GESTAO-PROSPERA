<?php
require __DIR__.'/config.php';
$novo = !q('SELECT COUNT(*) FROM usuarios')->fetchColumn();
$erro = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $u=(string)($_POST['u']??''); $p=(string)($_POST['p']??''); $ip=$_SERVER['REMOTE_ADDR']??'';
    q('DELETE FROM falhas WHERE quando<?',[time()-900]);
    if (!hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))) $erro='Sessão expirada. Tente de novo.';
    elseif (q('SELECT COUNT(*) FROM falhas WHERE ip=?',[$ip])->fetchColumn()>=8) $erro='Muitas tentativas. Aguarde 15 minutos.';
    elseif ($novo && $p!==(string)($_POST['p2']??'')) $erro='As senhas não conferem.';
    else {
        if ($novo) { $r=criarUsuario($u,$p); if(!$r['ok']) $erro=$r['msg']; }
        if (!$erro) {
            $row=q('SELECT * FROM usuarios WHERE login=?',[chaveLogin($u)])->fetch(PDO::FETCH_ASSOC);
            if ($row && password_verify($p,$row['hash'])) { session_regenerate_id(true); $_SESSION['uid']=$row['id']; header('Location: index.php'); exit; }
            q('INSERT INTO falhas VALUES(?,?)',[$ip,time()]); $erro='Usuário ou senha inválidos.';
        }
    }
}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Entrar — Gestão Próspera</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#1c1136;color:#f4f0ff;font:16px system-ui,sans-serif}
form{width:min(360px,88vw);display:grid;gap:14px}h1{margin:0;font-size:28px}p{margin:0;color:#a99ec8}label{display:grid;gap:5px;font-size:14px}
input,button{font:inherit;padding:13px;border-radius:8px;border:1px solid #3d2d66;background:#0f0820;color:inherit}button{background:#7c3aed;border:0;font-weight:700;cursor:pointer}.e{color:#fb7185}</style><style>
.tema{display:grid;place-items:center;width:38px;height:38px;padding:0;border:0;border-radius:50%;background:transparent;color:inherit;cursor:pointer}
.tema:hover{background:rgba(139,92,246,.18)}
.tema svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.tema .lua,[data-theme=light] .tema .sol{display:none}[data-theme=light] .tema .lua{display:block}
#tl{position:fixed;top:12px;right:12px;z-index:60}body:has(.shell) #tl{display:none}body:not(:has(.shell)) .zap{display:none}
.zap{position:fixed;right:16px;bottom:16px;z-index:34;display:flex;align-items:center;gap:8px;padding:10px 14px;border-radius:12px;background:#fff;color:#1e1537;border:1px solid #e3dbf5;box-shadow:0 4px 16px rgba(0,0,0,.2);font:600 13px system-ui,sans-serif;text-decoration:none}
.zap svg{width:20px;height:20px;fill:none;stroke:#128c4a;stroke-width:1.8;stroke-linejoin:round}
@media (max-width:860px){body:has(.bottom-nav) .zap{bottom:68px}}@media print{.zap,#tl{display:none}}
</style><style>[data-theme=light] body{background:#f5f4f9;color:#1e1537}[data-theme=light] p{color:#65597f}[data-theme=light] input{background:#fff;border-color:#d6ccef}button.tema{background:transparent}[data-theme=light] button.tema{color:#1e1537}</style><script>document.documentElement.dataset.theme=localStorage.getItem('gp:tema')||'dark'</script></head>
<body><form method="post"><h1>📈 Gestão Próspera</h1><p><?= $novo?'Primeiro acesso: crie o usuário administrador.':'Entre para acessar seu controle financeiro.' ?></p>
<input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
<label>Usuário<input name="u" required autocomplete="username"></label>
<label>Senha<input name="p" type="password" required></label>
<?php if($novo): ?><label>Repita a senha<input name="p2" type="password" required></label><?php endif ?>
<div class="e" role="alert"><?= htmlspecialchars($erro) ?></div><button><?= $novo?'Criar acesso':'Entrar' ?></button></form><button type="button" class="tema" id="tl" aria-label="Alternar tema claro/escuro" title="Alternar tema" onclick="const d=document.documentElement,t=d.dataset.theme==='light'?'dark':'light';d.dataset.theme=t;localStorage.setItem('gp:tema',t)"><svg class="sol" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5L19 19M5 19l1.5-1.5M17.5 6.5L19 5"/></svg><svg class="lua" viewBox="0 0 24 24"><path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z"/></svg></button></body></html>
