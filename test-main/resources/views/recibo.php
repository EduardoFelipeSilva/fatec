<?php
// Recibo de um pedido: itens, promoção de validade, desconto, pagamento e troco.
// O administrador pode cancelar a venda (o estoque volta).
require_once '../lib/app.php';
$usuario = exigirLogin();
$p = PedidoDao::buscar((int) ($_GET['id'] ?? 0));
if (!$p) {
    flash('erro', 'Pedido não encontrado.');
    redirecionar('vendas.php');
}
$canc = $p['status'] === 'cancelado';
$titulo = 'Pedido #' . $p['id_pedido'];
$subtitulo = dataHoraBR($p['created_at']) . ($canc ? ' · cancelado' : '');
$ativo = 'vendas';
include 'layout/inicio.php';
?>
<?php if (!empty($_GET['novo'])): ?>
    <div class="aviso tom-success recibo mb-3 nao-imprimir"><i class="bi bi-check-circle-fill"></i><div><b>Venda concluída!</b><?= $p['troco'] > 0 ? 'Troco: ' . dinheiro($p['troco']) : 'O estoque já foi atualizado.' ?></div></div>
<?php endif; ?>
<div class="cartao recibo">
    <div class="text-center mb-3">
        <img src="../public/Logo/icone.png" alt="" style="width:54px;height:54px;border-radius:15px;background:#fff;padding:5px;box-shadow:var(--sombra)">
        <h2 class="h5 mt-2 mb-0">ZenEstoque</h2>
        <small class="muted">Pedido #<?= $p['id_pedido'] ?> · <?= dataHoraBR($p['created_at']) ?></small>
        <div class="tags justify-content-center mt-2 d-flex gap-2 flex-wrap">
            <span class="pill tom-info"><?= e($p['forma'] ?? 'Não informado') ?></span>
            <?php if ($p['periodo']): ?><span class="pill tom-muted"><?= e($p['periodo']) ?></span><?php endif; ?>
            <span class="pill tom-purple"><?= e(primeiroNome($p['usuario'] ?? '—')) ?></span>
            <?php if ($canc): ?><span class="pill tom-danger">Cancelado</span><?php endif; ?>
        </div>
    </div>
    <div class="tracejado"></div>
    <?php foreach ($p['itens'] as $i): ?>
        <div class="linha">
            <div class="min-w-0"><b><?= e($i['nome']) ?></b><div class="muted" style="font-size:.8rem"><?= (int) $i['quantidade'] ?> × <?= dinheiro($i['unitario_cheio']) ?></div>
                <?php if ($i['promocao_pct']): ?><div style="color:var(--success);font-size:.78rem;font-weight:700">Promoção de validade −<?= (int) $i['promocao_pct'] ?>%</div><?php endif; ?></div>
            <b class="text-nowrap"><?= dinheiro($i['valor_cheio']) ?></b>
        </div>
    <?php endforeach; ?>
    <div class="tracejado"></div>
    <div class="linha"><span class="muted">Subtotal</span><span><?= dinheiro($p['bruto']) ?></span></div>
    <?php if ($p['economia_promocao'] > 0.004): ?><div class="linha" style="color:var(--success)"><span>Promoção de validade</span><span>− <?= dinheiro($p['economia_promocao']) ?></span></div><?php endif; ?>
    <?php if ((float) $p['desconto'] > 0): ?><div class="linha"><span class="muted">Desconto</span><span>− <?= dinheiro($p['desconto']) ?></span></div><?php endif; ?>
    <div class="linha" style="font-size:1.25rem;font-weight:800"><span>Total</span><span><?= dinheiro($p['total']) ?></span></div>
    <?php if ($p['valor_recebido'] !== null): ?>
        <div class="linha"><span class="muted">Recebido</span><span><?= dinheiro($p['valor_recebido']) ?></span></div>
        <div class="linha" style="color:var(--success);font-weight:700"><span>Troco</span><span><?= dinheiro($p['troco']) ?></span></div>
    <?php endif; ?>
    <?php if ($canc): ?>
        <div class="aviso tom-danger mt-3"><i class="bi bi-x-octagon-fill"></i><div><b>Venda cancelada</b><?= dataHoraBR($p['cancelado_em']) ?> por <?= e(primeiroNome($p['cancelado_por_nome'] ?? '—')) ?>. Motivo: <?= e($p['motivo_cancelamento']) ?></div></div>
    <?php endif; ?>
    <div class="d-grid gap-2 mt-3 nao-imprimir">
        <?php if (!empty($_GET['novo'])): ?><a href="vender.php" class="btn btn-primary btn-lg"><i class="bi bi-plus-circle"></i> Nova venda</a><?php endif; ?>
        <button type="button" class="btn btn-suave" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir recibo</button>
        <?php if (!$canc && ehAdmin($usuario)): ?>
            <button type="button" class="btn btn-tom-danger" data-bs-toggle="modal" data-bs-target="#modalCancelar"><i class="bi bi-x-circle"></i> Cancelar venda</button>
        <?php endif; ?>
        <a href="vendas.php" class="btn btn-claro">Voltar para vendas</a>
    </div>
</div>
<?php if (!$canc && ehAdmin($usuario)): ?>
<div class="modal fade" id="modalCancelar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="../controller/controllerPedido.php">
            <?= csrfCampo() ?><input type="hidden" name="acao" value="Cancelar"><input type="hidden" name="id" value="<?= $p['id_pedido'] ?>"><input type="hidden" name="voltar" value="../views/recibo.php?id=<?= $p['id_pedido'] ?>">
            <div class="modal-header"><h5 class="modal-title">Cancelar pedido #<?= $p['id_pedido'] ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
            <div class="modal-body">
                <p class="text-2">Os <?= (int) $p['quantidade_itens'] ?> item(ns) voltam para o estoque e a venda sai do faturamento.</p>
                <label class="form-label">Motivo</label>
                <input class="form-control" name="motivo" required maxlength="200" placeholder="Ex.: cliente desistiu">
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-claro" data-bs-dismiss="modal">Voltar</button><button class="btn btn-danger">Confirmar cancelamento</button></div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php include 'layout/fim.php'; ?>
