<?php
require 'lib.php';
exigeLogin();
$disp = "l.exemplares-(SELECT COUNT(*) FROM emprestimos e WHERE e.livro_id=l.id AND e.data_devolucao IS NULL)";
$q = [
    'autores'    => 'SELECT id, nome t FROM autores ORDER BY nome',
    'editoras'   => 'SELECT id, nome t FROM editoras ORDER BY nome',
    'categorias' => 'SELECT id, nome t FROM categorias ORDER BY nome',
    'leitores'   => 'SELECT id, nome t FROM leitores ORDER BY nome',
    'livros'     => "SELECT l.id, CONCAT(l.titulo,' (',$disp,' disp.)') t FROM livros l ORDER BY l.titulo",
];
$s = $q[$_GET['tipo'] ?? ''] ?? null;
if (!$s) { http_response_code(400); exit; }
foreach (db()->query($s) as $r) echo '<option value="' . $r['id'] . '">' . htmlspecialchars($r['t']) . '</option>';
