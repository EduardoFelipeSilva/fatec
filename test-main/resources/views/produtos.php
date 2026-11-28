<?php
// Produtos: catálogo em cartões com busca, filtros, ordenação, estoque e validade padrão.
require_once '../lib/app.php';
$usuario = exigirLogin();
$f = [
    'busca' => trim($_GET['busca'] ?? ''),
    'categoria' => (int) ($_GET['categoria'] ?? 0),
    'ordem' => opcao('ordem', array_keys(ProdutoDao::ORDENS), 'recentes'),
    'baixo' => !empty($_GET['baixo']),
    'pereciveis' => !empty($_GET['pereciveis']),
];
$produtos = ProdutoDao::listar($f);
$categorias = CadastroDao::opcoes('categoria');
$titulo = 'Produtos';
$subtitulo = count($produtos) . ' produto(s) no catálogo';
$ativo = 'produtos';
$acoesTopo = '<a href="cadastroProduto.php" class="btn btn-suave so-pc"><i class="bi bi-plus-lg"></i> Novo produto</a>';
$url = fn($mudar) => 'produtos.php?' . http_build_query(array_filter(array_merge($f, $mudar)));
include 'layout/inicio.php';
?>
<form class="barra-filtros" method="get">
    <div class="busca"><i class="bi bi-search"></i><input class="form-control" name="busca" value="<?= e($f['busca']) ?>" placeholder="Buscar por nome, código, marca ou categoria"></div>
    <select class="form-select" name="categoria" style="max-width:220px" onchange="this.form.submit()">
        <option value="">Todas as categorias</option>
        <?php foreach ($categorias as $c): ?><option value="<?= $c['id'] ?>" <?= $f['categoria'] == $c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option><?php endforeach; ?>
    </select>
    <input type="hidden" name="ordem" value="<?= e($f['ordem']) ?>">
    <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i><span class="so-tablet-pc">Buscar</span></button>
</form>
<div class="chips mb-3">
    <?php foreach (['recentes' => 'Recentes', 'nome' => 'Nome', 'preco' => 'Maior preço', 'margem' => 'Maior margem', 'estoque' => 'Menor estoque'] as $k => $r): ?>
        <a class="chip <?= $f['ordem'] === $k ? 'ativo' : '' ?>" href="<?= e($url(['ordem' => $k])) ?>"><?= $r ?></a>
    <?php endforeach; ?>
    <a class="chip <?= $f['pereciveis'] ? 'ativo' : '' ?>" href="<?= e($url(['pereciveis' => !$f['pereciveis']])) ?>"><i class="bi bi-hourglass-split"></i> Perecíveis</a>
    <a class="chip <?= $f['baixo'] ? 'ativo' : '' ?>" href="<?= e($url(['baixo' => !$f['baixo']])) ?>"><i class="bi bi-exclamation-triangle"></i> Abaixo do mínimo</a>
</div>

<?php if (!$produtos): ?>
    <div class="cartao vazio"><i class="bi bi-search"></i><b>Nenhum produto encontrado</b>Tente outro nome ou limpe os filtros.<div class="mt-3"><a href="produtos.php" class="btn btn-claro">Limpar filtros</a></div></div>
<?php endif; ?>

<div class="grade">
<?php foreach ($produtos as $p):
    $margem = $p['preco'] > 0 ? ($p['preco'] - $p['custo']) / $p['preco'] * 100 : 0;
    $baixo = $p['estoque_total'] < $p['estoque_minimo'];
    $faixa = $p['proxima_validade'] ? faixaPorDias(diasAte($p['proxima_validade'])) : null; ?>
    <div class="item">
        <div class="item-topo">
            <div class="item-ic tom-purple"><i class="bi bi-tag"></i></div>
            <div class="flex-grow-1 min-w-0">
                <h3><?= e($p['nome']) ?></h3>
                <div class="sub"><?= e($p['marca'] ?: 'Sem marca') ?> · <?= e($p['tipo'] ?: '—') ?></div>
            </div>
            <div class="text-end"><div class="preco"><?= dinheiro($p['preco']) ?></div><small class="muted">preço</small></div>
        </div>
        <div class="tags">
            <span class="pill tom-muted"><?= e($p['categoria'] ?: 'Sem categoria') ?></span>
            <?php if ($p['validade_dias']): ?><span class="pill tom-info"><i class="bi bi-hourglass-split"></i> Validade <?= (int) $p['validade_dias'] ?>d</span><?php endif; ?>
            <span class="pill tom-<?= $baixo ? 'warning' : 'success' ?>"><i class="bi bi-box-seam"></i> <?= (int) $p['estoque_total'] ?> em estoque</span>
            <?php if ($faixa && $faixa['chave'] !== 'verde'): ?><span class="pill tom-<?= $faixa['tom'] ?>"><?= textoDias(diasAte($p['proxima_validade'])) ?></span><?php endif; ?>
        </div>
        <div class="numeros">
            <div><small>Custo</small><b><?= dinheiro($p['custo']) ?></b></div>
            <div><small>Lucro</small><b style="color:var(--success)"><?= dinheiro($p['preco'] - $p['custo']) ?></b></div>
            <div><small>Margem</small><b><?= pct($margem) ?></b></div>
        </div>
        <div class="acoes">
            <a class="btn btn-suave btn-sm" href="cadastroEstoque.php?produto=<?= $p['id_produto'] ?>"><i class="bi bi-box-arrow-in-down"></i> Entrada</a>
            <a class="btn btn-claro btn-sm" href="estoque.php?busca=<?= urlencode($p['nome']) ?>"><i class="bi bi-box-seam"></i> Estoque</a>
            <a class="btn btn-tom-info btn-sm btn-icone" href="editarProduto.php?id=<?= $p['id_produto'] ?>" title="Editar" aria-label="Editar <?= e($p['nome']) ?>"><i class="bi bi-pencil"></i></a>
            <form method="post" action="../controller/controllerProduto.php" data-confirmar="Excluir o produto <?= e($p['nome']) ?>?" data-botao="Excluir" class="d-flex">
                <?= csrfCampo() ?><input type="hidden" name="acao" value="Delete"><input type="hidden" name="id" value="<?= $p['id_produto'] ?>">
                <button class="btn btn-tom-danger btn-sm btn-icone" title="Excluir" aria-label="Excluir <?= e($p['nome']) ?>"><i class="bi bi-trash3"></i></button>
            </form>
        </div>
    </div>
<?php endforeach; ?>
</div>
<a href="cadastroProduto.php" class="btn btn-primary btn-lg so-celular" style="position:fixed;right:16px;bottom:84px;z-index:1025;border-radius:18px;box-shadow:var(--sombra-forte)"><i class="bi bi-plus-lg"></i> Novo</a>
<?php include 'layout/fim.php'; ?>
