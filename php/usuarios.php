<?php
require 'lib.php';
exigeLogin();
if ($_SESSION['perfil'] != 'admin') json(['ok' => false, 'msg' => 'Apenas administradores gerenciam usuários'], 403);
crud([
    'tabela' => 'usuarios',
    'campos' => ['nome', 'email', 'login', 'senha', 'perfil'],
    'obrig'  => ['nome', 'email', 'login', 'perfil'],
    'ocultar' => ['senha'],
    'sql'  => 'SELECT id,nome,email,login,perfil FROM usuarios ORDER BY nome',
    'cols' => ['Nome' => 'nome', 'E-mail' => 'email', 'Login' => 'login', 'Perfil' => 'perfil'],
    'validar' => function (&$d, $id, $pdo) {
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) return 'E-mail inválido';
        if (!preg_match('/^[a-z0-9._]{4,20}$/i', $d['login'])) return 'Login deve ter de 4 a 20 caracteres (letras, números, ponto ou _)';
        if (!in_array($d['perfil'], ['admin', 'bibliotecario'])) return 'Perfil inválido';
        if ($d['senha'] === null) {
            if (!$id) return 'Informe a senha';
            unset($d['senha']);                       // edição sem nova senha: mantém a atual
        } elseif (strlen($d['senha']) < 6) return 'A senha deve ter ao menos 6 caracteres';
        else $d['senha'] = password_hash($d['senha'], PASSWORD_DEFAULT);
        $s = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE login=? AND id<>?');
        $s->execute([$d['login'], $id]);
        if ($s->fetchColumn()) return 'Este login já está em uso';
    },
    'excluir' => fn($id) => $id == $_SESSION['usuario_id'] ? 'Você não pode excluir o próprio usuário' : null,
]);
