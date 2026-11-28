<?php
// Relatórios: faturamento por dia, indicadores, mais vendidos, formas de
// pagamento, categorias, dinheiro parado por local, reposição e exportação.
class RelatorioDao
{
    public static function periodo($dias)
    {
        $dias = max(1, (int) $dias);
        $inicio = date('Y-m-d', strtotime('-' . ($dias - 1) . ' days'));
        $p = [$inicio];
        $ind = Conexao::linha("SELECT COUNT(*) AS vendas, COALESCE(SUM(total), 0) AS faturamento, COALESCE(SUM(desconto), 0) AS descontos,
            COALESCE(SUM(quantidade_itens), 0) AS itens FROM pedido WHERE status = 'concluido' AND data_pedido >= ?", $p);
        $custo = (float) Conexao::valor("SELECT COALESCE(SUM(v.quantidade * v.custo_unitario), 0) FROM venda v JOIN pedido pe ON pe.id_pedido = v.id_pedido
            WHERE pe.status = 'concluido' AND pe.data_pedido >= ?", $p);
        $economia = (float) Conexao::valor("SELECT COALESCE(SUM(v.quantidade * (pr.preco - v.valor_unitario)), 0) FROM venda v
            JOIN pedido pe ON pe.id_pedido = v.id_pedido JOIN produto pr ON pr.id_produto = v.id_produto
            WHERE pe.status = 'concluido' AND pe.data_pedido >= ? AND v.promocao_pct > 0", $p);
        $ind['custo'] = $custo;
        $ind['lucro'] = arred($ind['faturamento'] - $custo);
        $ind['margem'] = $ind['faturamento'] > 0 ? $ind['lucro'] / $ind['faturamento'] * 100 : 0;
        $ind['ticket'] = $ind['vendas'] > 0 ? $ind['faturamento'] / $ind['vendas'] : 0;
        $ind['economia_promocao'] = arred($economia);
        $ind['cancelados'] = (int) Conexao::valor("SELECT COUNT(*) FROM pedido WHERE status = 'cancelado' AND data_pedido >= ?", $p);

        // Faturamento por dia (inclusive os dias sem venda)
        $porDia = [];
        for ($i = $dias - 1; $i >= 0; $i--) {
            $porDia[date('Y-m-d', strtotime("-$i days"))] = 0;
        }
        foreach (Conexao::linhas("SELECT data_pedido, SUM(total) AS total FROM pedido WHERE status = 'concluido' AND data_pedido >= ? GROUP BY data_pedido", $p) as $l) {
            $porDia[$l['data_pedido']] = (float) $l['total'];
        }

        $maisVendidos = Conexao::linhas("SELECT p.nome, SUM(v.quantidade) AS quantidade, SUM(v.valor_total) AS valor FROM venda v
            JOIN pedido pe ON pe.id_pedido = v.id_pedido JOIN produto p ON p.id_produto = v.id_produto
            WHERE pe.status = 'concluido' AND pe.data_pedido >= ? GROUP BY v.id_produto, p.nome ORDER BY quantidade DESC LIMIT 5", $p);
        $formas = Conexao::linhas("SELECT COALESCE(fp.nome, 'Não informado') AS nome, COUNT(*) AS vendas, SUM(pe.total) AS valor FROM pedido pe
            LEFT JOIN forma_pagamento fp ON fp.id_forma_pagamento = pe.id_forma_pagamento
            WHERE pe.status = 'concluido' AND pe.data_pedido >= ? GROUP BY fp.nome ORDER BY valor DESC", $p);
        $categorias = Conexao::linhas("SELECT COALESCE(c.nome, 'Sem categoria') AS nome, SUM(v.valor_total) AS valor FROM venda v
            JOIN pedido pe ON pe.id_pedido = v.id_pedido JOIN produto p ON p.id_produto = v.id_produto LEFT JOIN categoria c ON c.id_categoria = p.id_categoria
            WHERE pe.status = 'concluido' AND pe.data_pedido >= ? GROUP BY c.nome ORDER BY valor DESC", $p);
        $locais = Conexao::linhas('SELECT a.nome, SUM(e.quantidade) AS unidades, SUM(e.quantidade * p.custo) AS valor FROM estoque e
            JOIN armazenamento a ON a.id_armazenamento = e.id_armazenamento JOIN produto p ON p.id_produto = e.id_produto
            WHERE e.quantidade > 0 GROUP BY a.id_armazenamento, a.nome ORDER BY valor DESC');
        return compact('dias', 'inicio', 'ind', 'porDia', 'maisVendidos', 'formas', 'categorias', 'locais');
    }

    // Lista de compras: produtos abaixo do mínimo, por fornecedor.
    // Sugestão: completar até o dobro do estoque mínimo.
    public static function reposicao()
    {
        $linhas = Conexao::linhas('SELECT * FROM (
                SELECT p.id_produto, p.nome, p.custo, p.estoque_minimo, COALESCE(f.nome, "Sem fornecedor") AS fornecedor, f.telefone,
                    COALESCE(SUM(CASE WHEN e.data_validade IS NULL OR e.data_validade >= CURDATE() THEN e.quantidade END), 0) AS tem
                FROM produto p LEFT JOIN estoque e ON e.id_produto = p.id_produto LEFT JOIN fornecedor f ON f.id_fornecedor = p.id_fornecedor
                GROUP BY p.id_produto, p.nome, p.custo, p.estoque_minimo, f.nome, f.telefone
            ) r WHERE r.tem < r.estoque_minimo ORDER BY r.fornecedor, r.tem / NULLIF(r.estoque_minimo, 0)');
        $grupos = [];
        foreach ($linhas as $l) {
            $l['comprar'] = max(1, 2 * (int) $l['estoque_minimo'] - (int) $l['tem']);
            $l['custo_compra'] = arred($l['comprar'] * $l['custo']);
            $g = &$grupos[$l['fornecedor']];
            $g['telefone'] = $l['telefone'];
            $g['itens'][] = $l;
            $g['total'] = ($g['total'] ?? 0) + $l['custo_compra'];
            unset($g);
        }
        return $grupos;
    }

    // Dados para Excel (CSV) e PDF
    public static function exportacao($tipo, $dias)
    {
        $r = self::periodo($dias);
        $periodoTxt = 'De ' . dataBR($r['inicio']) . ' a ' . dataBR(hojeISO());
        if ($tipo === 'validades') {
            $linhas = array_map(fn($l) => [$l['produto'], $l['armazenamento'], $l['lote'] ?: '—', dataBR($l['data_validade']), $l['dias'],
                $l['faixa']['rotulo'], $l['quantidade'], numero($l['valor_custo'], 2), $l['promocao_pct']], ValidadeDao::lotes());
            return ['titulo' => 'Relatório de validades', 'subtitulo' => 'Posição em ' . dataBR(hojeISO()), 'arquivo' => 'validades', 'secoes' => [
                ['titulo' => 'Lotes por vencimento', 'colunas' => ['Produto', 'Local', 'Lote', 'Validade', 'Dias', 'Situação', 'Qtd', 'Custo total (R$)', 'Promoção (%)'], 'linhas' => $linhas],
            ]];
        }
        $i = $r['ind'];
        $indicadores = [
            ['Faturamento', numero($i['faturamento'], 2)], ['Custo das mercadorias', numero($i['custo'], 2)], ['Lucro bruto', numero($i['lucro'], 2)],
            ['Margem', numero($i['margem'], 1) . '%'], ['Vendas', $i['vendas']], ['Itens vendidos', $i['itens']], ['Ticket médio', numero($i['ticket'], 2)],
            ['Descontos dados', numero($i['descontos'], 2)], ['Promoção de validade', numero($i['economia_promocao'], 2)], ['Vendas canceladas', $i['cancelados']],
        ];
        if ($tipo === 'resumo') {
            return ['titulo' => 'Resumo gerencial', 'subtitulo' => $periodoTxt, 'arquivo' => 'resumo', 'secoes' => [
                ['titulo' => 'Indicadores', 'colunas' => ['Indicador', 'Valor'], 'linhas' => $indicadores],
                ['titulo' => 'Mais vendidos', 'colunas' => ['Produto', 'Quantidade', 'Valor (R$)'], 'linhas' => array_map(fn($m) => [$m['nome'], $m['quantidade'], numero($m['valor'], 2)], $r['maisVendidos'])],
                ['titulo' => 'Vendas por categoria', 'colunas' => ['Categoria', 'Valor (R$)'], 'linhas' => array_map(fn($c) => [$c['nome'], numero($c['valor'], 2)], $r['categorias'])],
                ['titulo' => 'Dinheiro parado por local (custo)', 'colunas' => ['Local', 'Unidades', 'Valor (R$)'], 'linhas' => array_map(fn($l) => [$l['nome'], $l['unidades'], numero($l['valor'], 2)], $r['locais'])],
            ]];
        }
        // Vendas (para o contador)
        $pedidos = Conexao::linhas("SELECT pe.*, fp.nome AS forma, u.nome AS usuario FROM pedido pe
            LEFT JOIN forma_pagamento fp ON fp.id_forma_pagamento = pe.id_forma_pagamento LEFT JOIN users u ON u.id_user = pe.id_user
            WHERE pe.data_pedido >= ? ORDER BY pe.created_at", [$r['inicio']]);
        return ['titulo' => 'Relatório de vendas', 'subtitulo' => $periodoTxt, 'arquivo' => 'vendas', 'secoes' => [
            ['titulo' => 'Pedidos', 'colunas' => ['Pedido', 'Data e hora', 'Vendedor', 'Pagamento', 'Itens', 'Subtotal (R$)', 'Desconto (R$)', 'Total (R$)', 'Situação'],
                'linhas' => array_map(fn($p) => ['#' . $p['id_pedido'], dataHoraBR($p['created_at']), $p['usuario'] ?? '—', $p['forma'] ?? '—', $p['quantidade_itens'],
                    numero($p['subtotal'], 2), numero($p['desconto'], 2), numero($p['total'], 2), $p['status'] === 'cancelado' ? 'Cancelado' : 'Concluído'], $pedidos)],
            ['titulo' => 'Total por dia', 'colunas' => ['Data', 'Total (R$)'], 'linhas' => array_map(fn($d, $v) => [dataBR($d), numero($v, 2)], array_keys($r['porDia']), $r['porDia'])],
            ['titulo' => 'Total por forma de pagamento', 'colunas' => ['Forma', 'Vendas', 'Total (R$)'], 'linhas' => array_map(fn($f) => [$f['nome'], $f['vendas'], numero($f['valor'], 2)], $r['formas'])],
            ['titulo' => 'Totais', 'colunas' => ['Indicador', 'Valor'], 'linhas' => $indicadores],
        ]];
    }
}
