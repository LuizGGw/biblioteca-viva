<?php
require 'lib.php';
exigeLogin();
if (($_POST['acao'] ?? '') == 'devolver') {          // lógica extra: devolução com cálculo de multa (R$ 1,50/dia)
    $id = (int)($_POST['id'] ?? 0);
    $s = db()->prepare('SELECT data_prevista FROM emprestimos WHERE id=? AND data_devolucao IS NULL');
    $s->execute([$id]);
    $prev = $s->fetchColumn();
    if (!$prev) json(['ok' => false, 'msg' => 'Empréstimo não encontrado ou já devolvido']);
    $dias = max(0, (int)((strtotime(date('Y-m-d')) - strtotime($prev)) / 86400));
    $multa = $dias * 1.5;
    db()->prepare('UPDATE emprestimos SET data_devolucao=?, multa=? WHERE id=?')->execute([date('Y-m-d'), $multa, $id]);
    json(['ok' => true, 'msg' => $dias ? "Devolvido com $dias dia(s) de atraso. Multa: R$ " . number_format($multa, 2, ',', '.') : 'Livro devolvido no prazo']);
}
crud([
    'tabela' => 'emprestimos',
    'campos' => ['leitor_id', 'livro_id', 'data_emprestimo', 'data_prevista', 'observacao'],
    'obrig'  => ['leitor_id', 'livro_id', 'data_emprestimo', 'data_prevista'],
    'sql'  => "SELECT e.id,r.nome leitor,l.titulo livro,DATE_FORMAT(e.data_emprestimo,'%d/%m/%Y') saida,DATE_FORMAT(e.data_prevista,'%d/%m/%Y') prevista,
               IFNULL(DATE_FORMAT(e.data_devolucao,'%d/%m/%Y'),'Em aberto') situacao,CONCAT('R$ ',FORMAT(e.multa,2,'de_DE')) multa
               FROM emprestimos e JOIN leitores r ON r.id=e.leitor_id JOIN livros l ON l.id=e.livro_id ORDER BY e.id DESC",
    'cols' => ['Leitor' => 'leitor', 'Livro' => 'livro', 'Saída' => 'saida', 'Previsão' => 'prevista', 'Devolução' => 'situacao', 'Multa' => 'multa'],
    'extra' => fn($r) => $r['situacao'] == 'Em aberto' ? '<button class="ok-btn" data-devolver="' . $r['id'] . '">Devolver</button> ' : '',
    'validar' => function (&$d, $id, $pdo) {
        if (!dataValida($d['data_emprestimo']) || !dataValida($d['data_prevista'])) return 'Datas inválidas';
        if ($d['data_prevista'] < $d['data_emprestimo']) return 'A data prevista não pode ser anterior ao empréstimo';
        if ((strtotime($d['data_prevista']) - strtotime($d['data_emprestimo'])) / 86400 > 30) return 'O prazo máximo de empréstimo é 30 dias';
        if ($id) {
            $s = $pdo->prepare('SELECT data_devolucao FROM emprestimos WHERE id=?');
            $s->execute([$id]);
            if ($s->fetchColumn()) return 'Empréstimo já devolvido não pode ser alterado';
        }
        $s = $pdo->prepare('SELECT COUNT(*) FROM emprestimos WHERE leitor_id=? AND data_devolucao IS NULL AND id<>?');
        $s->execute([$d['leitor_id'], $id]);
        if ($s->fetchColumn() >= 3) return 'O leitor já possui 3 empréstimos em aberto';
        $s = $pdo->prepare('SELECT l.exemplares-(SELECT COUNT(*) FROM emprestimos e WHERE e.livro_id=l.id AND e.data_devolucao IS NULL AND e.id<>?) FROM livros l WHERE l.id=?');
        $s->execute([$id, $d['livro_id']]);
        if ($s->fetchColumn() < 1) return 'Não há exemplares disponíveis deste livro';
    },
]);
