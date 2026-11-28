<?php
// Relatórios: indicadores, faturamento por dia, mais vendidos, formas de
// pagamento, categorias, dinheiro parado por local e exportação.
require_once '../lib/app.php';
$usuario = exigirLogin();
$dias = (int) opcao('dias', ['7', '15', '30', '90'], '7');
$r = RelatorioDao::periodo($dias);
$i = $r['ind'];
$titulo = 'Relatórios';
$subtitulo = "Resultados dos últimos $dias dias";
$ativo = 'relatorios';
include 'layout/inicio.php';
$maxDia = max(1, max($r['porDia']));
$barra = function ($lista, $campo, $tom = '') {
    $max = max(1, ...array_map(fn($x) => (float) $x[$campo], $lista ?: [[$campo => 1]]));
    $total = array_sum(array_map(fn($x) => (float) $x[$campo], $lista)) ?: 1;
    foreach ($lista as $x): ?>
        <div class="mb-3">
            <div class="d-flex justify-content-between gap-2" style="font-size:.88rem"><b class="text-truncate"><?= e($x['nome']) ?></b><span class="muted text-nowrap"><?= dinheiro($x[$campo]) ?> · <?= pct($x[$campo] / $total * 100) ?></span></div>
            <div class="barra <?= $tom ?> mt-1"><span style="width:<?= max(2, $x[$campo] / $max * 100) ?>%"></span></div>
        </div>
    <?php endforeach;
    if (!$lista): ?><div class="vazio py-3"><i class="bi bi-bar-chart"></i>Sem dados no período.</div><?php endif;
};
?>
<div class="chips mb-3">
    <?php foreach ([7, 15, 30, 90] as $d): ?><a class="chip <?= $dias === $d ? 'ativo' : '' ?>" href="?dias=<?= $d ?>"><?= $d ?> dias</a><?php endforeach; ?>
</div>

<div class="grade-4 mb-3">
    <div class="stat"><div class="ic tom-success"><i class="bi bi-cash-stack"></i></div><div class="num"><?= dinheiro($i['faturamento']) ?></div><div class="rot">Faturamento</div></div>
    <div class="stat"><div class="ic tom-purple"><i class="bi bi-graph-up-arrow"></i></div><div class="num"><?= dinheiro($i['lucro']) ?></div><div class="rot">Lucro · margem <?= pct($i['margem']) ?></div></div>
    <div class="stat"><div class="ic tom-info"><i class="bi bi-receipt"></i></div><div class="num"><?= (int) $i['vendas'] ?></div><div class="rot">Vendas · <?= (int) $i['itens'] ?> itens</div></div>
    <div class="stat"><div class="ic tom-warning"><i class="bi bi-basket"></i></div><div class="num"><?= dinheiro($i['ticket']) ?></div><div class="rot">Ticket médio</div></div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="cartao">
            <div class="cartao-titulo"><h3>Faturamento por dia</h3><small class="muted"><?= dataBR($r['inicio']) ?> a <?= dataBR(hojeISO()) ?></small></div>
            <div class="grafico <?= $dias > 15 ? 'denso' : '' ?>" style="overflow-x:auto">
                <?php $n = 0; foreach ($r['porDia'] as $d => $v): $n++; ?>
                    <div class="col-g" title="<?= dataBR($d) ?>: <?= dinheiro($v) ?>">
                        <div class="bar <?= $v ? '' : 'zero' ?>" style="height:<?= $v ? max(4, $v / $maxDia * 100) : 2 ?>%"><?php if ($v): ?><span><?= numero($v) ?></span><?php endif; ?></div>
                        <div class="dia"><?= ($dias <= 15 || $n % 5 === 1 || $n === count($r['porDia'])) ? date('d/m', strtotime($d)) : '' ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="grade-2 mt-3">
            <div class="cartao">
                <div class="cartao-titulo"><h3>Mais vendidos</h3></div>
                <?php foreach ($r['maisVendidos'] as $k => $m): ?>
                    <div class="d-flex align-items-center gap-3 py-2" style="border-bottom:1px solid var(--borda-2)">
                        <span class="item-ic tom-<?= $k === 0 ? 'warning' : 'purple' ?>" style="width:34px;height:34px;font-size:.85rem;font-weight:800"><?= $k + 1 ?>º</span>
                        <div class="flex-grow-1 min-w-0"><b class="d-block text-truncate"><?= e($m['nome']) ?></b><small class="muted"><?= (int) $m['quantidade'] ?> unid.</small></div>
                        <b><?= dinheiro($m['valor']) ?></b>
                    </div>
                <?php endforeach; ?>
                <?php if (!$r['maisVendidos']): ?><div class="vazio py-3"><i class="bi bi-trophy"></i>Sem vendas no período.</div><?php endif; ?>
            </div>
            <div class="cartao">
                <div class="cartao-titulo"><h3>Formas de pagamento</h3></div>
                <?php $barra($r['formas'], 'valor', 'success'); ?>
            </div>
            <div class="cartao">
                <div class="cartao-titulo"><h3>Vendas por categoria</h3></div>
                <?php $barra($r['categorias'], 'valor'); ?>
            </div>
            <div class="cartao">
                <div class="cartao-titulo"><h3>Dinheiro parado por local</h3><small class="muted">pelo custo</small></div>
                <?php $barra(array_slice($r['locais'], 0, 6), 'valor', 'info'); ?>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="cartao">
            <div class="cartao-titulo"><h3><i class="bi bi-box-arrow-up-right"></i> Exportar relatório</h3></div>
            <form method="get" action="exportar.php" target="_blank" id="formExportar">
                <input type="hidden" name="dias" value="<?= $dias ?>">
                <div class="opcoes mb-2" style="flex-direction:column">
                    <label><input type="radio" name="tipo" value="vendas" checked><span class="justify-content-start"><i class="bi bi-receipt"></i> Vendas (para o contador)</span></label>
                    <label><input type="radio" name="tipo" value="resumo"><span class="justify-content-start"><i class="bi bi-clipboard-data"></i> Resumo gerencial</span></label>
                    <label><input type="radio" name="tipo" value="validades"><span class="justify-content-start"><i class="bi bi-hourglass-split"></i> Validades</span></label>
                </div>
                <small class="muted d-block mb-3">Período: últimos <?= $dias ?> dias.</small>
                <div class="d-flex gap-2">
                    <button class="btn btn-success flex-fill" name="formato" value="csv"><i class="bi bi-file-earmark-spreadsheet"></i> Excel</button>
                    <button class="btn btn-danger flex-fill" name="formato" value="pdf"><i class="bi bi-file-earmark-pdf"></i> PDF</button>
                </div>
                <small class="muted d-block mt-2">Excel baixa uma planilha (.csv). PDF abre o relatório pronto para "Salvar como PDF".</small>
            </form>
        </div>
        <div class="cartao">
            <div class="cartao-titulo"><h3>Outros números</h3></div>
            <div class="d-grid gap-2" style="font-size:.9rem">
                <div class="d-flex justify-content-between"><span class="muted">Custo das mercadorias</span><b><?= dinheiro($i['custo']) ?></b></div>
                <div class="d-flex justify-content-between"><span class="muted">Descontos dados</span><b><?= dinheiro($i['descontos']) ?></b></div>
                <div class="d-flex justify-content-between"><span class="muted">Promoção de validade</span><b style="color:var(--success)"><?= dinheiro($i['economia_promocao']) ?></b></div>
                <div class="d-flex justify-content-between"><span class="muted">Vendas canceladas</span><b><?= (int) $i['cancelados'] ?></b></div>
            </div>
        </div>
    </div>
</div>
<?php include 'layout/fim.php'; ?>
