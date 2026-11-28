<?php
// As vendas agora são feitas pelo caixa (PedidoDao). Cada item do pedido
// continua gravado na tabela "venda", como no sistema original.
class VendaDao
{
    public static function totalVendidoHoje()
    {
        return (int) Conexao::valor('SELECT COALESCE(SUM(quantidade), 0) FROM venda WHERE cancelada = 0 AND data_venda = CURDATE()');
    }
}
