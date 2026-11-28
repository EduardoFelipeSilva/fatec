<?php
// Atualização automática do banco (o mesmo esquema de versões do app).
//
// v1: banco original do zenestoque.sql
// v2: fornecedor, forma_pagamento, movimentacao; código de barras, estoque
//     mínimo, lote e validade; valores na venda
// v3: pedido (caixa), cancelamento de venda, status Bloqueado
// v4: validade padrão por produto, promoção automática (configuracao) e
//     catálogo de perecíveis
//
// Cada passo confere se a mudança já existe antes de fazer, então pode rodar
// de novo sem estragar nada. Nenhum dado é apagado.
class Migracao
{
    const VERSAO = 4;

    public static function executar(PDO $pdo)
    {
        $versao = self::versaoAtual($pdo);
        if ($versao >= self::VERSAO) {
            return;
        }
        // Evita duas migrações ao mesmo tempo
        $trava = $pdo->query("SELECT GET_LOCK('zenestoque_migracao', 30)")->fetchColumn();
        try {
            $versao = self::versaoAtual($pdo);
            for ($v = $versao + 1; $v <= self::VERSAO; $v++) {
                self::{'v' . $v}($pdo);
                $pdo->exec('DELETE FROM versao_banco');
                $pdo->prepare('INSERT INTO versao_banco (versao, atualizado_em) VALUES (?, NOW())')->execute([$v]);
            }
        } finally {
            if ($trava) {
                $pdo->query("SELECT RELEASE_LOCK('zenestoque_migracao')");
            }
        }
    }

    public static function versaoAtual(PDO $pdo)
    {
        $pdo->exec('CREATE TABLE IF NOT EXISTS versao_banco (versao INT NOT NULL, atualizado_em DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        return (int) ($pdo->query('SELECT MAX(versao) FROM versao_banco')->fetchColumn() ?: 1);
    }

    // ---------- Ajudantes ----------

    private static function temTabela(PDO $pdo, $tabela)
    {
        $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $s->execute([$tabela]);
        return (int) $s->fetchColumn() > 0;
    }

    private static function temColuna(PDO $pdo, $tabela, $coluna)
    {
        $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $s->execute([$tabela, $coluna]);
        return (int) $s->fetchColumn() > 0;
    }

    private static function addColuna(PDO $pdo, $tabela, $coluna, $definicao)
    {
        if (!self::temColuna($pdo, $tabela, $coluna)) {
            $pdo->exec("ALTER TABLE `$tabela` ADD `$coluna` $definicao");
        }
    }

    // Chave estrangeira de uma coluna (nome da constraint e tabela referenciada)
    private static function fks(PDO $pdo, $tabela, $coluna)
    {
        $s = $pdo->prepare('SELECT CONSTRAINT_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL');
        $s->execute([$tabela, $coluna]);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function addFk(PDO $pdo, $tabela, $coluna, $ref, $refColuna)
    {
        foreach (self::fks($pdo, $tabela, $coluna) as $fk) {
            if ($fk['REFERENCED_TABLE_NAME'] === $ref) {
                return;
            }
        }
        $pdo->exec("ALTER TABLE `$tabela` ADD FOREIGN KEY (`$coluna`) REFERENCES `$ref` (`$refColuna`)");
    }

    // Procura pelo nome (sem acento/maiúscula) ou cria; devolve o id
    private static function acharOuCriar(PDO $pdo, $tabela, $pk, $nome, array $extra = [])
    {
        foreach ($pdo->query("SELECT `$pk` AS id, nome FROM `$tabela`")->fetchAll(PDO::FETCH_ASSOC) as $l) {
            if (normalizar($l['nome']) === normalizar($nome)) {
                return (int) $l['id'];
            }
        }
        $dados = array_merge(['nome' => $nome], $extra);
        $cols = array_keys($dados);
        $pdo->prepare("INSERT INTO `$tabela` (`" . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')')
            ->execute(array_values($dados));
        return (int) $pdo->lastInsertId();
    }

    // ---------- Versão 2 ----------

    private static function v2(PDO $pdo)
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS fornecedor (
            id_fornecedor INT AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(150) NOT NULL,
            cnpj VARCHAR(18) NULL,
            telefone VARCHAR(20) NULL,
            email VARCHAR(120) NULL,
            contato VARCHAR(100) NULL,
            id_status INT NULL,
            FOREIGN KEY (id_status) REFERENCES status(id_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS forma_pagamento (
            id_forma_pagamento INT AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(60) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if (!(int) $pdo->query('SELECT COUNT(*) FROM forma_pagamento')->fetchColumn()) {
            $pdo->exec("INSERT INTO forma_pagamento (nome) VALUES ('Dinheiro'), ('Pix'), ('Cartão de débito'), ('Cartão de crédito'), ('Vale-alimentação')");
        }

        self::addColuna($pdo, 'produto', 'codigo_barras', 'VARCHAR(50) NULL');
        self::addColuna($pdo, 'produto', 'estoque_minimo', 'INT NOT NULL DEFAULT 30');
        self::addColuna($pdo, 'produto', 'id_fornecedor', 'INT NULL');
        self::addColuna($pdo, 'produto', 'created_at', 'DATETIME NULL');
        self::addColuna($pdo, 'produto', 'updated_at', 'DATETIME NULL');
        self::addFk($pdo, 'produto', 'id_fornecedor', 'fornecedor', 'id_fornecedor');

        self::addColuna($pdo, 'estoque', 'lote', 'VARCHAR(40) NULL');
        self::addColuna($pdo, 'estoque', 'data_validade', 'DATE NULL');
        self::addColuna($pdo, 'estoque', 'updated_at', 'DATETIME NULL');

        self::addColuna($pdo, 'venda', 'valor_unitario', 'DECIMAL(10,2) NULL');
        self::addColuna($pdo, 'venda', 'custo_unitario', 'DECIMAL(10,2) NULL');
        self::addColuna($pdo, 'venda', 'valor_total', 'DECIMAL(10,2) NULL');
        self::addColuna($pdo, 'venda', 'id_forma_pagamento', 'INT NULL');
        self::addColuna($pdo, 'venda', 'id_user', 'INT NULL');
        self::addColuna($pdo, 'venda', 'observacao', 'VARCHAR(255) NULL');
        self::addFk($pdo, 'venda', 'id_forma_pagamento', 'forma_pagamento', 'id_forma_pagamento');
        self::addFk($pdo, 'venda', 'id_user', 'users', 'id_user');

        // Correção: no banco original, venda.id_produto apontava para armazenamento
        foreach (self::fks($pdo, 'venda', 'id_produto') as $fk) {
            if ($fk['REFERENCED_TABLE_NAME'] !== 'produto') {
                $pdo->exec("ALTER TABLE venda DROP FOREIGN KEY `{$fk['CONSTRAINT_NAME']}`");
            }
        }
        self::addFk($pdo, 'venda', 'id_produto', 'produto', 'id_produto');

        self::addColuna($pdo, 'users', 'created_at', 'DATETIME NULL');

        $pdo->exec("CREATE TABLE IF NOT EXISTS movimentacao (
            id_movimentacao INT AUTO_INCREMENT PRIMARY KEY,
            id_estoque INT NULL,
            id_produto INT NULL,
            id_armazenamento INT NULL,
            tipo VARCHAR(20) NOT NULL,
            quantidade INT NOT NULL,
            saldo_anterior INT NOT NULL,
            saldo_atual INT NOT NULL,
            id_user INT NULL,
            id_venda INT NULL,
            id_pedido INT NULL,
            observacao VARCHAR(255) NULL,
            created_at DATETIME NOT NULL,
            KEY (id_estoque), KEY (id_produto), KEY (id_armazenamento), KEY (id_user), KEY (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Fornecedores de exemplo (só se a tabela estiver vazia)
        if (!(int) $pdo->query('SELECT COUNT(*) FROM fornecedor')->fetchColumn()) {
            $porCategoria = [
                'Distribuidora de Bebidas Central' => ['bebidas'],
                'Doces & Cia Atacado' => ['doces', 'salgados'],
                'Frigorífico e Laticínios Bom Gosto' => ['laticinios', 'congelados', 'frios', 'carnes'],
                'Limpeza Total Distribuidora' => ['limpeza', 'higiene'],
                'Atacado Mercearia Popular' => ['mercearia', 'pet shop'],
            ];
            foreach ($porCategoria as $nome => $categorias) {
                $pdo->prepare('INSERT INTO fornecedor (nome, cnpj, telefone, email, contato, id_status) VALUES (?, "", "", "", "", 1)')->execute([$nome]);
                $id = (int) $pdo->lastInsertId();
                foreach ($pdo->query('SELECT id_categoria, nome FROM categoria')->fetchAll(PDO::FETCH_ASSOC) as $c) {
                    if (in_array(normalizar($c['nome']), $categorias, true)) {
                        $pdo->prepare('UPDATE produto SET id_fornecedor = ? WHERE id_categoria = ? AND id_fornecedor IS NULL')->execute([$id, $c['id_categoria']]);
                    }
                }
            }
        }

        // Vendas antigas não guardavam o preço: usa o preço atual do produto
        $pdo->exec('UPDATE venda v JOIN produto p ON p.id_produto = v.id_produto
            SET v.valor_unitario = p.preco, v.custo_unitario = p.custo, v.valor_total = ROUND(p.preco * v.quantidade, 2)
            WHERE v.valor_unitario IS NULL');
        $pdo->exec('UPDATE produto SET created_at = NOW() WHERE created_at IS NULL');
    }

    // ---------- Versão 3 ----------

    private static function v3(PDO $pdo)
    {
        $pdo->exec("INSERT IGNORE INTO status (id_status, nome) VALUES (5, 'Bloqueado')");

        $pdo->exec("CREATE TABLE IF NOT EXISTS pedido (
            id_pedido INT AUTO_INCREMENT PRIMARY KEY,
            data_pedido DATE NOT NULL,
            created_at DATETIME NOT NULL,
            id_user INT NULL,
            id_forma_pagamento INT NULL,
            id_periodo INT NULL,
            subtotal DECIMAL(10,2) NOT NULL,
            desconto DECIMAL(10,2) NOT NULL DEFAULT 0,
            total DECIMAL(10,2) NOT NULL,
            valor_recebido DECIMAL(10,2) NULL,
            troco DECIMAL(10,2) NOT NULL DEFAULT 0,
            quantidade_itens INT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'concluido',
            observacao VARCHAR(255) NULL,
            cancelado_em DATETIME NULL,
            cancelado_por INT NULL,
            motivo_cancelamento VARCHAR(255) NULL,
            KEY (data_pedido),
            FOREIGN KEY (id_user) REFERENCES users(id_user),
            FOREIGN KEY (id_forma_pagamento) REFERENCES forma_pagamento(id_forma_pagamento),
            FOREIGN KEY (id_periodo) REFERENCES periodo(id_periodo),
            FOREIGN KEY (cancelado_por) REFERENCES users(id_user)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        self::addColuna($pdo, 'venda', 'id_pedido', 'INT NULL');
        self::addColuna($pdo, 'venda', 'cancelada', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addFk($pdo, 'venda', 'id_pedido', 'pedido', 'id_pedido');
        // A venda do caixa pode juntar vários lotes; o período passa a ser opcional
        $pdo->exec('ALTER TABLE venda MODIFY id_periodo INT NULL');

        // Cada venda antiga vira um pedido de um item
        $antigas = $pdo->query('SELECT * FROM venda WHERE id_pedido IS NULL')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($antigas as $v) {
            $total = (float) $v['valor_total'];
            $pdo->prepare('INSERT INTO pedido (data_pedido, created_at, id_user, id_forma_pagamento, id_periodo, subtotal, desconto, total, troco, quantidade_itens, status, observacao)
                VALUES (?, ?, ?, ?, ?, ?, 0, ?, 0, ?, "concluido", "")')
                ->execute([$v['data_venda'], $v['created_at'] ?: $v['data_venda'] . ' 12:00:00', $v['id_user'], $v['id_forma_pagamento'], $v['id_periodo'], $total, $total, (int) $v['quantidade']]);
            $pdo->prepare('UPDATE venda SET id_pedido = ? WHERE id_venda = ?')->execute([(int) $pdo->lastInsertId(), $v['id_venda']]);
        }

        // Quem já usava continua entrando, e sempre existe um administrador
        $pdo->exec('UPDATE users SET id_status = 1 WHERE id_status IS NULL');
        $pdo->exec('UPDATE users SET nivel_acesso = 2 WHERE nivel_acesso IS NULL');
        if (!(int) $pdo->query('SELECT COUNT(*) FROM users WHERE nivel_acesso = 1')->fetchColumn()) {
            $pdo->exec('UPDATE users SET nivel_acesso = 1 WHERE id_status = 1 ORDER BY id_user LIMIT 1');
        }
        // Senha passa a ser guardada com hash (as antigas são convertidas no próximo login)
        $pdo->exec('ALTER TABLE users MODIFY senha VARCHAR(500) NULL');
    }

    // ---------- Versão 4 ----------

    private static function v4(PDO $pdo)
    {
        self::addColuna($pdo, 'produto', 'validade_dias', 'INT NULL');
        self::addColuna($pdo, 'venda', 'promocao_pct', 'INT NOT NULL DEFAULT 0');

        $pdo->exec("CREATE TABLE IF NOT EXISTS configuracao (
            id_configuracao INT AUTO_INCREMENT PRIMARY KEY,
            promo_ativa TINYINT(1) NOT NULL DEFAULT 1,
            promo_amarelo INT NOT NULL DEFAULT 15,
            promo_vermelho INT NOT NULL DEFAULT 30
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if (!(int) $pdo->query('SELECT COUNT(*) FROM configuracao')->fetchColumn()) {
            $pdo->exec('INSERT INTO configuracao (id_configuracao, promo_ativa, promo_amarelo, promo_vermelho) VALUES (1, 1, 15, 30)');
        }

        self::aplicarCatalogo($pdo);
    }

    // Cadastra os perecíveis do catálogo (sem estoque) e o prazo dos produtos existentes
    public static function aplicarCatalogo(PDO $pdo)
    {
        $cat = require dirname(__DIR__) . '/database/catalogo.php';

        foreach ($cat['categorias_novas'] as $nome) {
            self::acharOuCriar($pdo, 'categoria', 'id_categoria', $nome);
        }
        foreach ($cat['fornecedores_novos'] as $f) {
            self::acharOuCriar($pdo, 'fornecedor', 'id_fornecedor', $f['nome'], ['cnpj' => '', 'telefone' => '', 'email' => '', 'contato' => $f['contato'], 'id_status' => 1]);
        }
        foreach ($cat['locais_novos'] as $l) {
            self::acharOuCriar($pdo, 'armazenamento', 'id_armazenamento', $l['nome'], ['local' => $l['local'], 'capacidade' => $l['capacidade'], 'id_status' => 1]);
        }

        $existentes = [];
        foreach ($pdo->query('SELECT id_produto, nome, validade_dias FROM produto')->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $existentes[normalizar($p['nome'])][] = $p;
        }
        $prazoCatalogo = [];
        foreach ($cat['produtos'] as $c) {
            $prazoCatalogo[normalizar($c[0])] = $c[5];
        }
        $prazos = [];
        foreach ($cat['validade_existentes'] as $nome => $dias) {
            $prazos[normalizar($nome)] = $dias;
        }
        // Produtos que já existiam ganham o prazo (pela lista ou pelo catálogo)
        foreach ($existentes as $nome => $lista) {
            $dias = $prazos[$nome] ?? ($prazoCatalogo[$nome] ?? null);
            if ($dias) {
                foreach ($lista as $p) {
                    if ($p['validade_dias'] === null) {
                        $pdo->prepare('UPDATE produto SET validade_dias = ? WHERE id_produto = ?')->execute([$dias, $p['id_produto']]);
                    }
                }
            }
        }
        // Produtos novos do catálogo
        foreach ($cat['produtos'] as [$nome, $categoria, $tipo, $preco, $custo, $dias, $minimo, $local, $fornecedor, $descricao]) {
            if (isset($existentes[normalizar($nome)])) {
                continue;
            }
            $pdo->prepare('INSERT INTO produto (nome, preco, custo, descricao, id_categoria, id_tipo, id_marca, id_status, estoque_minimo, id_fornecedor, validade_dias, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, NOW())')->execute([
                $nome, $preco, $custo, $descricao,
                self::acharOuCriar($pdo, 'categoria', 'id_categoria', $categoria),
                self::acharOuCriar($pdo, 'tipo', 'id_tipo', $tipo),
                null,
                $minimo,
                self::acharOuCriar($pdo, 'fornecedor', 'id_fornecedor', $fornecedor, ['cnpj' => '', 'telefone' => '', 'email' => '', 'contato' => '', 'id_status' => 1]),
                $dias,
            ]);
        }
    }

    // Lotes de exemplo com validades variadas (botão na tela Validades).
    // As datas são contadas a partir de hoje, então sempre há lotes em todas as faixas.
    public static function criarLotesExemplo(PDO $pdo, $idUser = null)
    {
        $cat = require dirname(__DIR__) . '/database/catalogo.php';
        $porNome = [];
        foreach ($cat['produtos'] as $c) {
            $porNome[$c[0]] = $c;
        }
        $criados = 0;
        foreach ($cat['lotes_exemplo'] as $i => [$nome, $qtd, $dias]) {
            $c = $porNome[$nome] ?? null;
            $prod = $pdo->prepare('SELECT id_produto FROM produto WHERE nome = ? LIMIT 1');
            $prod->execute([$nome]);
            $idProduto = $prod->fetchColumn();
            if (!$c || !$idProduto) {
                continue;
            }
            $idLocal = self::acharOuCriar($pdo, 'armazenamento', 'id_armazenamento', $c[7], ['local' => '', 'capacidade' => 100, 'id_status' => 1]);
            $validade = date('Y-m-d', strtotime(($dias >= 0 ? '+' : '') . $dias . ' days'));
            $entrada = date('ymd', strtotime(($dias - $c[5] >= 0 ? '+' : '') . ($dias - $c[5]) . ' days'));
            $lote = 'L' . $entrada . '-' . str_pad($i + 1, 2, '0', STR_PAD_LEFT);
            $pdo->prepare('INSERT INTO estoque (id_produto, id_armazenamento, quantidade, id_status, lote, data_validade, updated_at) VALUES (?, ?, ?, 1, ?, ?, NOW())')
                ->execute([$idProduto, $idLocal, $qtd, $lote, $validade]);
            $idEstoque = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO movimentacao (id_estoque, id_produto, id_armazenamento, tipo, quantidade, saldo_anterior, saldo_atual, id_user, observacao, created_at)
                VALUES (?, ?, ?, "entrada", ?, 0, ?, ?, "Lote de exemplo", NOW())')->execute([$idEstoque, $idProduto, $idLocal, $qtd, $qtd, $idUser]);
            $criados++;
        }
        return $criados;
    }
}
