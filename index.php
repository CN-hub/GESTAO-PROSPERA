<?php
require __DIR__.'/config.php';
$u = usuarioAtual();
if (!$u) { header('Location: login.php'); exit; }
$itens = [];
foreach (q('SELECT chave,valor,versao FROM dados WHERE uid=?',[$u['id']]) as $r) $itens[$r['chave']] = ['v'=>json_decode($r['valor']),'n'=>(int)$r['versao']];
$gp = ['user'=>$u['nome'],'csrf'=>$_SESSION['csrf'],'itens'=>(object)$itens];
readfile(__DIR__.'/app_1.html');
echo '<script>window.GP='.json_encode($gp, JSON_HEX_TAG|JSON_HEX_AMP).';</script>';
readfile(__DIR__.'/app_2.html');
