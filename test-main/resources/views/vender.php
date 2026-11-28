<?php
// Vender (caixa / PDV): escolhe os produtos, monta o carrinho e fecha a venda
// com desconto, forma de pagamento e troco. Gera um pedido com recibo.
require_once '../lib/app.php';
$usuario = exigirLogin();
$vitrine = PedidoDao::vitrine();
$formas = CadastroDao::opcoes('forma_pagamento');
$categorias = [];
foreach ($vitrine as $p) {
    if ($p['estoque'] > 0) {
        $categorias[$p['id_categoria']] = $p['categoria'];
    }
}
asort($categorias);
$titulo = 'Vender';
$subtitulo = 'Toque nos produtos para adicionar';
$ativo = 'vender';
$scripts = ['vender.js'];
include 'layout/inicio.php';
?>
<div class="pdv">
    <section class="min-w-0">
        <div class="barra-filtros mb-2">
            <div class="busca"><i class="bi bi-upc-scan"></i><input class="form-control" id="buscaPdv" placeholder="Buscar produto ou código de barras" autocomplete="off" autofocus></div>
        </div>
        <div class="chips mb-3" id="filtroCategoria">
            <button type="button" class="chip ativo" data-cat="">Todas</button>
            <button type="button" class="chip" data-cat="promo"><i class="bi bi-lightning-charge"></i> Em promoção</button>
            <?php foreach ($categorias as $id => $nome): ?><button type="button" class="chip" data-cat="<?= $id ?>"><?= e($nome) ?></button><?php endforeach; ?>
        </div>
        <div class="vitrine" id="vitrine"></div>
        <div class="cartao vazio mt-2" id="semProduto" style="display:none"><i class="bi bi-search"></i><b>Nenhum produto</b>Tente outro nome ou categoria.</div>
    </section>

    <aside class="cartao pdv-carrinho" id="carrinho">
        <div class="cartao-titulo">
            <h3><i class="bi bi-basket"></i> Carrinho <small class="muted" id="qtdItens"></small></h3>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-tom-danger" id="esvaziar">Esvaziar</button>
                <button type="button" class="btn-close so-celular" data-fechar-menu aria-label="Fechar carrinho"></button>
            </div>
        </div>
        <div id="linhas"></div>
        <div id="carrinhoVazio" class="vazio py-4"><i class="bi bi-cart"></i><b>Carrinho vazio</b>Toque em um produto para começar.</div>

        <div id="fechamento">
            <label class="form-label mt-3">Forma de pagamento</label>
            <div class="opcoes" id="formas">
                <?php foreach ($formas as $f): ?>
                    <label><input type="radio" name="forma" value="<?= $f['id'] ?>" data-nome="<?= e(normalizar($f['nome'])) ?>"><span><?= e($f['nome']) ?></span></label>
                <?php endforeach; ?>
            </div>
            <div class="row g-2 mt-2">
                <div class="col-6">
                    <label class="form-label">Desconto (R$)</label>
                    <input class="form-control" id="desconto" inputmode="decimal" placeholder="0,00">
                </div>
                <div class="col-6 d-flex align-items-end gap-2">
                    <button type="button" class="btn btn-claro flex-fill" data-pct="5">5%</button>
                    <button type="button" class="btn btn-claro flex-fill" data-pct="10">10%</button>
                </div>
                <div class="col-12"><div class="form-text">Até <?= ehAdmin($usuario) ? '50% (administrador)' : '10% (operador)' ?>.</div></div>
            </div>
            <div id="blocoDinheiro" class="mt-2" hidden>
                <label class="form-label">Valor recebido</label>
                <input class="form-control" id="recebido" inputmode="decimal" placeholder="0,00">
                <div class="d-flex gap-2 mt-2" id="atalhosValor"></div>
            </div>

            <div class="totais mt-3">
                <div><span>Subtotal</span><span id="tBruto">R$ 0,00</span></div>
                <div id="linhaPromo" hidden><span class="verde"><i class="bi bi-lightning-charge"></i> Promoção de validade</span><span class="verde" id="tPromo"></span></div>
                <div id="linhaDesc" hidden><span>Desconto</span><span id="tDesc"></span></div>
                <div class="total"><span>Total</span><span id="tTotal">R$ 0,00</span></div>
                <div id="linhaTroco" hidden><span>Troco</span><b class="verde" id="tTroco"></b></div>
            </div>
            <div class="aviso tom-danger mt-3" id="erro" hidden><i class="bi bi-exclamation-octagon-fill"></i><div></div></div>
            <button type="button" class="btn btn-success btn-lg w-100 mt-3" id="confirmar"><i class="bi bi-check2-circle"></i> <span>Confirmar venda</span></button>
        </div>
    </aside>
</div>

<button type="button" class="btn btn-primary btn-lg barra-carrinho so-celular justify-content-between" id="abrirCarrinho" aria-label="Abrir carrinho" hidden>
    <span><i class="bi bi-basket"></i> <span id="bcQtd"></span></span><span id="bcTotal"></span>
</button>
<script>
window.ZEN_PDV = {
  produtos: <?= json_encode($vitrine, JSON_UNESCAPED_UNICODE) ?>,
  inicial: <?= (int) ($_GET['produto'] ?? 0) ?>,
  admin: <?= ehAdmin($usuario) ? 'true' : 'false' ?>,
};
</script>
<?php include 'layout/fim.php'; ?>
