<?php
// Usuários (só administrador): libera cadastros pendentes, bloqueia acesso e define quem é administrador.
require_once '../lib/app.php';
$usuario = exigirAdmin();
$lista = UsuarioDao::listar();
$c = UsuarioDao::contagem();
$titulo = 'Usuários e acessos';
$subtitulo = 'Liberação e níveis de acesso';
$ativo = 'usuarios';
include 'layout/inicio.php';
$acao = function ($id, $tipo, $rotulo, $classe, $ic, $confirmar = '') { ?>
    <form method="post" action="../controller/controllerUsuario.php" <?= $confirmar ? 'data-confirmar="' . e($confirmar) . '" data-botao="' . e($rotulo) . '"' : '' ?>>
        <?= csrfCampo() ?><input type="hidden" name="acao" value="Acesso"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="tipo" value="<?= $tipo ?>">
        <button class="btn btn-sm <?= $classe ?> w-100"><i class="bi bi-<?= $ic ?>"></i> <?= $rotulo ?></button>
    </form>
<?php };
?>
<div class="grade-4 mb-3">
    <div class="stat"><div class="ic tom-purple"><i class="bi bi-people"></i></div><div class="num"><?= (int) $c['total'] ?></div><div class="rot">Usuários</div></div>
    <div class="stat"><div class="ic tom-warning"><i class="bi bi-hourglass"></i></div><div class="num"><?= (int) $c['pendentes'] ?></div><div class="rot">Pendentes</div></div>
    <div class="stat"><div class="ic tom-success"><i class="bi bi-check2-circle"></i></div><div class="num"><?= (int) $c['ativos'] ?></div><div class="rot">Ativos</div></div>
    <div class="stat"><div class="ic tom-info"><i class="bi bi-shield-check"></i></div><div class="num"><?= (int) $c['admins'] ?></div><div class="rot">Administradores</div></div>
</div>
<div class="barra-filtros"><div class="busca"><i class="bi bi-search"></i><input class="form-control" data-filtrar="#usuarios" placeholder="Buscar por nome ou email"></div></div>
<div class="grade" id="usuarios">
<?php foreach ($lista as $u):
    $eu = (int) $u['id_user'] === (int) $usuario['id_user'];
    $st = (int) $u['id_status'];
    $adm = (int) $u['nivel_acesso'] === NIVEL_ADMIN; ?>
    <div class="item <?= $st === STATUS_PENDENTE ? 'borda-warning' : ($st === STATUS_BLOQUEADO ? 'borda-danger' : '') ?>" data-busca="<?= e($u['nome'] . ' ' . $u['email']) ?>">
        <div class="item-topo">
            <span class="avatar" style="width:46px;height:46px;border-radius:14px"><?= e(iniciais($u['nome'])) ?></span>
            <div class="flex-grow-1 min-w-0"><h3><?= e(mb_convert_case($u['nome'], MB_CASE_TITLE)) ?><?= $eu ? ' <small class="muted">(você)</small>' : '' ?></h3><div class="sub text-truncate"><?= e($u['email']) ?></div></div>
        </div>
        <div class="tags">
            <span class="pill tom-<?= $st === STATUS_ATIVO ? 'success' : ($st === STATUS_PENDENTE ? 'warning' : 'danger') ?>"><?= $st === STATUS_ATIVO ? 'Ativo' : ($st === STATUS_PENDENTE ? 'Pendente' : 'Bloqueado') ?></span>
            <span class="pill tom-<?= $adm ? 'purple' : 'muted' ?>"><i class="bi bi-<?= $adm ? 'shield-check' : 'person' ?>"></i> <?= $adm ? 'Administrador' : 'Operador' ?></span>
            <?php if ($u['cargo']): ?><span class="pill tom-muted"><?= e($u['cargo']) ?></span><?php endif; ?>
            <?php if ($u['created_at']): ?><span class="pill tom-muted">desde <?= dataBR($u['created_at']) ?></span><?php endif; ?>
        </div>
        <?php if (!$eu): ?>
            <div class="d-grid gap-2" style="grid-template-columns:1fr 1fr">
                <?php if ($st === STATUS_PENDENTE): ?>
                    <?php $acao($u['id_user'], 'liberar', 'Liberar', 'btn-success', 'check2'); ?>
                    <?php $acao($u['id_user'], 'recusar', 'Recusar', 'btn-tom-danger', 'x', 'Recusar e apagar o cadastro de ' . $u['nome'] . '?'); ?>
                <?php elseif ($st === STATUS_BLOQUEADO): ?>
                    <?php $acao($u['id_user'], 'desbloquear', 'Desbloquear', 'btn-tom-success', 'unlock'); ?>
                <?php else: ?>
                    <?php $acao($u['id_user'], 'bloquear', 'Bloquear', 'btn-tom-danger', 'lock', 'Bloquear o acesso de ' . $u['nome'] . '?'); ?>
                    <?php $acao($u['id_user'], $adm ? 'operador' : 'admin', $adm ? 'Tornar operador' : 'Tornar admin', 'btn-suave', $adm ? 'person' : 'shield-check'); ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
</div>
<div class="cartao vazio" id="semResultado" style="display:none"><i class="bi bi-search"></i><b>Ninguém encontrado</b></div>
<p class="muted mt-3" style="font-size:.85rem"><i class="bi bi-info-circle"></i> Operador vende com até 10% de desconto. Administrador pode dar até 50%, vender abaixo do custo, cancelar vendas, liberar usuários e configurar a promoção.</p>
<?php include 'layout/fim.php'; ?>
