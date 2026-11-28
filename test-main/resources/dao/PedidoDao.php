<?php
// Pedidos do caixa (PDV). Um pedido junta os itens de uma venda: cada parte
// de lote vira uma linha em "venda" e uma saída em "movimentacao".
//
// Regras de negócio (as mesmas do app):
// - forma de pagamento obrigatória; em dinheiro, o valor recebido precisa
//   cobrir o total e o troco é calculado;
// - a baixa sai primeiro do lote que vence antes (FEFO); lote vencido não vende;
// - lote perto de vencer sai com a promoção automática, nunca abaixo do custo;
// - desconto de até 10% para operador e até 50% para administrador;
// - vender abaixo do custo e cancelar venda só com administrador (o estoque volta).
class PedidoDao
{
    const LIMITE_DESCONTO = ['operador' => 0.10, 'admin' => 0.50];

    // Lotes que podem ser vendidos, em ordem FEFO, com o preço de cada um
    public static function lotesVendaveis($idProduto, $cfg = null, $travar = false)
    {
        $cfg = $cfg ?? ConfiguracaoDao::get();
        $p = Conexao::linha('SELECT * FROM produto WHERE id_produto = ?', [$idProduto]);
        if (!$p) {
            return [];
        }
        $lotes = Conexao::linhas(
            'SELECT * FROM estoque WHERE id_produto = ? AND quantidade > 0 AND (data_validade IS NULL OR data_validade >= CURDATE())
             ORDER BY data_validade IS NULL, data_validade ASC, id_estoque ASC' . ($travar ? ' FOR UPDATE' : ''),
            [$idProduto]
        );
        foreach ($lotes as &$l) {
            $l['dias'] = diasAte($l['data_validade']);
            $l['promocao_pct'] = percentualPromocao($l['dias'], $cfg);
            $l['preco_unitario'] = precoPromocional($p['preco'], $p['custo'], $l['promocao_pct']);
        }
        return $lotes;
    }

    // Produtos para a tela Vender, com estoque vendável e a promoção do próximo lote
    public static function vitrine()
    {
        $cfg = ConfiguracaoDao::get();
        $produtos = Conexao::linhas('SELECT p.id_produto, p.nome, p.preco, p.custo, p.codigo_barras, p.id_categoria, c.nome AS categoria, t.nome AS tipo
            FROM produto p LEFT JOIN categoria c ON c.id_categoria = p.id_categoria LEFT JOIN tipo t ON t.id_tipo = p.id_tipo ORDER BY p.nome');
        $lotes = Conexao::linhas('SELECT id_estoque, id_produto, quantidade, data_validade FROM estoque WHERE quantidade > 0
            ORDER BY data_validade IS NULL, data_validade ASC, id_estoque ASC');
        $porProduto = [];
        foreach ($lotes as $l) {
            $porProduto[$l['id_produto']][] = $l;
        }
        $saida = [];
        foreach ($produtos as $p) {
            $vendaveis = [];
            $vencidos = 0;
            foreach ($porProduto[$p['id_produto']] ?? [] as $l) {
                $dias = diasAte($l['data_validade']);
                if ($dias !== null && $dias < 0) {
                    $vencidos += (int) $l['quantidade'];
                    continue;
                }
                $pct = percentualPromocao($dias, $cfg);
                $vendaveis[] = [
                    'id_estoque' => (int) $l['id_estoque'],
                    'quantidade' => (int) $l['quantidade'],
                    'preco_unitario' => precoPromocional($p['preco'], $p['custo'], $pct),
                    'promocao_pct' => $pct,
                ];
            }
            $primeiro = $vendaveis[0] ?? null;
            $saida[] = [
                'id' => (int) $p['id_produto'],
                'nome' => $p['nome'],
                'preco' => (float) $p['preco'],
                'categoria' => $p['categoria'] ?? 'Sem categoria',
                'id_categoria' => (int) $p['id_categoria'],
                'tipo' => $p['tipo'],
                'codigo' => $p['codigo_barras'],
                'estoque' => array_sum(array_column($vendaveis, 'quantidade')),
                'vencidos' => $vencidos,
                'lotes' => $vendaveis,
                'promocao_pct' => $primeiro ? $primeiro['promocao_pct'] : 0,
                'preco_promocional' => $primeiro ? $primeiro['preco_unitario'] : (float) $p['preco'],
                'qtd_promocao' => array_sum(array_map(fn($l) => $l['promocao_pct'] ? $l['quantidade'] : 0, $vendaveis)),
            ];
        }
        // Quem tem estoque aparece primeiro
        usort($saida, fn($a, $b) => ($b['estoque'] > 0) <=> ($a['estoque'] > 0) ?: strcasecmp($a['nome'], $b['nome']));
        return $saida;
    }

    // Distribui a quantidade pelos lotes (já em ordem FEFO)
    private static function dividir(array $lotes, $quantidade)
    {
        $falta = $quantidade;
        $partes = [];
        foreach ($lotes as $l) {
            if ($falta <= 0) {
                break;
            }
            $tira = min($falta, (int) $l['quantidade']);
            if ($tira > 0) {
                $partes[] = ['lote' => $l, 'quantidade' => $tira, 'unitario' => $l['preco_unitario'], 'valor' => arred($tira * $l['preco_unitario'])];
                $falta -= $tira;
            }
        }
        return [$partes, $falta];
    }

    // Confere o carrinho e calcula os valores. $itens = [[id_produto, quantidade], ...]
    public static function calcular(array $itens, $desconto, $usuario, $travar = false)
    {
        if (!$itens) {
            throw new Exception('O carrinho está vazio.');
        }
        $cfg = ConfiguracaoDao::get();
        $linhas = [];
        $bruto = $subtotal = $custo = 0;
        foreach ($itens as $it) {
            $idProduto = (int) ($it['id_produto'] ?? 0);
            $qtd = (int) ($it['quantidade'] ?? 0);
            if ($qtd <= 0) {
                continue;
            }
            $p = Conexao::linha('SELECT * FROM produto WHERE id_produto = ?', [$idProduto]);
            if (!$p) {
                throw new Exception('Produto não encontrado.');
            }
            [$partes, $falta] = self::dividir(self::lotesVendaveis($idProduto, $cfg, $travar), $qtd);
            if ($falta > 0) {
                $tem = $qtd - $falta;
                throw new Exception("Estoque insuficiente de {$p['nome']}: só há $tem unidade(s) dentro da validade.");
            }
            $valor = arred(array_sum(array_column($partes, 'valor')));
            $cheio = arred($qtd * $p['preco']);
            $linhas[] = ['produto' => $p, 'quantidade' => $qtd, 'partes' => $partes, 'valor' => $valor, 'cheio' => $cheio, 'economia' => arred($cheio - $valor)];
            $bruto += $cheio;
            $subtotal += $valor;
            $custo += $qtd * (float) $p['custo'];
        }
        if (!$linhas) {
            throw new Exception('O carrinho está vazio.');
        }
        $subtotal = arred($subtotal);
        $desc = arred(lerNumero($desconto) ?? 0);
        if ($desc < 0) {
            throw new Exception('O desconto não pode ser negativo.');
        }
        if ($desc > $subtotal) {
            throw new Exception('O desconto não pode ser maior que o subtotal.');
        }
        $admin = ehAdmin($usuario);
        $limite = $admin ? self::LIMITE_DESCONTO['admin'] : self::LIMITE_DESCONTO['operador'];
        if ($desc > arred($subtotal * $limite) + 0.001) {
            throw new Exception($admin ? 'O desconto máximo é de 50%.' : 'O desconto máximo do operador é de 10%. Peça ao administrador.');
        }
        $total = arred($subtotal - $desc);
        if ($desc > 0 && $total < arred($custo) && !$admin) {
            throw new Exception('Com esse desconto a venda fica abaixo do custo. Só o administrador pode autorizar.');
        }
        return [
            'linhas' => $linhas, 'bruto' => arred($bruto), 'economia' => arred($bruto - $subtotal),
            'subtotal' => $subtotal, 'desconto' => $desc, 'total' => $total, 'custo' => arred($custo), 'lucro' => arred($total - $custo),
        ];
    }

    // Período (turno) pelo horário atual, procurando nomes como "08h às 10h"
    private static function periodoAtual()
    {
        $hora = (int) date('H');
        foreach (Conexao::linhas('SELECT * FROM periodo') as $p) {
            if (preg_match('/(\d{1,2})h\D+(\d{1,2})h/u', $p['nome'], $m)) {
                $ini = (int) $m[1];
                $fim = (int) $m[2] ?: 24;
                if ($hora >= $ini && $hora < $fim) {
                    return (int) $p['id_periodo'];
                }
            }
        }
        return null;
    }

    public static function finalizar(array $d, $usuario)
    {
        $forma = Conexao::linha('SELECT * FROM forma_pagamento WHERE id_forma_pagamento = ?', [(int) ($d['id_forma_pagamento'] ?? 0)]);
        if (!$forma) {
            throw new Exception('Escolha a forma de pagamento.');
        }
        return Conexao::transacao(function () use ($d, $usuario, $forma) {
            $calc = self::calcular($d['itens'] ?? [], $d['desconto'] ?? 0, $usuario, true);
            $recebido = null;
            $troco = 0;
            if (normalizar($forma['nome']) === 'dinheiro') {
                $recebido = lerNumero($d['valor_recebido'] ?? '');
                if ($recebido === null) {
                    throw new Exception('Informe o valor recebido em dinheiro.');
                }
                if ($recebido + 0.001 < $calc['total']) {
                    throw new Exception('O valor recebido é menor que o total da venda.');
                }
                $troco = arred($recebido - $calc['total']);
            }
            $idPeriodo = self::periodoAtual();
            $idPedido = Conexao::inserir('pedido', [
                'data_pedido' => hojeISO(), 'created_at' => agora(), 'id_user' => $usuario['id_user'],
                'id_forma_pagamento' => $forma['id_forma_pagamento'], 'id_periodo' => $idPeriodo,
                'subtotal' => $calc['subtotal'], 'desconto' => $calc['desconto'], 'total' => $calc['total'],
                'valor_recebido' => $recebido, 'troco' => $troco,
                'quantidade_itens' => array_sum(array_column($calc['linhas'], 'quantidade')),
                'status' => 'concluido', 'observacao' => mb_substr(trim($d['observacao'] ?? ''), 0, 255),
            ]);
            foreach ($calc['linhas'] as $linha) {
                $p = $linha['produto'];
                foreach ($linha['partes'] as $parte) {
                    $l = $parte['lote'];
                    $antes = (int) $l['quantidade'];
                    $depois = $antes - $parte['quantidade'];
                    Conexao::atualizar('estoque', 'id_estoque', $l['id_estoque'], ['quantidade' => $depois, 'updated_at' => agora()]);
                    $idVenda = Conexao::inserir('venda', [
                        'id_estoque' => $l['id_estoque'], 'id_produto' => $p['id_produto'], 'id_armazenamento' => $l['id_armazenamento'],
                        'id_periodo' => $idPeriodo, 'quantidade' => $parte['quantidade'], 'data_venda' => hojeISO(),
                        'valor_unitario' => $parte['unitario'], 'custo_unitario' => $p['custo'], 'valor_total' => $parte['valor'],
                        'id_forma_pagamento' => $forma['id_forma_pagamento'], 'id_user' => $usuario['id_user'],
                        'id_pedido' => $idPedido, 'cancelada' => 0, 'promocao_pct' => $l['promocao_pct'],
                    ]);
                    MovimentacaoDao::registrar([
                        'id_estoque' => $l['id_estoque'], 'id_produto' => $p['id_produto'], 'id_armazenamento' => $l['id_armazenamento'],
                        'tipo' => 'saida', 'quantidade' => $parte['quantidade'], 'saldo_anterior' => $antes, 'saldo_atual' => $depois,
                        'id_user' => $usuario['id_user'], 'id_venda' => $idVenda, 'id_pedido' => $idPedido, 'observacao' => "Pedido #$idPedido",
                    ]);
                }
            }
            return $idPedido;
        });
    }

    public static function listar(array $f = [])
    {
        $where = [];
        $params = [];
        if (!empty($f['status']) && in_array($f['status'], ['concluido', 'cancelado'], true)) {
            $where[] = 'pe.status = ?';
            $params[] = $f['status'];
        }
        if (!empty($f['dias'])) {
            $where[] = 'pe.data_pedido >= DATE_SUB(CURDATE(), INTERVAL ? DAY)';
            $params[] = (int) $f['dias'] - 1;
        }
        if (!empty($f['busca'])) {
            $where[] = '(pe.id_pedido = ? OR u.nome LIKE ? OR fp.nome LIKE ? OR EXISTS (SELECT 1 FROM venda v JOIN produto p ON p.id_produto = v.id_produto WHERE v.id_pedido = pe.id_pedido AND p.nome LIKE ?))';
            array_push($params, (int) $f['busca'], "%{$f['busca']}%", "%{$f['busca']}%", "%{$f['busca']}%");
        }
        $ordem = ['recentes' => 'pe.created_at DESC', 'valor' => 'pe.total DESC', 'itens' => 'pe.quantidade_itens DESC'][$f['ordem'] ?? 'recentes'] ?? 'pe.created_at DESC';
        $pedidos = Conexao::linhas('SELECT pe.*, u.nome AS usuario, fp.nome AS forma, pr.nome AS periodo
            FROM pedido pe LEFT JOIN users u ON u.id_user = pe.id_user
            LEFT JOIN forma_pagamento fp ON fp.id_forma_pagamento = pe.id_forma_pagamento
            LEFT JOIN periodo pr ON pr.id_periodo = pe.id_periodo'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY $ordem LIMIT 300", $params);
        if (!$pedidos) {
            return [];
        }
        // Resumo dos itens de cada pedido ("Coca-Cola 2L ×2, Banana Prata ×3")
        $ids = implode(',', array_map('intval', array_column($pedidos, 'id_pedido')));
        $itens = [];
        foreach (Conexao::linhas("SELECT v.id_pedido, p.nome, SUM(v.quantidade) AS qtd FROM venda v JOIN produto p ON p.id_produto = v.id_produto
            WHERE v.id_pedido IN ($ids) GROUP BY v.id_pedido, v.id_produto, p.nome") as $i) {
            $itens[$i['id_pedido']][] = $i['nome'] . ' ×' . $i['qtd'];
        }
        foreach ($pedidos as &$pe) {
            $pe['resumo_itens'] = implode(', ', $itens[$pe['id_pedido']] ?? []);
        }
        return $pedidos;
    }

    public static function buscar($id)
    {
        $pe = Conexao::linha('SELECT pe.*, u.nome AS usuario, fp.nome AS forma, pr.nome AS periodo, c.nome AS cancelado_por_nome
            FROM pedido pe LEFT JOIN users u ON u.id_user = pe.id_user
            LEFT JOIN forma_pagamento fp ON fp.id_forma_pagamento = pe.id_forma_pagamento
            LEFT JOIN periodo pr ON pr.id_periodo = pe.id_periodo
            LEFT JOIN users c ON c.id_user = pe.cancelado_por WHERE pe.id_pedido = ?', [$id]);
        if (!$pe) {
            return null;
        }
        $pe['itens'] = Conexao::linhas('SELECT v.id_produto, p.nome, p.preco AS preco_cheio, SUM(v.quantidade) AS quantidade,
                SUM(v.valor_total) AS valor, MAX(v.promocao_pct) AS promocao_pct, SUM(v.quantidade * v.custo_unitario) AS custo
            FROM venda v JOIN produto p ON p.id_produto = v.id_produto WHERE v.id_pedido = ?
            GROUP BY v.id_produto, p.nome, p.preco ORDER BY MIN(v.id_venda)', [$id]);
        $bruto = 0;
        foreach ($pe['itens'] as &$i) {
            // Preço cheio da época = maior unitário vendido sem promoção, ou o atual
            $cheio = Conexao::valor('SELECT MAX(valor_unitario) FROM venda WHERE id_pedido = ? AND id_produto = ? AND promocao_pct = 0', [$id, $i['id_produto']]);
            $i['unitario_cheio'] = $cheio !== null ? (float) $cheio : (float) $i['preco_cheio'];
            $i['valor_cheio'] = $i['promocao_pct'] ? arred($i['quantidade'] * $i['unitario_cheio']) : (float) $i['valor'];
            $i['economia'] = arred($i['valor_cheio'] - $i['valor']);
            $bruto += $i['valor_cheio'];
        }
        $pe['bruto'] = arred($bruto);
        $pe['economia_promocao'] = arred($bruto - (float) $pe['subtotal']);
        return $pe;
    }

    public static function cancelar($id, $motivo, $usuario)
    {
        if (!ehAdmin($usuario)) {
            throw new Exception('Apenas o administrador pode cancelar vendas.');
        }
        $motivo = trim((string) $motivo);
        if ($motivo === '') {
            throw new Exception('Escreva o motivo do cancelamento.');
        }
        Conexao::transacao(function () use ($id, $motivo, $usuario) {
            $pe = Conexao::linha('SELECT * FROM pedido WHERE id_pedido = ? FOR UPDATE', [$id]);
            if (!$pe) {
                throw new Exception('Pedido não encontrado.');
            }
            if ($pe['status'] === 'cancelado') {
                throw new Exception('Esse pedido já foi cancelado.');
            }
            foreach (Conexao::linhas('SELECT * FROM venda WHERE id_pedido = ? AND cancelada = 0', [$id]) as $v) {
                $l = Conexao::linha('SELECT * FROM estoque WHERE id_estoque = ? FOR UPDATE', [$v['id_estoque']]);
                $antes = (int) ($l['quantidade'] ?? 0);
                Conexao::atualizar('estoque', 'id_estoque', $v['id_estoque'], ['quantidade' => $antes + (int) $v['quantidade'], 'updated_at' => agora()]);
                Conexao::atualizar('venda', 'id_venda', $v['id_venda'], ['cancelada' => 1]);
                MovimentacaoDao::registrar([
                    'id_estoque' => $v['id_estoque'], 'id_produto' => $v['id_produto'], 'id_armazenamento' => $v['id_armazenamento'],
                    'tipo' => 'estorno', 'quantidade' => $v['quantidade'], 'saldo_anterior' => $antes, 'saldo_atual' => $antes + (int) $v['quantidade'],
                    'id_user' => $usuario['id_user'], 'id_venda' => $v['id_venda'], 'id_pedido' => $id, 'observacao' => "Cancelamento do pedido #$id",
                ]);
            }
            Conexao::atualizar('pedido', 'id_pedido', $id, [
                'status' => 'cancelado', 'cancelado_em' => agora(), 'cancelado_por' => $usuario['id_user'], 'motivo_cancelamento' => mb_substr($motivo, 0, 255),
            ]);
        });
    }

    public static function resumo($f = [])
    {
        return Conexao::linha("SELECT
            COUNT(CASE WHEN status = 'concluido' THEN 1 END) AS vendas,
            COALESCE(SUM(CASE WHEN status = 'concluido' THEN total END), 0) AS faturamento,
            COALESCE(SUM(CASE WHEN status = 'concluido' THEN quantidade_itens END), 0) AS itens,
            COALESCE(SUM(CASE WHEN status = 'concluido' AND data_pedido = CURDATE() THEN total END), 0) AS hoje,
            COUNT(CASE WHEN status = 'concluido' AND data_pedido = CURDATE() THEN 1 END) AS pedidos_hoje,
            COUNT(CASE WHEN status = 'cancelado' THEN 1 END) AS cancelados
            FROM pedido") + [
            'lucro' => (float) Conexao::valor("SELECT COALESCE(SUM(pe.total), 0) - COALESCE((SELECT SUM(v.quantidade * v.custo_unitario) FROM venda v JOIN pedido p2 ON p2.id_pedido = v.id_pedido WHERE p2.status = 'concluido'), 0) FROM pedido pe WHERE pe.status = 'concluido'"),
        ];
    }
}
