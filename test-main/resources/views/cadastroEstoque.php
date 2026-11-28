<?php
// Entrada de mercadoria: produto, local, quantidade e validade (preenchida
// com o prazo padrão do produto). Validade diferente vira outro lote.
require_once '../lib/app.php';
$usuario = exigirLogin();
$form = $_SESSION['form_estoque'] ?? [];
unset($_SESSION['form_estoque']);
$produtos = ProdutoDao::opcoesSelect();
$locais = EstoqueDao::locais();
$lotes = Conexao::linhas('SELECT id_produto, id_armazenamento, data_validade, lote, quantidade FROM estoque WHERE quantidade > 0');
$idProduto = (int) ($form['idProduto'] ?? $_GET['produto'] ?? 0);
$titulo = 'Entrada no estoque';
$subtitulo = 'Receber mercadoria';
$ativo = 'estoque';
include 'layout/inicio.php';
?>
<form method="post" action="../controller/controllerEstoque.php" class="row g-3" id="formEntrada">
    <?= csrfCampo() ?><input type="hidden" name="acao" value="Salvar"><input type="hidden" name="voltar" value="../views/estoque.php">
    <div class="col-lg-7">
        <div class="cartao">
            <div class="cartao-titulo"><h3>Mercadoria</h3></div>
            <div class="mb-3">
                <label class="form-label">Produto *</label>
                <select class="form-select" name="idProduto" id="produto" required>
                    <option value="">Selecione o produto</option>
                    <?php foreach ($produtos as $p): ?>
                        <option value="<?= $p['id_produto'] ?>" data-dias="<?= (int) $p['validade_dias'] ?>" data-custo="<?= $p['custo'] ?>" <?= $idProduto === (int) $p['id_produto'] ? 'selected' : '' ?>><?= e($p['nome']) ?><?= $p['validade_dias'] ? ' · validade ' . (int) $p['validade_dias'] . 'd' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Local de armazenamento *</label>
                <select class="form-select" name="idArmazenamento" id="local" required>
                    <option value="">Selecione o armazenamento</option>
                    <?php foreach ($locais as $l): ?>
                        <option value="<?= $l['id_armazenamento'] ?>" data-livre="<?= max(0, $l['capacidade'] - $l['ocupacao']) ?>" <?= (int) ($form['idArmazenamento'] ?? 0) === (int) $l['id_armazenamento'] ? 'selected' : '' ?>><?= e($l['nome']) ?><?= $l['local'] ? ' · ' . e($l['local']) : '' ?> (<?= max(0, $l['capacidade'] - $l['ocupacao']) ?> livres)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="row g-3">
                <div class="col-sm-4">
                    <label class="form-label">Quantidade *</label>
                    <input class="form-control" type="number" name="quantidade" id="quantidade" min="1" required value="<?= e($form['quantidade'] ?? 1) ?>">
                </div>
                <div class="col-sm-4">
                    <label class="form-label">Validade</label>
                    <input class="form-control" type="date" name="validade" id="validade" min="<?= hojeISO() ?>" value="<?= e($form['validade'] ?? '') ?>">
                    <div class="form-text" id="dicaValidade">Deixe vazio se não vence.</div>
                </div>
                <div class="col-sm-4">
                    <label class="form-label">Lote</label>
                    <input class="form-control" name="lote" maxlength="40" placeholder="Automático" value="<?= e($form['lote'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Observação</label>
                    <input class="form-control" name="observacao" maxlength="150" placeholder="Ex.: nota fiscal 1234 (opcional)" value="<?= e($form['observacao'] ?? '') ?>">
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="cartao">
            <div class="cartao-titulo"><h3>Resumo</h3></div>
            <div id="resumo" class="d-grid gap-2" style="font-size:.9rem"></div>
            <button class="btn btn-primary btn-lg w-100 mt-3" type="submit"><i class="bi bi-box-arrow-in-down"></i> Adicionar ao estoque</button>
            <a href="estoque.php" class="btn btn-claro w-100 mt-2">Cancelar</a>
        </div>
    </div>
</form>
<script>
(function () {
  const lotes = <?= json_encode($lotes) ?>;
  const $ = (id) => document.getElementById(id);
  const hoje = new Date();
  const iso = (d) => d.toISOString().slice(0, 10);
  const br = (s) => s ? s.split('-').reverse().join('/') : '—';
  const real = (v) => v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
  let ultimoProduto = $('produto').value;
  const prazo = () => +($('produto').selectedOptions[0]?.dataset.dias || 0);
  const preencher = (forcar) => {
    const d = prazo();
    if (d && (forcar || !$('validade').value)) {
      const v = new Date(hoje.getFullYear(), hoje.getMonth(), hoje.getDate() + d);
      $('validade').value = `${v.getFullYear()}-${String(v.getMonth() + 1).padStart(2, '0')}-${String(v.getDate()).padStart(2, '0')}`;
    }
    if (!d && forcar) $('validade').value = '';
    $('dicaValidade').textContent = d ? `Padrão do produto: ${d} dia(s). Pode mudar.` : 'Este produto não tem validade padrão.';
  };
  const resumo = () => {
    const p = $('produto').value, l = $('local').value, v = $('validade').value || null, q = +$('quantidade').value || 0;
    const linhas = [];
    if (p && l) {
      const mesmo = lotes.find((x) => x.id_produto == p && x.id_armazenamento == l && (x.data_validade || null) === v);
      const outros = lotes.filter((x) => x.id_produto == p && x.id_armazenamento == l && (x.data_validade || null) !== v);
      const total = lotes.filter((x) => x.id_produto == p).reduce((s, x) => s + +x.quantidade, 0);
      if (mesmo) linhas.push(['bi-box-seam', 'Já neste lote', `${mesmo.quantidade} un. (${mesmo.lote || 'sem código'})`]);
      else if (outros.length) linhas.push(['bi-diagram-3', 'Validade nova: vira outro lote', `${outros.reduce((s, x) => s + +x.quantidade, 0)} un. em outros lotes`]);
      else linhas.push(['bi-stars', 'Lote novo neste local', '']);
      linhas.push(['bi-plus-circle', 'Entrada', `+${q} un.`]);
      linhas.push(['bi-check2-circle', 'Saldo deste lote', `${(mesmo ? +mesmo.quantidade : 0) + q} un.`]);
      linhas.push(['bi-boxes', 'Total do produto depois', `${total + q} un.`]);
      linhas.push(['bi-calendar-event', 'Validade', br(v)]);
      const livre = +$('local').selectedOptions[0].dataset.livre;
      if (q > livre) linhas.push(['bi-exclamation-triangle text-warning', 'Atenção', `o local só tem ${livre} lugares livres`]);
      const custo = +$('produto').selectedOptions[0].dataset.custo || 0;
      linhas.push(['bi-cash', 'Custo da entrada', real(custo * q)]);
    }
    $('resumo').innerHTML = linhas.length ? linhas.map(([i, a, b]) => `<div class="d-flex justify-content-between gap-2"><span class="muted"><i class="bi ${i}"></i> ${a}</span><b>${b}</b></div>`).join('')
      : '<div class="vazio py-3"><i class="bi bi-box-arrow-in-down"></i>Escolha o produto e o local.</div>';
  };
  $('produto').addEventListener('change', () => { preencher(true); ultimoProduto = $('produto').value; resumo(); });
  ['local', 'quantidade', 'validade'].forEach((id) => $(id).addEventListener('input', resumo));
  preencher(false); resumo();
})();
</script>
<?php include 'layout/fim.php'; ?>
