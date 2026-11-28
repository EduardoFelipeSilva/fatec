<?php
// Números da tela Início.
class DashboardDao
{
    public static function resumo()
    {
        $estoque = Conexao::linha('SELECT COALESCE(SUM(e.quantidade * p.custo), 0) AS valor, COALESCE(SUM(e.quantidade), 0) AS itens,
            COUNT(DISTINCT CASE WHEN e.quantidade > 0 THEN e.id_armazenamento END) AS locais
            FROM estoque e JOIN produto p ON p.id_produto = e.id_produto');
        $hoje = Conexao::linha("SELECT COUNT(*) AS pedidos, COALESCE(SUM(total), 0) AS faturamento, COALESCE(SUM(quantidade_itens), 0) AS itens
            FROM pedido WHERE status = 'concluido' AND data_pedido = CURDATE()");
        $baixo = ProdutoDao::listar(['baixo' => 1, 'ordem' => 'estoque']);
        $vencendo = array_slice(array_filter(ValidadeDao::lotes(), fn($l) => $l['dias'] <= LIMITE_AMARELO), 0, 6);
        return [
            'estoque' => $estoque,
            'hoje' => $hoje,
            'produtos' => ProdutoDao::contar(),
            'baixo' => array_slice($baixo, 0, 5),
            'total_baixo' => count($baixo),
            'vencendo' => $vencendo,
            'ultimos' => array_slice(PedidoDao::listar(['status' => 'concluido']), 0, 4),
        ];
    }
}
