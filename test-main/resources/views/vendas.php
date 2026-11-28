<?php
// Vendas: cada pedido do caixa em um cartão, com resumo financeiro, filtros,
// recibo e cancelamento (administrador).
require_once '../lib/app.php';
$usuario = exigirLogin();
$f = [
    'busca' => trim($_GET['busca'] ?? ''),
    'status' => opcao('status', ['', 'concluido', 'cancelado'], ''),
    'ordem' => opcao('ordem', ['recentes', 'valor', 'itens'], 'recentes'),
    'dias' => (int) opcao('dias', ['', '1', '7', '30'], ''),
];
$pedidos = PedidoDao::listar($f);
$r = PedidoDao::resumo();
$titulo = 'Vendas';
$subtitulo = (int) $r['vendas'] . ' venda(s) · ticket médio ' . dinheiro($r['vendas'] ? $r['faturamento'] / $r['vendas'] : 0);
$ativo = 'vendas';
$url = fn($m) => 'vendas.php?' . http_build_query(array_filter(array_merge($f, $m)));
include 'layout/inicio.php';
?>
<div class="row g-3 mb-3">
    <div class="col-lg-5"><div class="destaque h-100">
        <div class="row">
            <div class="col-6"><small>Faturamento total</small><div class="valor" style="font-size:1.6rem"><?= dinheiro($r['faturamento']) ?></div><small>Hoje: <?= dinheiro($r['hoje']) ?></small></div>
            <div class="col-6"><small>Lucro total</small><div class="valor" style="font-size:1.6rem"><?= dinheiro($r['lucro']) ?></div><small><?= (int) $r['cancelados'] ?> cancelada(s)</small></div>
        </div>
    </div></div>
    <div class="col-lg-7"><div class="grade-4" style="grid-template-columns:repeat(3,minmax(0,1fr))">
        <div class="stat"><div class="ic tom-purple"><i class="bi bi-receipt"></i></div><div class="num"><?= (int) $r['vendas'] ?></div><div class="rot">Vendas</div></div>
        <div class="stat"><div class="ic tom-info"><i class="bi bi-box"></i></div><div class="num"><?= (int) $r['itens'] ?></div><div class="rot">Itens vendidos</div></div>
        <div class="stat"><div class="ic tom-success"><i class="bi bi-calendar-check"></i></div><div class="num"><?= (int) $r['pedidos_hoje'] ?></div><div class="rot">Vendas hoje</div></div>
    </div></div>
</div>

<form class="barra-filtros" method="get">
    <div class="busca"><i class="bi bi-search"></i><input class="form-control" name="busca" value="<?= e($f['busca']) ?>" placeholder="Nº do pedido, produto, pagamento ou vendedor"></div>
    <?php foreach (['status', 'ordem', 'dias'] as $k): ?><input type="hidden" name="<?= $k ?>" value="<?= e($f[$k]) ?>"><?php endforeach; ?>
    <button class="btn btn-primary"><i class="bi bi-search"></i><span class="so-tablet-pc">Buscar</span></button>
</form>
<div class="chips mb-2">
    <a class="chip <?= !$f['status'] ? 'ativo' : '' ?>" href="<?= e($url(['status' => ''])) ?>">Todas</a>
    <a class="chip <?= $f['status'] === 'concluido' ? 'ativo' : '' ?>" href="<?= e($url(['status' => 'concluido'])) ?>"><i class="bi bi-check2-circle"></i> Concluídas</a>
    <a class="chip <?= $f['status'] === 'cancelado' ? 'ativo' : '' ?>" href="<?= e($url(['status' => 'cancelado'])) ?>"><i class="bi bi-x-circle"></i> Canceladas</a>
    <?php foreach (['1' => 'Hoje', '7' => '7 dias', '30' => '30 dias'] as $d => $rot): ?>
        <a class="chip <?= (string) $f['dias'] === $d ? 'ativo' : '' ?>" href="<?= e($url(['dias' => (string) $f['dias'] === $d ? '' : $d])) ?>"><i class="bi bi-calendar3"></i> <?= $rot ?></a>
    <?php endforeach; ?>
</div>
<div class="chips mb-3">
    <?php foreach (['recentes' => 'Recentes', 'valor' => 'Maior valor', 'itens' => 'Mais itens'] as $k => $rot): ?>
        <a class="chip <?= $f['ordem'] === $k ? 'ativo' : '' ?>" style="padding:6px 12px;font-size:.78rem" href="<?= e($url(['ordem' => $k])) ?>"><?= $rot ?></a>
    <?php endforeach; ?>
</div>

<?php if (!$pedidos): ?>
    <div class="cartao vazio"><i class="bi bi-receipt"></i><b>Nenhuma venda encontrada</b>As vendas feitas no caixa aparecem aqui.<div class="mt-3"><a href="vender.php" class="btn btn-primary"><i class="bi bi-cart3"></i> Ir para o caixa</a></div></div>
<?php endif; ?>
<div class="grade">
<?php foreach ($pedidos as $p): $canc = $p['status'] === 'cancelado'; ?>
    <a class="item text-reset <?= $canc ? 'borda-danger' : '' ?>" href="recibo.php?id=<?= $p['id_pedido'] ?>" style="<?= $canc ? 'opacity:.75' : '' ?>">
        <div class="item-topo">
            <div class="item-ic tom-<?= $canc ? 'danger' : 'success' ?>"><i class="bi bi-<?= $canc ? 'x-circle' : 'bag-check' ?>"></i></div>
            <div class="flex-grow-1 min-w-0"><h3>Pedido #<?= $p['id_pedido'] ?></h3><div class="sub"><?= dataHoraBR($p['created_at']) ?></div></div>
            <div class="text-end"><div class="preco" style="<?= $canc ? 'text-decoration:line-through' : '' ?>"><?= dinheiro($p['total']) ?></div><small class="muted"><?= (int) $p['quantidade_itens'] ?> item(ns)</small></div>
        </div>
        <div class="text-2 text-truncate" style="font-size:.85rem"><?= e($p['resumo_itens'] ?: '—') ?></div>
        <div class="tags">
            <span class="pill tom-info"><i class="bi bi-credit-card"></i> <?= e($p['forma'] ?? 'Não informado') ?></span>
            <?php if ($p['periodo']): ?><span class="pill tom-muted"><i class="bi bi-clock"></i> <?= e($p['periodo']) ?></span><?php endif; ?>
            <span class="pill tom-purple"><i class="bi bi-person"></i> <?= e(primeiroNome($p['usuario'] ?? '—')) ?></span>
            <?php if ((float) $p['desconto'] > 0): ?><span class="pill tom-warning">−<?= dinheiro($p['desconto']) ?></span><?php endif; ?>
            <?php if ($canc): ?><span class="pill tom-danger">Cancelada</span><?php endif; ?>
        </div>
    </a>
<?php endforeach; ?>
</div>
<?php include 'layout/fim.php'; ?>
