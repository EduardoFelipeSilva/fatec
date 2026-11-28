<?php
// Regras de validade e de promoção automática (banco versão 4), iguais às do app.
//
// Faixas (dias que faltam para vencer):
//   vencido  -> já passou da data (não pode ser vendido)
//   vermelho -> até 2 dias
//   amarelo  -> de 3 a 7 dias
//   verde    -> mais de 7 dias

const LIMITE_VERMELHO = 2;
const LIMITE_AMARELO = 7;

const FAIXAS = [
    'vencido' => ['chave' => 'vencido', 'titulo' => 'Vencidos', 'rotulo' => 'Vencido', 'tom' => 'danger', 'icone' => 'x-octagon-fill'],
    'vermelho' => ['chave' => 'vermelho', 'titulo' => 'Até 2 dias', 'rotulo' => 'Urgente', 'tom' => 'danger', 'icone' => 'exclamation-circle-fill'],
    'amarelo' => ['chave' => 'amarelo', 'titulo' => '3 a 7 dias', 'rotulo' => 'Atenção', 'tom' => 'warning', 'icone' => 'clock-fill'],
    'verde' => ['chave' => 'verde', 'titulo' => 'Mais de 7 dias', 'rotulo' => 'No prazo', 'tom' => 'success', 'icone' => 'check-circle-fill'],
];

// Dias até a data (negativo = já venceu). null quando não há validade.
function diasAte($iso)
{
    if (!$iso) {
        return null;
    }
    $hoje = new DateTime('today');
    $data = DateTime::createFromFormat('!Y-m-d', substr($iso, 0, 10));
    if (!$data) {
        return null;
    }
    return (int) $hoje->diff($data)->format('%r%a');
}

function faixaPorDias($dias)
{
    if ($dias === null) {
        return null;
    }
    if ($dias < 0) {
        return FAIXAS['vencido'];
    }
    if ($dias <= LIMITE_VERMELHO) {
        return FAIXAS['vermelho'];
    }
    if ($dias <= LIMITE_AMARELO) {
        return FAIXAS['amarelo'];
    }
    return FAIXAS['verde'];
}

function textoDias($dias)
{
    if ($dias === null) {
        return 'Sem validade';
    }
    if ($dias < -1) {
        return 'Venceu há ' . (-$dias) . ' dias';
    }
    if ($dias === -1) {
        return 'Venceu ontem';
    }
    if ($dias === 0) {
        return 'Vence hoje';
    }
    if ($dias === 1) {
        return 'Vence amanhã';
    }
    return "Vence em $dias dias";
}

// Percentual de promoção de um lote pela validade (0 = sem promoção)
function percentualPromocao($dias, $cfg)
{
    if (empty($cfg['promo_ativa']) || $dias === null || $dias < 0) {
        return 0;
    }
    if ($dias <= LIMITE_VERMELHO) {
        return (int) $cfg['promo_vermelho'];
    }
    if ($dias <= LIMITE_AMARELO) {
        return (int) $cfg['promo_amarelo'];
    }
    return 0;
}

// Preço com promoção. Regra: a promoção nunca vende abaixo do custo.
function precoPromocional($preco, $custo, $pct)
{
    $p = (float) $preco;
    if (!$pct) {
        return $p;
    }
    return max(arred($custo), arred($p * (1 - $pct / 100)));
}

// Data (ISO) da validade a partir de hoje + prazo do produto
function validadePadrao($dias)
{
    if (!$dias) {
        return null;
    }
    return date('Y-m-d', strtotime('+' . (int) $dias . ' days'));
}

// Lote automático: L + data da entrada (aammdd)
function loteAutomatico()
{
    return 'L' . date('ymd');
}
