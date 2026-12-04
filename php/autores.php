<?php
require 'lib.php';
crud([
    'tabela' => 'autores',
    'campos' => ['nome', 'nacionalidade', 'data_nascimento', 'email', 'biografia'],
    'obrig'  => ['nome', 'nacionalidade'],
    'sql'  => "SELECT id,nome,nacionalidade,IFNULL(DATE_FORMAT(data_nascimento,'%d/%m/%Y'),'-') nasc,IFNULL(email,'-') email FROM autores ORDER BY nome",
    'cols' => ['Nome' => 'nome', 'Nacionalidade' => 'nacionalidade', 'Nascimento' => 'nasc', 'E-mail' => 'email'],
    'validar' => function (&$d, $id, $pdo) {
        if (strlen($d["nome"]) < 3) return 'O nome deve ter ao menos 3 caracteres';
        if ($d['data_nascimento'] !== null && (!dataValida($d['data_nascimento']) || $d['data_nascimento'] > date('Y-m-d')))
            return 'Data de nascimento inválida ou futura';
        if ($d['email'] !== null && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) return 'E-mail inválido';
    },
]);
