<?php
// Topo de todas as páginas logadas: menu lateral (computador), barra de abas
// (celular), cabeçalho com o sino de validades e o menu da conta.
// Variáveis: $titulo, $subtitulo, $ativo (item do menu), $acoesTopo (HTML opcional).
$usuario = $usuario ?? exigirLogin();
$avisosValidade = ValidadeDao::contarAvisos();
$pendentes = ehAdmin($usuario) ? (int) UsuarioDao::contagem()['pendentes'] : 0;
$ativo = $ativo ?? '';
$fotoUsuario = (!empty($usuario['foto']) && is_file(__DIR__ . '/../' . ltrim(str_replace('../', '', $usuario['foto']), '/'))) ? $usuario['foto'] : null;

$menu = [
    'Principal' => [
        ['inicio', 'index.php', 'house-door', 'Início'],
        ['vender', 'vender.php', 'cart3', 'Vender'],
        ['vendas', 'vendas.php', 'receipt', 'Vendas'],
    ],
    'Estoque' => [
        ['produtos', 'produtos.php', 'tags', 'Produtos'],
        ['estoque', 'estoque.php', 'box-seam', 'Estoque'],
        ['validades', 'validades.php', 'hourglass-split', 'Validades', $avisosValidade],
        ['reposicao', 'reposicao.php', 'cart-plus', 'Reposição'],
        ['movimentacoes', 'movimentacoes.php', 'arrow-left-right', 'Movimentações'],
    ],
    'Gestão' => [
        ['relatorios', 'relatorios.php', 'bar-chart-line', 'Relatórios'],
        ['mais', 'editar.php', 'grid', 'Cadastros'],
    ],
];
if (ehAdmin($usuario)) {
    $menu['Gestão'][] = ['usuarios', 'usuarios.php', 'people', 'Usuários', $pendentes];
}
$menu['Gestão'][] = ['ajuda', 'ajuda.php', 'question-circle', 'Ajuda'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#6f42c1">
    <title><?= e($titulo ?? 'ZenEstoque') ?> · ZenEstoque</title>
    <link rel="icon" href="../public/Logo/icone.png" type="image/png">
    <script>
        // Tema e fonte salvos antes de desenhar a página (sem "piscar")
        try {
            document.documentElement.dataset.theme = localStorage.getItem('zen-tema') || 'light';
            document.documentElement.dataset.fonte = localStorage.getItem('zen-fonte') || 'normal';
        } catch (e) {}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="../vendor/bootstrap-icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/zen.css?v=4">
</head>
<body data-csrf="<?= csrfToken() ?>">

<aside class="zen-sidebar" id="menuLateral" aria-label="Menu principal">
    <a class="zen-brand" href="index.php">
        <img src="../public/Logo/icone.png" alt="">
        <span><b>ZenEstoque</b><small>Estoque, caixa e validade</small></span>
    </a>
    <nav class="zen-nav">
        <?php foreach ($menu as $zenGrupo => $zenItens): ?>
            <div class="grupo"><?= e($zenGrupo) ?></div>
            <?php foreach ($zenItens as $zenIt): ?>
                <a href="<?= $zenIt[1] ?>" class="<?= $ativo === $zenIt[0] ? 'ativo' : '' ?>">
                    <i class="bi bi-<?= $zenIt[2] ?>"></i><?= e($zenIt[3]) ?>
                    <?php if (!empty($zenIt[4])): ?><span class="contador"><?= (int) $zenIt[4] ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
    <button class="zen-user" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <span class="avatar"><?php if ($fotoUsuario): ?><img src="<?= e($fotoUsuario) ?>" alt=""><?php else: ?><?= e(iniciais($usuario['nome'])) ?><?php endif; ?></span>
        <span class="min-w-0 flex-grow-1">
            <b class="d-block text-truncate" style="font-size:.9rem"><?= e(mb_convert_case($usuario['nome'], MB_CASE_TITLE)) ?></b>
            <small class="muted"><?= ehAdmin($usuario) ? 'Administrador' : 'Operador' ?></small>
        </span>
        <i class="bi bi-three-dots-vertical muted"></i>
    </button>
    <?php include __DIR__ . '/menu_conta.php'; ?>
</aside>
<div class="zen-backdrop" data-fechar-menu></div>

<div class="zen-main">
    <header class="zen-topbar">
        <button class="icone-btn btn-menu" type="button" data-abrir-menu aria-label="Abrir menu"><i class="bi bi-list"></i></button>
        <div class="titulo">
            <h1><?= e($titulo ?? '') ?></h1>
            <?php if (!empty($subtitulo)): ?><p><?= e($subtitulo) ?></p><?php endif; ?>
        </div>
        <?= $acoesTopo ?? '' ?>
        <?php if ($ativo !== 'vender'): ?>
            <a href="vender.php" class="btn btn-primary so-pc"><i class="bi bi-cart3"></i> Vender</a>
        <?php endif; ?>
        <?php if ($ativo !== 'validades'): ?>
            <a href="validades.php" class="icone-btn" aria-label="<?= $avisosValidade ?> avisos de validade" title="Avisos de validade">
                <i class="bi bi-bell"></i>
                <?php if ($avisosValidade): ?><span class="badge-num"><?= $avisosValidade > 99 ? '99+' : $avisosValidade ?></span><?php endif; ?>
            </a>
        <?php endif; ?>
        <div class="dropdown">
            <button class="icone-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu da conta" style="font-weight:800">
                <?php if ($fotoUsuario): ?><span class="avatar" style="width:100%;height:100%;border-radius:12px"><img src="<?= e($fotoUsuario) ?>" alt=""></span><?php else: ?><?= e(iniciais($usuario['nome'])) ?><?php endif; ?>
            </button>
            <?php include __DIR__ . '/menu_conta.php'; ?>
        </div>
    </header>

    <main class="zen-content">
        <?php foreach (pegarFlashes() as $flashMsg): ?>
            <div class="aviso toast-zen tom-<?= $flashMsg['tipo'] === 'erro' ? 'danger' : ($flashMsg['tipo'] === 'info' ? 'info' : 'success') ?>" role="alert" data-toast>
                <i class="bi bi-<?= $flashMsg['tipo'] === 'erro' ? 'exclamation-octagon-fill' : 'check-circle-fill' ?>"></i>
                <div class="flex-grow-1" style="white-space:pre-line"><?= e($flashMsg['mensagem']) ?></div>
                <button type="button" class="btn-close btn-sm" data-fechar-toast aria-label="Fechar"></button>
            </div>
        <?php endforeach; ?>
