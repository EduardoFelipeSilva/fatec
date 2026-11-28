<?php
// Início: resumo do estoque e do dia, atalhos e alertas.
require_once '../lib/app.php';
$usuario = exigirLogin();
$r = DashboardDao::resumo();
$titulo = saudacao() . ', ' . primeiroNome($usuario['nome']) . '!';
$subtitulo = ucfirst(strftime_br());
$ativo = 'inicio';
include 'layout/inicio.php';
?>
<div class="row g-3 mb-1">
    <div class="col-lg-5">
        <div class="destaque h-100">
            <small>Valor do estoque (pelo custo)</small>
            <div class="valor"><?= dinheiro($r['estoque']['valor']) ?></div>
            <small><?= numero($r['estoque']['itens']) ?> itens guardados em <?= (int) $r['estoque']['locais'] ?> locais</small>
            <div class="d-flex gap-2 mt-3 position-relative" style="z-index:1">
                <a href="estoque.php" class="btn btn-sm" style="background:rgba(255,255,255,.18);color:#fff"><i class="bi bi-box-seam"></i> Ver estoque</a>
                <a href="cadastroEstoque.php" class="btn btn-sm" style="background:#fff;color:var(--roxo)"><i class="bi bi-plus-lg"></i> Entrada</a>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="grade-4 h-100" style="grid-template-columns:repeat(2,minmax(0,1fr))">
            <div class="stat"><div class="ic tom-purple"><i class="bi bi-tags"></i></div><div class="num"><?= $r['produtos'] ?></div><div class="rot">Produtos cadastrados</div></div>
            <div class="stat"><div class="ic tom-info"><i class="bi bi-receipt"></i></div><div class="num"><?= (int) $r['hoje']['pedidos'] ?></div><div class="rot">Vendas hoje · <?= (int) $r['hoje']['itens'] ?> itens</div></div>
            <div class="stat"><div class="ic tom-success"><i class="bi bi-cash-coin"></i></div><div class="num"><?= dinheiro($r['hoje']['faturamento']) ?></div><div class="rot">Faturamento de hoje</div></div>
            <a class="stat d-block text-reset" href="reposicao.php"><div class="ic tom-warning"><i class="bi bi-exclamation-triangle"></i></div><div class="num"><?= $r['total_baixo'] ?></div><div class="rot">Produtos abaixo do mínimo</div></a>
        </div>
    </div>
</div>

<div class="secao"><h2>Ações rápidas</h2></div>
<div class="atalhos">
    <?php foreach ([
        ['vender.php', 'cart3', 'success', 'Vender', 'Caixa / PDV'],
        ['cadastroProduto.php', 'plus-square', 'purple', 'Cadastro', 'Novo produto'],
        ['cadastroEstoque.php', 'box-arrow-in-down', 'info', 'Entrada', 'Receber mercadoria'],
        ['validades.php', 'hourglass-split', 'danger', 'Validades', 'Vencimentos'],
        ['relatorios.php', 'bar-chart-line', 'purple', 'Relatórios', 'Lucro e gráficos'],
        ['reposicao.php', 'cart-plus', 'warning', 'Reposição', 'O que comprar'],
    ] as [$href, $ic, $tom, $t, $s]): ?>
        <a class="atalho" href="<?= $href ?>"><div class="ic tom-<?= $tom ?>"><i class="bi bi-<?= $ic ?>"></i></div><b><?= $t ?></b><small><?= $s ?></small></a>
    <?php endforeach; ?>
</div>

<div class="grade-2 mt-4">
    <div class="cartao">
        <div class="cartao-titulo"><h3><i class="bi bi-hourglass-split text-danger"></i> Vencendo em breve</h3><a href="validades.php" class="fw-bold" style="font-size:.85rem">Ver todos</a></div>
        <?php if (!$r['vencendo']): ?>
            <div class="vazio py-4"><i class="bi bi-emoji-smile"></i><b>Nada vencendo</b>Nenhum lote vence nos próximos 7 dias.</div>
        <?php endif; ?>
        <?php foreach ($r['vencendo'] as $l): ?>
            <div class="d-flex align-items-center gap-3 py-2" style="border-bottom:1px solid var(--borda-2)">
                <div class="item-ic tom-<?= $l['faixa']['tom'] ?>" style="width:40px;height:40px"><i class="bi bi-<?= $l['faixa']['icone'] ?>"></i></div>
                <div class="flex-grow-1 min-w-0">
                    <b class="d-block text-truncate"><?= e($l['produto']) ?></b>
                    <small class="muted"><?= e($l['armazenamento']) ?> · <?= (int) $l['quantidade'] ?> un.</small>
                </div>
                <span class="pill tom-<?= $l['faixa']['tom'] ?>"><?= textoDias($l['dias']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="cartao">
        <div class="cartao-titulo"><h3><i class="bi bi-exclamation-triangle text-warning"></i> Estoque baixo</h3><a href="reposicao.php" class="fw-bold" style="font-size:.85rem">Lista de compras</a></div>
        <?php if (!$r['baixo']): ?>
            <div class="vazio py-4"><i class="bi bi-check2-circle"></i><b>Tudo em dia</b>Nenhum produto abaixo do estoque mínimo.</div>
        <?php endif; ?>
        <?php foreach ($r['baixo'] as $p): $pc = $p['estoque_minimo'] ? min(100, $p['estoque_total'] / $p['estoque_minimo'] * 100) : 0; ?>
            <div class="py-2" style="border-bottom:1px solid var(--borda-2)">
                <div class="d-flex justify-content-between gap-2"><b class="text-truncate"><?= e($p['nome']) ?></b><small class="muted text-nowrap"><?= (int) $p['estoque_total'] ?> de <?= (int) $p['estoque_minimo'] ?></small></div>
                <div class="barra <?= $pc < 34 ? 'danger' : 'warning' ?> mt-2"><span style="width:<?= max(3, $pc) ?>%"></span></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($r['ultimos']): ?>
<div class="secao"><h2>Últimas vendas</h2><a href="vendas.php">Ver todas</a></div>
<div class="grade">
    <?php foreach ($r['ultimos'] as $p): ?>
        <a class="item text-reset" href="recibo.php?id=<?= $p['id_pedido'] ?>">
            <div class="item-topo">
                <div class="item-ic tom-success"><i class="bi bi-bag-check"></i></div>
                <div class="flex-grow-1 min-w-0"><h3>Pedido #<?= $p['id_pedido'] ?></h3><div class="sub text-truncate"><?= e($p['resumo_itens']) ?></div></div>
                <span class="preco"><?= dinheiro($p['total']) ?></span>
            </div>
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php include 'layout/fim.php'; ?>
