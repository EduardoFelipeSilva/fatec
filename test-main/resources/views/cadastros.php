<?php
// Lista genérica de um cadastro auxiliar (?e=categoria, marca, tipo, periodo, armazenamento, fornecedor, forma_pagamento).
require_once '../lib/app.php';
$usuario = exigirLogin();
$chave = $_GET['e'] ?? '';
$c = entidade($chave);
if (!$c) {
    redirecionar('editar.php');
}
$busca = trim($_GET['busca'] ?? '');
$lista = CadastroDao::listar($chave, $busca);
$titulo = $c['titulo'];
$subtitulo = count($lista) . ' cadastrad' . $c['artigo'] . '(s) · ' . $c['descricao'];
$ativo = 'mais';
$acoesTopo = '<a href="cadastro.php?e=' . $chave . '" class="btn btn-suave so-pc"><i class="bi bi-plus-lg"></i> Nov' . $c['artigo'] . ' ' . e($c['singular']) . '</a>';
include 'layout/inicio.php';
$extras = array_slice($c['campos'], 1);
?>
<div class="barra-filtros">
    <a href="editar.php" class="btn btn-claro btn-icone" aria-label="Voltar"><i class="bi bi-arrow-left"></i></a>
    <div class="busca flex-grow-1"><i class="bi bi-search"></i><input class="form-control" data-filtrar="#lista" placeholder="Buscar <?= e(mb_strtolower($c['titulo'])) ?>" value="<?= e($busca) ?>"></div>
</div>
<?php if (!$lista): ?>
    <div class="cartao vazio"><i class="bi bi-<?= $c['icone'] ?>"></i><b>Nenhum<?= $c['artigo'] === 'a' ? 'a' : '' ?> <?= e($c['singular']) ?> ainda</b>Toque em “Nov<?= $c['artigo'] ?>” para cadastrar.</div>
<?php endif; ?>
<div class="grade" id="lista">
<?php foreach ($lista as $r):
    $ocupado = $chave === 'armazenamento' ? (int) Conexao::valor('SELECT COALESCE(SUM(quantidade),0) FROM estoque WHERE id_armazenamento = ?', [$r['id']]) : null; ?>
    <div class="item" data-busca="<?= e(implode(' ', array_map(fn($f) => $r[$f['nome']] ?? '', $c['campos']))) ?>">
        <div class="item-topo align-items-center">
            <div class="item-ic tom-<?= $c['tom'] ?>"><i class="bi bi-<?= $c['icone'] ?>"></i></div>
            <div class="flex-grow-1 min-w-0">
                <h3 class="text-truncate"><?= e($r['nome']) ?></h3>
                <div class="sub"><?= (int) $r['em_uso'] ?> <?= e($c['usado_em'][0][2]) ?></div>
            </div>
        </div>
        <?php if ($extras): ?>
            <div class="tags">
                <?php foreach ($extras as $f): if (($r[$f['nome']] ?? '') === '' || $r[$f['nome']] === null || $f['nome'] === 'capacidade') continue; ?>
                    <span class="pill tom-muted text-truncate" style="max-width:100%"><?= e($f['rotulo']) ?>: <?= e($r[$f['nome']]) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($ocupado !== null):
            $cap = max(1, (int) $r['capacidade']);
            $uso = round($ocupado / $cap * 100); ?>
            <div>
                <div class="d-flex justify-content-between" style="font-size:.8rem"><span class="muted">Ocupação</span><b<?= $uso > 100 ? ' style="color:var(--danger)"' : '' ?>><?= $ocupado ?> / <?= (int) $r['capacidade'] ?> (<?= $uso ?>%)<?= $uso > 100 ? ' · acima da capacidade' : '' ?></b></div>
                <div class="barra mt-1"><span style="width:<?= min(100, $uso) ?>%;background:var(--<?= $uso >= 90 ? 'danger' : ($uso >= 70 ? 'warning' : 'success') ?>)"></span></div>
            </div>
        <?php endif; ?>
        <div class="acoes">
            <a class="btn btn-tom-info btn-sm" href="cadastro.php?e=<?= $chave ?>&id=<?= $r['id'] ?>"><i class="bi bi-pencil"></i> Editar</a>
            <form method="post" action="../controller/controllerCadastro.php" data-confirmar="Excluir <?= $c['artigo'] ?> <?= e($c['singular']) ?> “<?= e($r['nome']) ?>”?" data-botao="Excluir" class="d-flex">
                <?= csrfCampo() ?><input type="hidden" name="entidade" value="<?= $chave ?>"><input type="hidden" name="acao" value="Delete"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                <button class="btn btn-tom-danger btn-sm btn-icone" <?= $r['em_uso'] ? 'disabled title="Em uso, não pode ser excluíd' . $c['artigo'] . '"' : 'title="Excluir"' ?> aria-label="Excluir <?= e($r['nome']) ?>"><i class="bi bi-trash3"></i></button>
            </form>
        </div>
    </div>
<?php endforeach; ?>
</div>
<?php if ($lista): ?><div class="cartao vazio" id="semResultado" style="display:none"><i class="bi bi-search"></i><b>Nada encontrado</b>Tente outro nome.</div><?php endif; ?>
<a href="cadastro.php?e=<?= $chave ?>" class="btn btn-primary btn-lg so-celular" style="position:fixed;right:16px;bottom:84px;z-index:1025;border-radius:18px;box-shadow:var(--sombra-forte)"><i class="bi bi-plus-lg"></i> Nov<?= $c['artigo'] ?></a>
<?php include 'layout/fim.php'; ?>
