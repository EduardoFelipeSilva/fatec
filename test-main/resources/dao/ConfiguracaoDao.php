<?php
// Configuração da promoção automática por validade.
class ConfiguracaoDao
{
    public static function get()
    {
        return Conexao::linha('SELECT * FROM configuracao ORDER BY id_configuracao LIMIT 1')
            ?? ['id_configuracao' => 1, 'promo_ativa' => 1, 'promo_amarelo' => 15, 'promo_vermelho' => 30];
    }

    public static function salvarPromocao($usuario, $ativa, $amarelo, $vermelho)
    {
        if (!ehAdmin($usuario)) {
            throw new Exception('Apenas o administrador pode mudar a promoção automática.');
        }
        $amarelo = (int) $amarelo;
        $vermelho = (int) $vermelho;
        if ($amarelo < 0 || $amarelo > 80 || $vermelho < 0 || $vermelho > 80) {
            throw new Exception('Use descontos entre 0% e 80%.');
        }
        if ($vermelho < $amarelo) {
            throw new Exception('O desconto de até 2 dias deve ser maior ou igual ao de 3 a 7 dias.');
        }
        $cfg = self::get();
        Conexao::atualizar('configuracao', 'id_configuracao', $cfg['id_configuracao'], [
            'promo_ativa' => $ativa ? 1 : 0,
            'promo_amarelo' => $amarelo,
            'promo_vermelho' => $vermelho,
        ]);
    }
}
