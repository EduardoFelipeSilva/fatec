<?php
// Formulário genérico de cadastro/edição dos cadastros auxiliares.
require_once '../lib/app.php';
$usuario = exigirLogin();
$chave = $_GET['e'] ?? '';
$c = entidade($chave);
if (!$c) {
    redirecionar('editar.php');
}
$id = (int) ($_GET['id'] ?? 0);
$registro = $id ? CadastroDao::buscar($chave, $id) : [];
if ($id && !$registro) {
    flash('erro', ucfirst($c['singular']) . ' não encontrad' . $c['artigo'] . '.');
    redirecionar("cadastros.php?e=$chave");
}
$dados = $_SESSION['form_cadastro'] ?? $registro;
unset($_SESSION['form_cadastro']);
$titulo = ($id ? 'Editar ' : 'Nov' . $c['artigo'] . ' ') . $c['singular'];
$subtitulo = $c['titulo'];
$ativo = 'mais';
include 'layout/inicio.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-7 col-xl-6">
        <form method="post" action="../controller/controllerCadastro.php" class="cartao">
            <div class="cartao-titulo">
                <div class="d-flex align-items-center gap-2"><span class="item-ic tom-<?= $c['tom'] ?>" style="width:42px;height:42px"><i class="bi bi-<?= $c['icone'] ?>"></i></span><h3><?= e(ucfirst($titulo)) ?></h3></div>
            </div>
            <?= csrfCampo() ?>
            <input type="hidden" name="entidade" value="<?= $chave ?>">
            <input type="hidden" name="acao" value="<?= $id ? 'Update' : 'Salvar' ?>">
            <?php if ($id): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
            <div class="row g-3">
                <?php foreach ($c['campos'] as $i => $f): ?>
                    <div class="<?= $i === 0 || count($c['campos']) === 1 ? 'col-12' : 'col-md-6' ?>">
                        <label class="form-label" for="f_<?= $f['nome'] ?>"><?= e($f['rotulo']) ?><?= !empty($f['obrigatorio']) ? ' *' : '' ?></label>
                        <input class="form-control" id="f_<?= $f['nome'] ?>" name="<?= $f['nome'] ?>" type="<?= $f['tipo'] ?? 'text' ?>"
                            <?= isset($f['max']) ? 'maxlength="' . $f['max'] . '"' : '' ?> <?= isset($f['min']) ? 'min="' . $f['min'] . '"' : '' ?>
                            <?= ($f['tipo'] ?? '') === 'number' ? 'inputmode="numeric"' : '' ?> <?= !empty($f['obrigatorio']) ? 'required' : '' ?>
                            <?= $i === 0 ? 'autofocus' : '' ?> placeholder="<?= e($f['placeholder'] ?? '') ?>" value="<?= e($dados[$f['nome']] ?? '') ?>">
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($id && $chave === 'armazenamento'): ?>
                <p class="muted mt-3 mb-0" style="font-size:.85rem"><i class="bi bi-info-circle"></i> A capacidade não pode ficar menor que o que já está guardado neste local.</p>
            <?php endif; ?>
            <div class="d-flex gap-2 mt-4">
                <a href="cadastros.php?e=<?= $chave ?>" class="btn btn-claro flex-grow-1">Cancelar</a>
                <button class="btn btn-primary flex-grow-1"><i class="bi bi-check2"></i> <?= $id ? 'Salvar alterações' : 'Cadastrar' ?></button>
            </div>
        </form>
    </div>
</div>
<?php include 'layout/fim.php'; ?>
