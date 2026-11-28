<?php
// Histórico de tudo que entra e sai do estoque, com o saldo antes e depois.
class MovimentacaoDao
{
    const TIPOS = [
        'entrada' => ['Entrada', 'success', 'arrow-down-circle'],
        'saida' => ['Venda', 'danger', 'arrow-up-circle'],
        'perda' => ['Perda', 'danger', 'trash3'],
        'ajuste' => ['Ajuste', 'warning', 'sliders'],
        'transferencia' => ['Transferência', 'info', 'arrow-left-right'],
        'estorno' => ['Estorno', 'purple', 'arrow-counterclockwise'],
    ];

    public static function registrar(array $m)
    {
        return Conexao::inserir('movimentacao', [
            'id_estoque' => $m['id_estoque'] ?? null,
            'id_produto' => $m['id_produto'] ?? null,
            'id_armazenamento' => $m['id_armazenamento'] ?? null,
            'tipo' => $m['tipo'],
            'quantidade' => (int) $m['quantidade'],
            'saldo_anterior' => (int) $m['saldo_anterior'],
            'saldo_atual' => (int) $m['saldo_atual'],
            'id_user' => $m['id_user'] ?? null,
            'id_venda' => $m['id_venda'] ?? null,
            'id_pedido' => $m['id_pedido'] ?? null,
            'observacao' => mb_substr($m['observacao'] ?? '', 0, 255),
            'created_at' => agora(),
        ]);
    }

    public static function listar(array $f = [], $limite = 200)
    {
        $where = [];
        $params = [];
        if (!empty($f['tipo']) && $f['tipo'] !== 'todos') {
            if ($f['tipo'] === 'saidas') {
                $where[] = "m.tipo IN ('saida','perda')";
            } elseif ($f['tipo'] === 'entradas') {
                $where[] = "m.tipo IN ('entrada','estorno')";
            } else {
                $where[] = 'm.tipo = ?';
                $params[] = $f['tipo'];
            }
        }
        if (!empty($f['busca'])) {
            $where[] = '(p.nome LIKE ? OR a.nome LIKE ? OR u.nome LIKE ? OR e.lote LIKE ?)';
            array_push($params, "%{$f['busca']}%", "%{$f['busca']}%", "%{$f['busca']}%", "%{$f['busca']}%");
        }
        if (!empty($f['id_estoque'])) {
            $where[] = 'm.id_estoque = ?';
            $params[] = (int) $f['id_estoque'];
        }
        $sql = 'SELECT m.*, p.nome AS produto, a.nome AS local, u.nome AS usuario, e.lote
            FROM movimentacao m
            LEFT JOIN produto p ON p.id_produto = m.id_produto
            LEFT JOIN armazenamento a ON a.id_armazenamento = m.id_armazenamento
            LEFT JOIN users u ON u.id_user = m.id_user
            LEFT JOIN estoque e ON e.id_estoque = m.id_estoque'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY m.created_at DESC, m.id_movimentacao DESC LIMIT ' . (int) $limite;
        return Conexao::linhas($sql, $params);
    }

    public static function resumo()
    {
        return Conexao::linha("SELECT COUNT(*) AS registros,
            COALESCE(SUM(CASE WHEN tipo IN ('entrada','estorno') THEN quantidade END), 0) AS entraram,
            COALESCE(SUM(CASE WHEN tipo IN ('saida','perda') THEN quantidade END), 0) AS sairam
            FROM movimentacao");
    }
}
