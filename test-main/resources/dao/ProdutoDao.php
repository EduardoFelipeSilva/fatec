<?php
// Produtos: catálogo com preço, custo, lucro (coluna calculada no MySQL),
// código de barras, estoque mínimo, fornecedor e validade padrão.
class ProdutoDao
{
    const ORDENS = [
        'recentes' => 'p.id_produto DESC',
        'nome' => 'p.nome ASC',
        'preco' => 'p.preco DESC',
        'margem' => '(p.preco - p.custo) / NULLIF(p.preco, 0) DESC',
        'estoque' => 'estoque_total ASC',
    ];

    private static function base()
    {
        return "SELECT p.*, c.nome AS categoria, t.nome AS tipo, m.nome AS marca, f.nome AS fornecedor,
                COALESCE(SUM(e.quantidade), 0) AS estoque_total,
                COALESCE(SUM(CASE WHEN e.data_validade IS NULL OR e.data_validade >= CURDATE() THEN e.quantidade ELSE 0 END), 0) AS estoque_vendavel,
                MIN(CASE WHEN e.quantidade > 0 THEN e.data_validade END) AS proxima_validade,
                COUNT(CASE WHEN e.quantidade > 0 THEN 1 END) AS lotes
            FROM produto p
            LEFT JOIN categoria c ON c.id_categoria = p.id_categoria
            LEFT JOIN tipo t ON t.id_tipo = p.id_tipo
            LEFT JOIN marca m ON m.id_marca = p.id_marca
            LEFT JOIN fornecedor f ON f.id_fornecedor = p.id_fornecedor
            LEFT JOIN estoque e ON e.id_produto = p.id_produto";
    }

    public static function listar(array $f = [])
    {
        $where = [];
        $params = [];
        if (!empty($f['busca'])) {
            $where[] = '(p.nome LIKE ? OR p.codigo_barras = ? OR c.nome LIKE ? OR m.nome LIKE ?)';
            array_push($params, "%{$f['busca']}%", $f['busca'], "%{$f['busca']}%", "%{$f['busca']}%");
        }
        if (!empty($f['categoria'])) {
            $where[] = 'p.id_categoria = ?';
            $params[] = (int) $f['categoria'];
        }
        if (!empty($f['pereciveis'])) {
            $where[] = 'p.validade_dias IS NOT NULL';
        }
        $sql = self::base() . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' GROUP BY p.id_produto';
        if (!empty($f['baixo'])) {
            $sql .= ' HAVING estoque_total < p.estoque_minimo';
        }
        $sql .= ' ORDER BY ' . (self::ORDENS[$f['ordem'] ?? 'recentes'] ?? self::ORDENS['recentes']);
        return Conexao::linhas($sql, $params);
    }

    public static function buscar($id)
    {
        return Conexao::linha(self::base() . ' WHERE p.id_produto = ? GROUP BY p.id_produto', [$id]);
    }

    public static function contar()
    {
        return (int) Conexao::valor('SELECT COUNT(*) FROM produto');
    }

    public static function opcoesSelect()
    {
        return Conexao::linhas('SELECT id_produto, nome, preco, custo, validade_dias FROM produto ORDER BY nome');
    }

    public static function salvar(array $d, $id = null)
    {
        $nome = trim($d['nome'] ?? '');
        $preco = lerNumero($d['preco'] ?? '');
        $custo = lerNumero($d['custo'] ?? '');
        $codigo = trim($d['codigo_barras'] ?? '');
        $minimo = trim((string) ($d['estoque_minimo'] ?? '30'));
        $validade = trim((string) ($d['validade_dias'] ?? ''));

        if ($nome === '') {
            throw new Exception('Digite o nome do produto.');
        }
        if (mb_strlen($nome) > 100) {
            throw new Exception('O nome pode ter no máximo 100 caracteres.');
        }
        if ($preco === null || $preco <= 0) {
            throw new Exception('Digite um preço de venda maior que zero.');
        }
        if ($custo === null || $custo < 0) {
            throw new Exception('Digite o custo do produto (pode ser zero).');
        }
        if ($custo > $preco) {
            throw new Exception('O custo não pode ser maior que o preço de venda.');
        }
        if ($minimo === '' || !ctype_digit($minimo)) {
            throw new Exception('O estoque mínimo deve ser um número inteiro (0 ou mais).');
        }
        if ($validade !== '' && (!ctype_digit($validade) || (int) $validade < 1 || (int) $validade > 3650)) {
            throw new Exception('A validade padrão deve ser um número de dias entre 1 e 3650, ou vazia se o produto não vence.');
        }
        if ($codigo !== '') {
            $repetido = Conexao::valor('SELECT nome FROM produto WHERE codigo_barras = ? AND id_produto <> ?', [$codigo, $id ?? 0]);
            if ($repetido) {
                throw new Exception("Esse código de barras já é do produto \"$repetido\".");
            }
        }
        foreach (['id_categoria' => 'categoria', 'id_tipo' => 'tipo'] as $campo => $rotulo) {
            if (empty($d[$campo])) {
                throw new Exception("Escolha o $rotulo do produto.");
            }
        }

        $dados = [
            'nome' => $nome,
            'preco' => round($preco, 2),
            'custo' => round($custo, 2),
            'descricao' => mb_substr(trim($d['descricao'] ?? ''), 0, 300),
            'id_categoria' => (int) $d['id_categoria'],
            'id_tipo' => (int) $d['id_tipo'],
            'id_marca' => !empty($d['id_marca']) ? (int) $d['id_marca'] : null,
            'id_fornecedor' => !empty($d['id_fornecedor']) ? (int) $d['id_fornecedor'] : null,
            'codigo_barras' => $codigo === '' ? null : $codigo,
            'estoque_minimo' => (int) $minimo,
            'validade_dias' => $validade === '' ? null : (int) $validade,
            'updated_at' => agora(),
        ];
        if ($id) {
            Conexao::atualizar('produto', 'id_produto', $id, $dados);
            return (int) $id;
        }
        return Conexao::inserir('produto', $dados + ['id_status' => STATUS_ATIVO, 'created_at' => agora()]);
    }

    // Não exclui produto com estoque ou com vendas (histórico)
    public static function excluir($id)
    {
        $estoque = (int) Conexao::valor('SELECT COALESCE(SUM(quantidade), 0) FROM estoque WHERE id_produto = ?', [$id]);
        if ($estoque > 0) {
            throw new Exception("Não é possível excluir: o produto ainda tem $estoque unidade(s) em estoque.");
        }
        $vendas = (int) Conexao::valor('SELECT COUNT(*) FROM venda WHERE id_produto = ?', [$id]);
        if ($vendas > 0) {
            throw new Exception('Não é possível excluir: o produto tem vendas registradas. Ele fica no histórico.');
        }
        Conexao::transacao(function () use ($id) {
            Conexao::executar('DELETE FROM estoque WHERE id_produto = ? AND quantidade = 0', [$id]);
            Conexao::executar('DELETE FROM produto WHERE id_produto = ?', [$id]);
        });
    }
}
