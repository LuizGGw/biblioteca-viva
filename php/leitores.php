<?php
require 'lib.php';
crud([
    'tabela' => 'leitores',
    'campos' => ['nome', 'cpf', 'email', 'telefone', 'endereco'],
    'obrig'  => ['nome', 'cpf', 'email', 'telefone', 'endereco'],
    'sql'  => 'SELECT id,nome,cpf,email,telefone FROM leitores ORDER BY nome',
    'cols' => ['Nome' => 'nome', 'CPF' => 'cpf', 'E-mail' => 'email', 'Telefone' => 'telefone'],
    'validar' => function (&$d, $id, $pdo) {
        $d['cpf'] = preg_replace('/\D/', '', $d['cpf']);
        $d['telefone'] = preg_replace('/\D/', '', $d['telefone']);
        if (!cpfValido($d['cpf'])) return 'CPF inválido';
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) return 'E-mail inválido';
        if (!preg_match('/^\d{10,11}$/', $d['telefone'])) return 'Telefone deve ter 10 ou 11 dígitos (com DDD)';
        $s = $pdo->prepare('SELECT COUNT(*) FROM leitores WHERE cpf=? AND id<>?');
        $s->execute([$d['cpf'], $id]);
        if ($s->fetchColumn()) return 'CPF já cadastrado';
    },
]);
