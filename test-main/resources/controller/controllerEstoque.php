<?php
// Entrada, saída (perda/avaria), ajuste, transferência e baixa de vencidos.
require_once '../lib/app.php';
$usuario = exigirLogin();
verificarCsrf();

$acao = $_POST['acao'] ?? '';
$id = (int) ($_POST['id'] ?? 0);
try {
    switch ($acao) {
        case 'Salvar': // nova entrada (cadastroEstoque.php)
        case 'Entrada': // entrada rápida pelo cartão do estoque
            if ($acao === 'Entrada') {
                $l = EstoqueDao::buscar($id);
                if (!$l) {
                    throw new Exception('Lote não encontrado.');
                }
                $_POST['idProduto'] = $l['id_produto'];
                $_POST['idArmazenamento'] = $l['id_armazenamento'];
                $_POST['validade'] = $_POST['validade'] ?? $l['data_validade'];
                $_POST['lote'] = $_POST['lote'] ?? $l['lote'];
            }
            $idLote = EstoqueDao::entrada((int) $_POST['idProduto'], (int) $_POST['idArmazenamento'], $_POST['quantidade'] ?? 0,
                $_POST['validade'] ?? '', $_POST['lote'] ?? '', $usuario, trim($_POST['observacao'] ?? ''));
            $l = EstoqueDao::buscar($idLote);
            flash('ok', "Entrada registrada: +{$_POST['quantidade']} de {$l['produto']}" . ($l['data_validade'] ? ' (validade ' . dataBR($l['data_validade']) . ')' : '') . '.');
            break;
        case 'Saida':
            EstoqueDao::saida($id, $_POST['quantidade'] ?? 0, $_POST['motivo'] ?? '', $usuario, trim($_POST['observacao'] ?? ''));
            flash('ok', 'Saída registrada no histórico.');
            break;
        case 'Ajustar':
            EstoqueDao::ajustar($id, $_POST['quantidade'] ?? '', $usuario, trim($_POST['observacao'] ?? ''));
            flash('ok', 'Quantidade ajustada.');
            break;
        case 'Transferir':
            EstoqueDao::transferir($id, (int) ($_POST['destino'] ?? 0), $_POST['quantidade'] ?? 0, $usuario);
            flash('ok', 'Transferência feita.');
            break;
        case 'BaixaVencido':
            EstoqueDao::baixarVencido($id, $usuario);
            flash('ok', 'Baixa registrada como perda por vencimento.');
            break;
        case 'Delete':
            EstoqueDao::excluir($id);
            flash('ok', 'Lote excluído.');
            break;
    }
} catch (Exception $e) {
    flash('erro', $e->getMessage());
    if ($acao === 'Salvar') {
        $_SESSION['form_estoque'] = $_POST;
        redirecionar('../views/cadastroEstoque.php');
    }
}
voltar('../views/estoque.php');
