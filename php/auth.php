<?php
require 'lib.php';
$a = $_REQUEST['acao'] ?? 'login';
if ($a == 'sair') { session_destroy(); json(['ok' => true]); }
if ($a == 'sessao') { exigeLogin(); json(['ok' => true, 'nome' => $_SESSION['nome'], 'perfil' => $_SESSION['perfil']]); }
/* Registra a tentativa de login na tabela historico (sucesso = true/false) */
function registrarHistorico($usuario, $sucesso) {
    try {
        db()->prepare("INSERT INTO historico (acao, usuario, sucesso, data) VALUES ('login', ?, ?, NOW())")
            ->execute([substr($usuario, 0, 100), $sucesso ? 1 : 0]);
    } catch (Throwable $e) { /* falha ao registrar o historico nao deve impedir a resposta */ }
}
$login = post('login');
try {
    if ($login === '' || ($_POST['senha'] ?? '') === '') {
        registrarHistorico($login, false);
        json(['ok' => false, 'msg' => 'Informe login e senha']);
    }
    $s = db()->prepare('SELECT * FROM usuarios WHERE login=?');
    $s->execute([$login]);
    $u = $s->fetch();
    if (!$u || !password_verify($_POST['senha'], $u['senha'])) {
        registrarHistorico($login, false);
        json(['ok' => false, 'msg' => 'Login ou senha inválidos']);
    }
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = $u['id'];
    $_SESSION['nome'] = $u['nome'];
    $_SESSION['perfil'] = $u['perfil'];
    registrarHistorico($login, true);
    json(['ok' => true]);
} catch (PDOException $e) {                      // erro no banco durante o login
    registrarHistorico($login, false);
    json(['ok' => false, 'msg' => 'Erro ao realizar o login'], 500);
}
