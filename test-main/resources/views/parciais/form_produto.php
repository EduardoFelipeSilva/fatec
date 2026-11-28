<?php
// Formulário de produto (cadastro e edição), com prévia do lucro e prazos rápidos de validade.
$p = $_SESSION['form_produto'] ?? $produto ?? [];
unset($_SESSION['form_produto']);
$v = fn($k, $padrao = '') => e($p[$k] ?? $padrao);
$sel = fn($k, $id) => (string) ($p[$k] ?? '') === (string) $id ? 'selected' : '';
$opc = ['categoria' => CadastroDao::opcoes('categoria'), 'tipo' => CadastroDao::opcoes('tipo'), 'marca' => CadastroDao::opcoes('marca'), 'fornecedor' => CadastroDao::opcoes('fornecedor')];
?>
<form method="post" action="../controller/controllerProduto.php" class="row g-3" id="formProduto">
    <?= csrfCampo() ?>
    <input type="hidden" name="acao" value="<?= $editando ? 'Update' : 'Salvar' ?>">
    <?php if ($editando): ?><input type="hidden" name="id" value="<?= (int) $p['id_produto'] ?>"><?php endif; ?>
    <div class="col-lg-8">
        <div class="cartao">
            <div class="cartao-titulo"><h3>Informações</h3></div>
            <div class="row g-3">
                <div class="col-md-8"><label class="form-label">Nome *</label><input class="form-control" name="nome" maxlength="100" required value="<?= $v('nome') ?>" placeholder="Ex.: Banana Prata"></div>
                <div class="col-md-4"><label class="form-label">Código de barras</label><input class="form-control" name="codigo_barras" maxlength="50" value="<?= $v('codigo_barras') ?>" placeholder="EAN (opcional)"></div>
                <div class="col-6 col-md-4"><label class="form-label">Preço de venda *</label><div class="input-group"><span class="input-group-text">R$</span><input class="form-control" name="preco" id="preco" inputmode="decimal" required value="<?= $v('preco') ?>" placeholder="0,00"></div></div>
                <div class="col-6 col-md-4"><label class="form-label">Custo *</label><div class="input-group"><span class="input-group-text">R$</span><input class="form-control" name="custo" id="custo" inputmode="decimal" required value="<?= $v('custo') ?>" placeholder="0,00"></div></div>
                <div class="col-md-4"><div class="previa h-100 d-flex align-items-center justify-content-between" id="previaLucro"><div><small class="muted d-block">Lucro por unidade</small><b id="lucro">R$ 0,00</b></div><div class="text-end"><small class="muted d-block">Margem</small><b id="margem">0%</b></div></div></div>
                <div class="col-12"><label class="form-label">Descrição</label><textarea class="form-control" name="descricao" rows="2" maxlength="300" placeholder="Detalhes do produto (opcional)"><?= $v('descricao') ?></textarea></div>
            </div>
        </div>
        <div class="cartao">
            <div class="cartao-titulo"><h3>Classificação</h3></div>
            <div class="row g-3">
                <?php foreach (['categoria' => 'Categoria *', 'tipo' => 'Tipo (unidade) *', 'marca' => 'Marca', 'fornecedor' => 'Fornecedor'] as $k => $rot): ?>
                    <div class="col-md-6">
                        <label class="form-label"><?= $rot ?></label>
                        <select class="form-select" name="id_<?= $k ?>" <?= str_contains($rot, '*') ? 'required' : '' ?>>
                            <option value="">Selecione</option>
                            <?php foreach ($opc[$k] as $o): ?><option value="<?= $o['id'] ?>" <?= $sel("id_$k", $o['id']) ?>><?= e($o['nome']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="cartao">
            <div class="cartao-titulo"><h3>Controle de estoque</h3></div>
            <label class="form-label">Estoque mínimo</label>
            <input class="form-control" type="number" min="0" name="estoque_minimo" value="<?= $v('estoque_minimo', 30) ?>">
            <div class="form-text mb-3">Abaixo dessa quantidade o produto entra na lista de reposição.</div>
            <label class="form-label">Validade padrão (dias)</label>
            <input class="form-control" type="number" min="1" max="3650" name="validade_dias" id="validadeDias" value="<?= $v('validade_dias') ?>" placeholder="Não perecível">
            <div class="prazos" id="prazos">
                <?php foreach (['' => 'Não vence', 1 => '1 dia', 3 => '3', 7 => '7', 15 => '15', 30 => '30', 90 => '90', 180 => '180'] as $d => $r): ?>
                    <button type="button" data-dias="<?= $d ?>"><?= $r ?></button>
                <?php endforeach; ?>
            </div>
            <div class="form-text">Na entrada no estoque, a validade já vem preenchida com hoje + esse prazo. Deixe em branco se o produto não vence.</div>
        </div>
        <div class="cartao">
            <button class="btn btn-primary btn-lg w-100" type="submit"><i class="bi bi-check2-circle"></i> <?= $editando ? 'Salvar alterações' : 'Cadastrar produto' ?></button>
            <?php if (!$editando): ?>
                <button class="btn btn-suave w-100 mt-2" type="submit" name="depois" value="estoque"><i class="bi bi-box-arrow-in-down"></i> Cadastrar e dar entrada</button>
            <?php endif; ?>
            <a href="produtos.php" class="btn btn-claro w-100 mt-2">Cancelar</a>
        </div>
    </div>
</form>
<script>
(function () {
  const n = (v) => parseFloat(String(v).replace(/\./g, '').replace(',', '.')) || 0;
  const real = (v) => v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
  const preco = document.getElementById('preco'), custo = document.getElementById('custo');
  const conv = (v) => (String(v).includes(',') ? n(v) : parseFloat(v) || 0);
  const atualizar = () => {
    const p = conv(preco.value), c = conv(custo.value), l = p - c;
    document.getElementById('lucro').textContent = real(l);
    document.getElementById('margem').textContent = (p > 0 ? Math.round(l / p * 100) : 0) + '%';
    document.getElementById('previaLucro').className = 'previa h-100 d-flex align-items-center justify-content-between ' + (l < 0 ? 'tom-danger' : p > 0 ? 'tom-success' : '');
  };
  preco.addEventListener('input', atualizar); custo.addEventListener('input', atualizar); atualizar();
  const dias = document.getElementById('validadeDias');
  const marcar = () => document.querySelectorAll('#prazos button').forEach((b) => b.classList.toggle('ativo', b.dataset.dias === dias.value));
  document.getElementById('prazos').addEventListener('click', (ev) => { const b = ev.target.closest('button'); if (b) { dias.value = b.dataset.dias; marcar(); } });
  dias.addEventListener('input', marcar); marcar();
})();
</script>
