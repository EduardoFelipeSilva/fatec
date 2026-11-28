<?php
// Estoque por produto, local e lote (com validade).
//
// Regras:
// - entrada de perecível já vem com a validade padrão do produto (pode mudar);
// - validade diferente no mesmo local vira outro lote;
// - validade já vencida é recusada; não sai mais do que existe;
// - toda entrada, saída, ajuste e transferência grava uma movimentação.
class EstoqueDao
{
    const ORDENS = [
        'recentes' => 'e.id_estoque DESC',
        'produto' => 'p.nome ASC, e.data_validade ASC',
        'local' => 'a.nome ASC, p.nome ASC',
        'validade' => 'e.data_validade IS NULL, e.data_validade ASC',
        'quantidade' => 'e.quantidade ASC',
    ];

    private static function base()
    {
        return 'SELECT e.*, p.nome AS produto, p.preco, p.custo, p.estoque_minimo, p.validade_dias, p.codigo_barras,
                a.nome AS armazenamento, a.local AS setor, a.capacidade,
                (SELECT COALESCE(SUM(x.quantidade), 0) FROM estoque x WHERE x.id_armazenamento = e.id_armazenamento) AS ocupacao,
                (SELECT COALESCE(SUM(y.quantidade), 0) FROM estoque y WHERE y.id_produto = e.id_produto) AS total_produto
            FROM estoque e
            JOIN produto p ON p.id_produto = e.id_produto
            JOIN armazenamento a ON a.id_armazenamento = e.id_armazenamento';
    }

    // Acrescenta dias, faixa de validade e se está abaixo do mínimo
    private static function enriquecer(array $l)
    {
        $l['dias'] = diasAte($l['data_validade']);
        $l['faixa'] = $l['quantidade'] > 0 ? faixaPorDias($l['dias']) : null;
        $l['baixo'] = (int) $l['total_produto'] < (int) $l['estoque_minimo'];
        return $l;
    }

    public static function listar(array $f = [])
    {
        $where = [];
        $params = [];
        if (!empty($f['busca'])) {
            $where[] = '(p.nome LIKE ? OR a.nome LIKE ? OR e.lote LIKE ? OR p.codigo_barras = ?)';
            array_push($params, "%{$f['busca']}%", "%{$f['busca']}%", "%{$f['busca']}%", $f['busca']);
        }
        if (empty($f['zerados'])) {
            $where[] = 'e.quantidade > 0';
        }
        if (($f['filtro'] ?? '') === 'validade') {
            $where[] = 'e.data_validade IS NOT NULL AND e.data_validade <= DATE_ADD(CURDATE(), INTERVAL ' . LIMITE_AMARELO . ' DAY)';
        }
        if (!empty($f['local'])) {
            $where[] = 'e.id_armazenamento = ?';
            $params[] = (int) $f['local'];
        }
        $sql = self::base() . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY ' . (self::ORDENS[$f['ordem'] ?? 'recentes'] ?? self::ORDENS['recentes']);
        $linhas = array_map([self::class, 'enriquecer'], Conexao::linhas($sql, $params));
        if (($f['filtro'] ?? '') === 'baixo') {
            $linhas = array_values(array_filter($linhas, fn($l) => $l['baixo']));
        }
        return $linhas;
    }

    public static function buscar($id)
    {
        $l = Conexao::linha(self::base() . ' WHERE e.id_estoque = ?', [$id]);
        return $l ? self::enriquecer($l) : null;
    }

    // Lote do produto no local com a mesma validade (ou sem validade)
    public static function buscarLote($idProduto, $idArm, $validade)
    {
        return Conexao::linha(
            'SELECT * FROM estoque WHERE id_produto = ? AND id_armazenamento = ? AND data_validade <=> ? ORDER BY quantidade DESC LIMIT 1',
            [$idProduto, $idArm, $validade ?: null]
        );
    }

    public static function contagens()
    {
        $todos = self::listar();
        return [
            'todos' => count($todos),
            'baixo' => count(array_filter($todos, fn($l) => $l['baixo'])),
            'validade' => count(array_filter($todos, fn($l) => $l['dias'] !== null && $l['dias'] <= LIMITE_AMARELO)),
        ];
    }

    public static function locais()
    {
        return Conexao::linhas('SELECT a.*, COALESCE(SUM(e.quantidade), 0) AS ocupacao
            FROM armazenamento a LEFT JOIN estoque e ON e.id_armazenamento = a.id_armazenamento
            GROUP BY a.id_armazenamento ORDER BY a.nome');
    }

    private static function inteiroPositivo($qtd, $rotulo = 'quantidade')
    {
        if (!is_numeric($qtd) || (int) $qtd != $qtd || (int) $qtd <= 0) {
            throw new Exception("Digite uma $rotulo inteira maior que zero.");
        }
        return (int) $qtd;
    }

    // Entrada de mercadoria. Devolve o id do lote.
    public static function entrada($idProduto, $idArm, $qtd, $validade, $lote, $usuario, $obs = '')
    {
        $qtd = self::inteiroPositivo($qtd);
        $produto = Conexao::linha('SELECT * FROM produto WHERE id_produto = ?', [$idProduto]);
        if (!$produto) {
            throw new Exception('Selecione o produto.');
        }
        $local = Conexao::linha('SELECT * FROM armazenamento WHERE id_armazenamento = ?', [$idArm]);
        if (!$local) {
            throw new Exception('Selecione o local de armazenamento.');
        }
        $validade = trim((string) $validade);
        if ($validade === '' && $produto['validade_dias']) {
            $validade = validadePadrao($produto['validade_dias']);
        }
        if ($validade !== '') {
            if (!dataValida($validade)) {
                throw new Exception('Data de validade inválida.');
            }
            if ($validade < hojeISO()) {
                throw new Exception('Essa validade já passou. Mercadoria vencida não entra no estoque.');
            }
        }
        $validade = $validade ?: null;
        $lote = mb_substr(trim((string) $lote), 0, 40);
        if ($lote === '' && $validade) {
            $lote = loteAutomatico();
        }

        return Conexao::transacao(function () use ($idProduto, $idArm, $qtd, $validade, $lote, $usuario, $obs) {
            $existente = self::buscarLote($idProduto, $idArm, $validade);
            if (!$existente) {
                // Reaproveita um lote zerado do mesmo produto no local
                $existente = Conexao::linha('SELECT * FROM estoque WHERE id_produto = ? AND id_armazenamento = ? AND quantidade = 0 LIMIT 1', [$idProduto, $idArm]);
                if ($existente) {
                    Conexao::atualizar('estoque', 'id_estoque', $existente['id_estoque'], ['data_validade' => $validade, 'lote' => $lote ?: null]);
                }
            }
            if ($existente) {
                $antes = (int) $existente['quantidade'];
                $dados = ['quantidade' => $antes + $qtd, 'updated_at' => agora(), 'id_status' => STATUS_ATIVO];
                if ($lote !== '' && !$existente['lote']) {
                    $dados['lote'] = $lote;
                }
                Conexao::atualizar('estoque', 'id_estoque', $existente['id_estoque'], $dados);
                $id = (int) $existente['id_estoque'];
            } else {
                $antes = 0;
                $id = Conexao::inserir('estoque', [
                    'id_produto' => $idProduto, 'id_armazenamento' => $idArm, 'quantidade' => $qtd,
                    'id_status' => STATUS_ATIVO, 'lote' => $lote ?: null, 'data_validade' => $validade, 'updated_at' => agora(),
                ]);
            }
            MovimentacaoDao::registrar([
                'id_estoque' => $id, 'id_produto' => $idProduto, 'id_armazenamento' => $idArm, 'tipo' => 'entrada',
                'quantidade' => $qtd, 'saldo_anterior' => $antes, 'saldo_atual' => $antes + $qtd,
                'id_user' => $usuario['id_user'] ?? null, 'observacao' => $obs,
            ]);
            return $id;
        });
    }

    private static function travar($id)
    {
        $l = Conexao::linha('SELECT * FROM estoque WHERE id_estoque = ? FOR UPDATE', [$id]);
        if (!$l) {
            throw new Exception('Lote não encontrado.');
        }
        return $l;
    }

    // Saída que não é venda: perda, avaria, consumo interno ou devolução ao fornecedor
    public static function saida($id, $qtd, $motivo, $usuario, $obs = '')
    {
        $qtd = self::inteiroPositivo($qtd);
        $motivos = ['perda' => 'Perda', 'avaria' => 'Avaria / quebra', 'consumo' => 'Consumo interno', 'devolucao' => 'Devolução ao fornecedor'];
        if (!isset($motivos[$motivo])) {
            throw new Exception('Escolha o motivo da saída.');
        }
        Conexao::transacao(function () use ($id, $qtd, $motivo, $motivos, $usuario, $obs) {
            $l = self::travar($id);
            if ($qtd > (int) $l['quantidade']) {
                throw new Exception("Só existem {$l['quantidade']} unidade(s) neste lote.");
            }
            $depois = (int) $l['quantidade'] - $qtd;
            Conexao::atualizar('estoque', 'id_estoque', $id, ['quantidade' => $depois, 'updated_at' => agora()]);
            MovimentacaoDao::registrar([
                'id_estoque' => $id, 'id_produto' => $l['id_produto'], 'id_armazenamento' => $l['id_armazenamento'],
                'tipo' => 'perda', 'quantidade' => $qtd, 'saldo_anterior' => $l['quantidade'], 'saldo_atual' => $depois,
                'id_user' => $usuario['id_user'] ?? null, 'observacao' => trim($motivos[$motivo] . ($obs ? ': ' . $obs : '')),
            ]);
        });
    }

    // Ajuste pela contagem (inventário): define a quantidade real
    public static function ajustar($id, $novaQtd, $usuario, $obs = '')
    {
        if (!is_numeric($novaQtd) || (int) $novaQtd != $novaQtd || (int) $novaQtd < 0) {
            throw new Exception('Digite a quantidade contada (0 ou mais).');
        }
        $novaQtd = (int) $novaQtd;
        Conexao::transacao(function () use ($id, $novaQtd, $usuario, $obs) {
            $l = self::travar($id);
            if ($novaQtd === (int) $l['quantidade']) {
                throw new Exception('A quantidade contada é igual à do sistema. Nada mudou.');
            }
            Conexao::atualizar('estoque', 'id_estoque', $id, ['quantidade' => $novaQtd, 'updated_at' => agora()]);
            MovimentacaoDao::registrar([
                'id_estoque' => $id, 'id_produto' => $l['id_produto'], 'id_armazenamento' => $l['id_armazenamento'],
                'tipo' => 'ajuste', 'quantidade' => abs($novaQtd - (int) $l['quantidade']),
                'saldo_anterior' => $l['quantidade'], 'saldo_atual' => $novaQtd,
                'id_user' => $usuario['id_user'] ?? null, 'observacao' => $obs ?: 'Ajuste de inventário',
            ]);
        });
    }

    // Move parte do lote para outro local (mantém lote e validade)
    public static function transferir($id, $idDestino, $qtd, $usuario)
    {
        $qtd = self::inteiroPositivo($qtd);
        Conexao::transacao(function () use ($id, $idDestino, $qtd, $usuario) {
            $l = self::travar($id);
            if ((int) $idDestino === (int) $l['id_armazenamento']) {
                throw new Exception('Escolha um local diferente do atual.');
            }
            $destino = Conexao::linha('SELECT * FROM armazenamento WHERE id_armazenamento = ?', [$idDestino]);
            if (!$destino) {
                throw new Exception('Escolha o local de destino.');
            }
            if ($qtd > (int) $l['quantidade']) {
                throw new Exception("Só existem {$l['quantidade']} unidade(s) neste lote.");
            }
            $ocupado = (int) Conexao::valor('SELECT COALESCE(SUM(quantidade), 0) FROM estoque WHERE id_armazenamento = ?', [$idDestino]);
            if ($destino['capacidade'] && $ocupado + $qtd > (int) $destino['capacidade']) {
                $livre = max(0, (int) $destino['capacidade'] - $ocupado);
                throw new Exception("O local {$destino['nome']} só tem espaço para $livre unidade(s).");
            }
            $depois = (int) $l['quantidade'] - $qtd;
            Conexao::atualizar('estoque', 'id_estoque', $id, ['quantidade' => $depois, 'updated_at' => agora()]);
            $alvo = self::buscarLote($l['id_produto'], $idDestino, $l['data_validade']);
            if ($alvo) {
                $antes = (int) $alvo['quantidade'];
                Conexao::atualizar('estoque', 'id_estoque', $alvo['id_estoque'], ['quantidade' => $antes + $qtd, 'updated_at' => agora()]);
                $idAlvo = (int) $alvo['id_estoque'];
            } else {
                $antes = 0;
                $idAlvo = Conexao::inserir('estoque', [
                    'id_produto' => $l['id_produto'], 'id_armazenamento' => $idDestino, 'quantidade' => $qtd, 'id_status' => STATUS_ATIVO,
                    'lote' => $l['lote'], 'data_validade' => $l['data_validade'], 'updated_at' => agora(),
                ]);
            }
            $u = $usuario['id_user'] ?? null;
            MovimentacaoDao::registrar(['id_estoque' => $id, 'id_produto' => $l['id_produto'], 'id_armazenamento' => $l['id_armazenamento'],
                'tipo' => 'transferencia', 'quantidade' => $qtd, 'saldo_anterior' => $l['quantidade'], 'saldo_atual' => $depois,
                'id_user' => $u, 'observacao' => 'Enviado para ' . $destino['nome']]);
            MovimentacaoDao::registrar(['id_estoque' => $idAlvo, 'id_produto' => $l['id_produto'], 'id_armazenamento' => $idDestino,
                'tipo' => 'transferencia', 'quantidade' => $qtd, 'saldo_anterior' => $antes, 'saldo_atual' => $antes + $qtd,
                'id_user' => $u, 'observacao' => 'Recebido por transferência']);
        });
    }

    // Lote vencido: tira tudo do estoque como perda
    public static function baixarVencido($id, $usuario)
    {
        Conexao::transacao(function () use ($id, $usuario) {
            $l = self::travar($id);
            $dias = diasAte($l['data_validade']);
            if ($dias === null || $dias >= 0) {
                throw new Exception('Esse lote ainda não venceu.');
            }
            if ((int) $l['quantidade'] <= 0) {
                throw new Exception('Esse lote já está zerado.');
            }
            Conexao::atualizar('estoque', 'id_estoque', $id, ['quantidade' => 0, 'updated_at' => agora()]);
            MovimentacaoDao::registrar([
                'id_estoque' => $id, 'id_produto' => $l['id_produto'], 'id_armazenamento' => $l['id_armazenamento'],
                'tipo' => 'perda', 'quantidade' => $l['quantidade'], 'saldo_anterior' => $l['quantidade'], 'saldo_atual' => 0,
                'id_user' => $usuario['id_user'] ?? null, 'observacao' => 'Perda por vencimento (' . dataBR($l['data_validade']) . ')',
            ]);
        });
    }

    // Só apaga lote zerado e sem vendas
    public static function excluir($id)
    {
        $l = Conexao::linha('SELECT * FROM estoque WHERE id_estoque = ?', [$id]);
        if (!$l) {
            throw new Exception('Lote não encontrado.');
        }
        if ((int) $l['quantidade'] > 0) {
            throw new Exception('Só é possível excluir um lote zerado. Use Saída ou Ajustar antes.');
        }
        if ((int) Conexao::valor('SELECT COUNT(*) FROM venda WHERE id_estoque = ?', [$id])) {
            throw new Exception('Esse lote tem vendas no histórico e não pode ser excluído.');
        }
        Conexao::executar('DELETE FROM estoque WHERE id_estoque = ?', [$id]);
    }
}
