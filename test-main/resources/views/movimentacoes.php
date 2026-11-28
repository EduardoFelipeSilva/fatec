<?php
// Histórico de movimentações: cada entrada e saída com o saldo antes e depois, quem fez e quando.
require_once '../lib/app.php';
$usuario = exigirLogin();
$f = ['tipo' => opcao('tipo', ['todos', 'entradas', 'saidas', 'ajuste', 'transferencia'], 'todos'), 'busca' => trim($_GET['busca'] ?? ''), 'id_estoque' => (int) ($_GET['lote'] ?? 0)];
$movs = MovimentacaoDao::listar($f);
$r = MovimentacaoDao::resumo();
$titulo = 'Movimentações';
$subtitulo = 'Histórico de entradas e saídas';
$ativo = 'movimentacoes';
$url = fn($m) => 'movimentacoes.php?' . http_build_query(array_filter(array_merge(['tipo' => $f['tipo'], 'busca' => $f['busca'], 'lote' => $f['id_estoque']], $m), fn($v) => $v && $v !== 'todos'));
include 'layout/inicio.php';
?>
<div class="grade-4 mb-3" style="grid-template-columns:repeat(3,minmax(0,1fr))">
    <div class="stat"><div class="ic tom-purple"><i class="bi bi-arrow-left-right"></i></div><div class="num"><?= (int) $r['registros'] ?></div><div class="rot">Registros</div></div>
    <div class="stat"><div class="ic tom-success"><i class="bi bi-arrow-down"></i></div><div class="num"><?= (int) $r['entraram'] ?></div><div class="rot">Unid. que entraram</div></div>
    <div class="stat"><div class="ic tom-danger"><i class="bi bi-arrow-up"></i></div><div class="num"><?= (int) $r['sairam'] ?></div><div class="rot">Unid. que saíram</div></div>
</div>
<form class="barra-filtros" method="get">
    <div class="busca"><i class="bi bi-search"></i><input class="form-control" name="busca" value="<?= e($f['busca']) ?>" placeholder="Buscar produto, local, lote ou usuário"></div>
    <input type="hidden" name="tipo" value="<?= e($f['tipo']) ?>">
    <button class="btn btn-primary"><i class="bi bi-search"></i><span class="so-tablet-pc">Buscar</span></button>
</form>
<div class="chips mb-3">
    <?php foreach (['todos' => 'Todas', 'entradas' => 'Entradas', 'saidas' => 'Saídas', 'ajuste' => 'Ajustes', 'transferencia' => 'Transferências'] as $k => $rot): ?>
        <a class="chip <?= $f['tipo'] === $k ? 'ativo' : '' ?>" href="<?= e($url(['tipo' => $k])) ?>"><?= $rot ?></a>
    <?php endforeach; ?>
    <?php if ($f['id_estoque']): ?><a class="chip ativo" href="<?= e($url(['lote' => 0])) ?>">Lote #<?= $f['id_estoque'] ?> <i class="bi bi-x"></i></a><?php endif; ?>
</div>
<?php if (!$movs): ?><div class="cartao vazio"><i class="bi bi-clock-history"></i><b>Nenhuma movimentação</b>Entradas, vendas e ajustes aparecem aqui.</div><?php endif; ?>
<div class="grade">
<?php foreach ($movs as $m): [$rot, $tom, $ic] = MovimentacaoDao::TIPOS[$m['tipo']] ?? [ucfirst($m['tipo']), 'muted', 'dot'];
    $entra = $m['saldo_atual'] >= $m['saldo_anterior']; ?>
    <div class="item">
        <div class="item-topo">
            <div class="item-ic tom-<?= $tom ?>"><i class="bi bi-<?= $ic ?>"></i></div>
            <div class="flex-grow-1 min-w-0"><h3><?= e($m['produto'] ?? 'Produto removido') ?></h3><div class="sub"><?= e($m['local'] ?? '—') ?> · <?= dataHoraBR($m['created_at']) ?></div></div>
            <b style="font-size:1.15rem;color:var(--<?= $entra ? 'success' : 'danger' ?>)"><?= $entra ? '+' : '−' ?><?= (int) $m['quantidade'] ?></b>
        </div>
        <div class="tags">
            <span class="pill tom-<?= $tom ?>"><?= $rot ?></span>
            <span class="pill tom-muted">Saldo <?= (int) $m['saldo_anterior'] ?> → <?= (int) $m['saldo_atual'] ?></span>
            <?php if ($m['usuario']): ?><span class="pill tom-purple"><i class="bi bi-person"></i> <?= e(primeiroNome($m['usuario'])) ?></span><?php endif; ?>
        </div>
        <?php if ($m['observacao'] || $m['id_pedido']): ?>
            <small class="muted"><?= e($m['observacao']) ?><?php if ($m['id_pedido'] && !str_contains((string) $m['observacao'], '#')): ?> · <a href="recibo.php?id=<?= $m['id_pedido'] ?>">Pedido #<?= $m['id_pedido'] ?></a><?php elseif ($m['id_pedido']): ?> · <a href="recibo.php?id=<?= $m['id_pedido'] ?>">ver recibo</a><?php endif; ?></small>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
</div>
<?php if (count($movs) >= 200): ?><p class="text-center muted mt-3">Mostrando as 200 mais recentes. Use a busca para encontrar outras.</p><?php endif; ?>
<?php include 'layout/fim.php'; ?>
