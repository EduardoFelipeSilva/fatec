<?php
// Cadastros ("Mais"): atalhos para as operações e para cada cadastro auxiliar.
require_once '../lib/app.php';
$usuario = exigirLogin();
$titulo = 'Cadastros';
$subtitulo = 'Tudo o que o sistema usa, em um só lugar';
$ativo = 'mais';
include 'layout/inicio.php';
$operacoes = [
    ['produtos.php', 'tags', 'purple', 'Produtos', ProdutoDao::contar() . ' cadastrados'],
    ['cadastroEstoque.php', 'box-arrow-in-down', 'success', 'Entrada', 'Receber mercadoria'],
    ['validades.php', 'hourglass-split', 'danger', 'Validades', ValidadeDao::contarAvisos() . ' aviso(s)'],
    ['reposicao.php', 'cart-plus', 'warning', 'Reposição', 'Lista de compras'],
    ['movimentacoes.php', 'arrow-left-right', 'info', 'Movimentações', 'Histórico do estoque'],
    ['relatorios.php', 'bar-chart-line', 'purple', 'Relatórios', 'Vendas e exportação'],
];
?>
<div class="secao"><h2>Operações</h2></div>
<div class="atalhos mb-2">
    <?php foreach ($operacoes as [$url, $ic, $tom, $nome, $info]): ?>
        <a class="atalho" href="<?= $url ?>"><div class="ic tom-<?= $tom ?>"><i class="bi bi-<?= $ic ?>"></i></div><b><?= $nome ?></b><small><?= e($info) ?></small></a>
    <?php endforeach; ?>
</div>

<div class="secao"><h2>Cadastros auxiliares</h2></div>
<div class="grade">
    <?php foreach (ENTIDADES as $chave => $c): $n = CadastroDao::contar($chave); ?>
        <a class="item text-reset" href="cadastros.php?e=<?= $chave ?>" style="text-decoration:none">
            <div class="item-topo align-items-center">
                <div class="item-ic tom-<?= $c['tom'] ?>"><i class="bi bi-<?= $c['icone'] ?>"></i></div>
                <div class="flex-grow-1 min-w-0"><h3><?= e($c['titulo']) ?></h3><div class="sub"><?= e($c['descricao']) ?></div></div>
                <span class="pill tom-muted"><?= $n ?></span>
                <i class="bi bi-chevron-right muted"></i>
            </div>
        </a>
    <?php endforeach; ?>
</div>

<div class="secao"><h2>Conta</h2></div>
<div class="grade">
    <a class="item text-reset" href="perfil.php" style="text-decoration:none"><div class="item-topo align-items-center"><div class="item-ic tom-info"><i class="bi bi-person-circle"></i></div><div class="flex-grow-1"><h3>Meu perfil</h3><div class="sub">Dados, foto e senha</div></div><i class="bi bi-chevron-right muted"></i></div></a>
    <?php if (ehAdmin($usuario)): ?>
        <a class="item text-reset" href="usuarios.php" style="text-decoration:none"><div class="item-topo align-items-center"><div class="item-ic tom-purple"><i class="bi bi-people"></i></div><div class="flex-grow-1"><h3>Usuários e acessos</h3><div class="sub">Liberar, bloquear e tornar admin</div></div><i class="bi bi-chevron-right muted"></i></div></a>
    <?php endif; ?>
    <a class="item text-reset" href="ajuda.php" style="text-decoration:none"><div class="item-topo align-items-center"><div class="item-ic tom-success"><i class="bi bi-question-circle"></i></div><div class="flex-grow-1"><h3>Central de ajuda</h3><div class="sub">Passo a passo e dúvidas</div></div><i class="bi bi-chevron-right muted"></i></div></a>
    <a class="item text-reset" href="../controller/logout.php" style="text-decoration:none"><div class="item-topo align-items-center"><div class="item-ic tom-danger"><i class="bi bi-box-arrow-right"></i></div><div class="flex-grow-1"><h3>Sair da conta</h3><div class="sub"><?= e($usuario['email']) ?></div></div><i class="bi bi-chevron-right muted"></i></div></a>
</div>
<?php include 'layout/fim.php'; ?>
