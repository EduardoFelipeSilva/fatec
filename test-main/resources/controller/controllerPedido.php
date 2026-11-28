<?php
// Caixa: confere o carrinho (prévia), fecha a venda e cancela pedidos.
require_once '../lib/app.php';
$usuario = exigirLogin();
verificarCsrf();

$acao = $_POST['acao'] ?? '';
if ($acao === 'Calcular' || $acao === 'Finalizar') {
    $dados = json_decode($_POST['dados'] ?? '{}', true) ?: [];
    try {
        if ($acao === 'Calcular') {
            $c = PedidoDao::calcular($dados['itens'] ?? [], $dados['desconto'] ?? 0, $usuario);
            responderJson(['ok' => true, 'bruto' => $c['bruto'], 'economia' => $c['economia'], 'subtotal' => $c['subtotal'], 'desconto' => $c['desconto'], 'total' => $c['total'],
                'linhas' => array_map(fn($l) => ['id' => (int) $l['produto']['id_produto'], 'valor' => $l['valor'], 'cheio' => $l['cheio'], 'economia' => $l['economia']], $c['linhas'])]);
        }
        $id = PedidoDao::finalizar($dados, $usuario);
        responderJson(['ok' => true, 'id' => $id]);
    } catch (Exception $e) {
        responderJson(['ok' => false, 'erro' => $e->getMessage()], 422);
    }
}
if ($acao === 'Cancelar') {
    try {
        PedidoDao::cancelar((int) $_POST['id'], $_POST['motivo'] ?? '', $usuario);
        flash('ok', 'Venda cancelada. Os itens voltaram para o estoque.');
    } catch (Exception $e) {
        flash('erro', $e->getMessage());
    }
    voltar('../views/vendas.php');
}
redirecionar('../views/vendas.php');
