<?php
// Reposição (lista de compras): produtos abaixo do mínimo, por fornecedor,
// com a quantidade sugerida e o custo estimado da compra.
require_once '../lib/app.php';
$usuario = exigirLogin();
$grupos = RelatorioDao::reposicao();
$qtdItens = array_sum(array_map(fn($g) => count($g['itens']), $grupos));
$total = array_sum(array_column($grupos, 'total'));
$titulo = 'Reposição';
$subtitulo = 'Lista de compras por fornecedor';
$ativo = 'reposicao';
$acoesTopo = '<button class="btn btn-claro so-pc" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>';
include 'layout/inicio.php';
?>
<div class="destaque mb-3 d-flex align-items-center gap-3">
    <div class="item-ic" style="background:rgba(255,255,255,.18);color:#fff"><i class="bi bi-cart-plus"></i></div>
    <div><div class="valor" style="font-size:1.4rem"><?= $qtdItens ?> produto(s) para repor</div><small>Custo estimado da compra: <?= dinheiro($total) ?></small></div>
</div>
<p class="text-2" style="font-size:.9rem">A sugestão completa o estoque até o dobro do mínimo de cada produto. Lotes vencidos não contam. Ajuste o mínimo no cadastro do produto.</p>
<?php if (!$grupos): ?><div class="cartao vazio"><i class="bi bi-check2-circle"></i><b>Nada para comprar</b>Todos os produtos estão acima do estoque mínimo.</div><?php endif; ?>
<div class="grade" style="grid-template-columns:repeat(auto-fill,minmax(min(100%,380px),1fr))">
<?php foreach ($grupos as $nome => $g): ?>
    <div class="cartao m-0">
        <div class="cartao-titulo">
            <div class="d-flex align-items-center gap-2 min-w-0"><span class="item-ic tom-purple" style="width:40px;height:40px"><i class="bi bi-truck"></i></span>
                <div class="min-w-0"><h3 class="text-truncate"><?= e($nome) ?></h3><small class="muted"><?= count($g['itens']) ?> item(ns) · <?= dinheiro($g['total']) ?><?= $g['telefone'] ? ' · ' . e($g['telefone']) : '' ?></small></div></div>
        </div>
        <?php foreach ($g['itens'] as $i): ?>
            <div class="d-flex align-items-center gap-2 py-2" style="border-bottom:1px solid var(--borda-2)">
                <div class="flex-grow-1 min-w-0"><b class="d-block text-truncate"><?= e($i['nome']) ?></b><small class="muted">Tem <?= (int) $i['tem'] ?> · mínimo <?= (int) $i['estoque_minimo'] ?></small></div>
                <div class="text-end"><span class="pill tom-danger"><i class="bi bi-cart-plus"></i> Comprar <?= $i['comprar'] ?></span><small class="muted d-block"><?= dinheiro($i['custo_compra']) ?></small></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
</div>
<?php include 'layout/fim.php'; ?>
