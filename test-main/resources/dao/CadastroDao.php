<?php
// CRUD genérico dos cadastros auxiliares (categoria, marca, tipo, período,
// armazenamento, fornecedor e forma de pagamento), configurados em lib/entidades.php.
class CadastroDao
{
    private static function cfg($chave)
    {
        $cfg = entidade($chave);
        if (!$cfg) {
            throw new Exception('Cadastro desconhecido.');
        }
        return $cfg;
    }

    // Lista com a quantidade de registros que usam cada item
    public static function listar($chave, $busca = '', $ordem = 'nome')
    {
        $c = self::cfg($chave);
        $uso = $c['usado_em'][0];
        $sql = "SELECT t.*, t.`{$c['pk']}` AS id,
                (SELECT COUNT(*) FROM `{$uso[0]}` u WHERE u.`{$uso[1]}` = t.`{$c['pk']}`) AS em_uso
                FROM `{$c['tabela']}` t";
        $params = [];
        if ($busca !== '') {
            $sql .= ' WHERE t.nome LIKE ?';
            $params[] = "%$busca%";
        }
        $sql .= $ordem === 'recentes' ? " ORDER BY t.`{$c['pk']}` DESC" : ' ORDER BY t.nome';
        return Conexao::linhas($sql, $params);
    }

    public static function opcoes($chave)
    {
        $c = self::cfg($chave);
        return Conexao::linhas("SELECT `{$c['pk']}` AS id, nome FROM `{$c['tabela']}` ORDER BY nome");
    }

    public static function contar($chave)
    {
        $c = self::cfg($chave);
        return (int) Conexao::valor("SELECT COUNT(*) FROM `{$c['tabela']}`");
    }

    public static function buscar($chave, $id)
    {
        $c = self::cfg($chave);
        return Conexao::linha("SELECT *, `{$c['pk']}` AS id FROM `{$c['tabela']}` WHERE `{$c['pk']}` = ?", [$id]);
    }

    public static function salvar($chave, array $entrada, $id = null)
    {
        $c = self::cfg($chave);
        $dados = [];
        foreach ($c['campos'] as $campo) {
            $nome = $campo['nome'];
            $valor = trim((string) ($entrada[$nome] ?? ''));
            if (!empty($campo['obrigatorio']) && $valor === '') {
                throw new Exception("Preencha o campo {$campo['rotulo']}.");
            }
            if (isset($campo['max']) && mb_strlen($valor) > $campo['max']) {
                throw new Exception("{$campo['rotulo']}: use no máximo {$campo['max']} caracteres.");
            }
            if (($campo['tipo'] ?? '') === 'number') {
                if ($valor !== '' && (!ctype_digit($valor) || (int) $valor < ($campo['min'] ?? 0))) {
                    throw new Exception("{$campo['rotulo']}: informe um número inteiro maior que zero.");
                }
                $valor = $valor === '' ? null : (int) $valor;
            }
            if (($campo['tipo'] ?? '') === 'email' && $valor !== '' && !filter_var($valor, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Digite um email válido.');
            }
            $dados[$nome] = $valor;
        }
        // Nome não pode repetir
        $repetido = Conexao::valor(
            "SELECT COUNT(*) FROM `{$c['tabela']}` WHERE LOWER(nome) = LOWER(?) AND `{$c['pk']}` <> ?",
            [$dados['nome'], $id ?? 0]
        );
        if ($repetido) {
            throw new Exception('Já existe ' . $c['artigo'] . ' ' . $c['singular'] . ' com esse nome.');
        }
        if ($chave === 'armazenamento' && $id) {
            $ocupado = (int) Conexao::valor('SELECT COALESCE(SUM(quantidade), 0) FROM estoque WHERE id_armazenamento = ?', [$id]);
            if ($dados['capacidade'] < $ocupado) {
                throw new Exception("A capacidade não pode ser menor que o que já está guardado ($ocupado unidades).");
            }
        }
        if ($id) {
            Conexao::atualizar($c['tabela'], $c['pk'], $id, $dados);
            return (int) $id;
        }
        return Conexao::inserir($c['tabela'], array_merge($dados, $c['extra'] ?? []));
    }

    // Não exclui o que está em uso (as chaves estrangeiras do banco)
    public static function excluir($chave, $id)
    {
        $c = self::cfg($chave);
        foreach ($c['usado_em'] as [$tabela, $coluna, $rotulo]) {
            $n = (int) Conexao::valor("SELECT COUNT(*) FROM `$tabela` WHERE `$coluna` = ?", [$id]);
            if ($n > 0) {
                throw new Exception('Não é possível excluir: ' . $c['artigo'] . ' ' . $c['singular'] . " está em uso em $n $rotulo.");
            }
        }
        Conexao::executar("DELETE FROM `{$c['tabela']}` WHERE `{$c['pk']}` = ?", [$id]);
    }
}
