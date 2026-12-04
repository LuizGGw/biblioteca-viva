<?php
require 'lib.php';
$emp = '(SELECT COUNT(*) FROM emprestimos e WHERE e.livro_id=l.id AND e.data_devolucao IS NULL)';
crud([
    'tabela' => 'livros',
    'campos' => ['titulo', 'isbn', 'autor_id', 'editora_id', 'categoria_id', 'ano', 'exemplares'],
    'obrig'  => ['titulo', 'isbn', 'autor_id', 'editora_id', 'categoria_id', 'ano', 'exemplares'],
    'sql'  => "SELECT l.id,l.titulo,l.isbn,a.nome autor,c.nome categoria,l.ano,CONCAT(l.exemplares-$emp,' de ',l.exemplares) estoque
               FROM livros l JOIN autores a ON a.id=l.autor_id JOIN categorias c ON c.id=l.categoria_id ORDER BY l.titulo",
    'cols' => ['Título' => 'titulo', 'ISBN' => 'isbn', 'Autor' => 'autor', 'Categoria' => 'categoria', 'Ano' => 'ano', 'Disponíveis' => 'estoque'],
    'validar' => function (&$d, $id, $pdo) {
        $d['isbn'] = preg_replace('/[\s-]/', '', $d['isbn']);
        if (!preg_match('/^(\d{10}|\d{13})$/', $d['isbn'])) return 'ISBN deve ter 10 ou 13 dígitos';
        if (!ctype_digit($d['ano']) || $d['ano'] < 1000 || $d['ano'] > date('Y')) return 'Ano de publicação inválido';
        if (!ctype_digit($d['exemplares']) || $d['exemplares'] < 1) return 'Informe ao menos 1 exemplar';
        $s = $pdo->prepare('SELECT COUNT(*) FROM livros WHERE isbn=? AND id<>?');
        $s->execute([$d['isbn'], $id]);
        if ($s->fetchColumn()) return 'Já existe um livro com este ISBN';
        if ($id) {                                    // não permitir menos exemplares que os emprestados
            $s = $pdo->prepare('SELECT COUNT(*) FROM emprestimos WHERE livro_id=? AND data_devolucao IS NULL');
            $s->execute([$id]);
            if ($d['exemplares'] < $s->fetchColumn()) return 'Há mais exemplares emprestados do que o total informado';
        }
    },
]);
