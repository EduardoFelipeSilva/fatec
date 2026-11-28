<?php
// Central de validades: lotes com data, faixa de cor, promoção e valor em risco.
class ValidadeDao
{
    public static function lotes()
    {
        $cfg = ConfiguracaoDao::get();
        $linhas = Conexao::linhas('SELECT e.*, p.nome AS produto, p.preco, p.custo, a.nome AS armazenamento
            FROM estoque e JOIN produto p ON p.id_produto = e.id_produto JOIN armazenamento a ON a.id_armazenamento = e.id_armazenamento
            WHERE e.quantidade > 0 AND e.data_validade IS NOT NULL ORDER BY e.data_validade ASC, p.nome ASC');
        foreach ($linhas as &$l) {
            $l['dias'] = diasAte($l['data_validade']);
            $l['faixa'] = faixaPorDias($l['dias']);
            $l['promocao_pct'] = percentualPromocao($l['dias'], $cfg);
            $l['preco_promocional'] = precoPromocional($l['preco'], $l['custo'], $l['promocao_pct']);
            $l['valor_custo'] = arred($l['quantidade'] * $l['custo']);
        }
        return $linhas;
    }

    public static function resumo(array $lotes)
    {
        $r = [];
        foreach (array_keys(FAIXAS) as $k) {
            $r[$k] = ['lotes' => 0, 'unidades' => 0, 'custo' => 0];
        }
        foreach ($lotes as $l) {
            $k = $l['faixa']['chave'];
            $r[$k]['lotes']++;
            $r[$k]['unidades'] += (int) $l['quantidade'];
            $r[$k]['custo'] += $l['valor_custo'];
        }
        return $r;
    }

    // Lotes vencidos ou que vencem em até 7 dias (número do sino)
    public static function contarAvisos()
    {
        return (int) Conexao::valor('SELECT COUNT(*) FROM estoque WHERE quantidade > 0 AND data_validade IS NOT NULL
            AND data_validade <= DATE_ADD(CURDATE(), INTERVAL ' . LIMITE_AMARELO . ' DAY)');
    }
}
