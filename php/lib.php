<?php
session_start();
require_once __DIR__ . '/config.php';

function json($d, $c = 200) {
    http_response_code($c);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}
function exigeLogin() {
    if (empty($_SESSION['usuario_id'])) json(['ok' => false, 'msg' => 'Sessão expirada'], 401);
}
function post($k) { return trim($_POST[$k] ?? ''); }
function dataValida($d) { $x = DateTime::createFromFormat('Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }
function cpfValido($c) {
    if (strlen($c) != 11 || preg_match('/^(\d)\1{10}$/', $c)) return false;
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $i = 0; $i < $t; $i++) $d += $c[$i] * (($t + 1) - $i);
        if ($c[$t] != ((10 * $d) % 11) % 10) return false;
    }
    return true;
}
/* CRUD genérico: recebe a configuração da entidade e responde às ações do JS */
function crud($c) {
    exigeLogin();
    $pdo = db();
    $a = $_REQUEST['acao'] ?? 'listar';
    $id = (int)($_REQUEST['id'] ?? 0);
    $t = $c['tabela'];
    try {
        if ($a == 'listar') {                      // responde com um trecho de HTML (tabela)
            $h = '<table class="tab"><thead><tr>';
            foreach ($c['cols'] as $r => $k) $h .= '<th>' . $r . '</th>';
            $h .= '<th>Ações</th></tr></thead><tbody>';
            foreach ($pdo->query($c['sql']) as $r) {
                $h .= '<tr>';
                foreach ($c['cols'] as $k) $h .= '<td>' . htmlspecialchars((string)$r[$k]) . '</td>';
                $ex = isset($c['extra']) ? $c['extra']($r) : '';
                $h .= '<td><button data-editar="' . $r['id'] . '">Editar</button> ' . $ex .
                      '<button class="perigo" data-excluir="' . $r['id'] . '">Excluir</button></td></tr>';
            }
            echo $h . '</tbody></table>';
            exit;
        }
        if ($a == 'obter') {
            $s = $pdo->prepare("SELECT * FROM $t WHERE id=?");
            $s->execute([$id]);
            $r = $s->fetch() ?: [];
            foreach ($c['ocultar'] ?? [] as $k) unset($r[$k]);
            json($r);
        }
        if ($a == 'salvar') {
            $d = [];
            foreach ($c['campos'] as $k) $d[$k] = post($k);
            foreach ($c['obrig'] as $k) if ($d[$k] === '') json(['ok' => false, 'msg' => "Preencha o campo obrigatório: $k"]);
            foreach ($d as $k => $v) if ($v === '') $d[$k] = null;
            if (isset($c['validar']) && ($e = $c['validar']($d, $id, $pdo))) json(['ok' => false, 'msg' => $e]);
            if ($id) {
                $set = implode(',', array_map(fn($k) => "$k=:$k", array_keys($d)));
                $d['id'] = $id;
                $pdo->prepare("UPDATE $t SET $set WHERE id=:id")->execute($d);
            } else {
                $pdo->prepare("INSERT INTO $t (" . implode(',', array_keys($d)) . ") VALUES (:" . implode(',:', array_keys($d)) . ")")->execute($d);
            }
            json(['ok' => true, 'msg' => 'Registro salvo com sucesso']);
        }
        if ($a == 'excluir') {
            if (isset($c['excluir']) && ($e = $c['excluir']($id, $pdo))) json(['ok' => false, 'msg' => $e]);
            $pdo->prepare("DELETE FROM $t WHERE id=?")->execute([$id]);
            json(['ok' => true, 'msg' => 'Registro excluído']);
        }
        json(['ok' => false, 'msg' => 'Ação inválida'], 400);
    } catch (PDOException $e) {
        json(['ok' => false, 'msg' => $e->getCode() == 23000 ? 'Registro duplicado ou vinculado a outros dados' : 'Falha ao acessar o banco de dados']);
    }
}
