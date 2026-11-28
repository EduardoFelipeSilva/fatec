<?php // Menu da conta (perfil, ajuda, tema escuro, fonte grande, sair) ?>
<div class="dropdown-menu dropdown-menu-end">
    <div class="d-flex align-items-center gap-2 px-2 py-2 mb-1">
        <span class="avatar"><?= e(iniciais($usuario['nome'])) ?></span>
        <div class="min-w-0">
            <b class="d-block text-truncate"><?= e(mb_convert_case($usuario['nome'], MB_CASE_TITLE)) ?></b>
            <small class="muted text-truncate d-block"><?= e($usuario['email']) ?></small>
        </div>
    </div>
    <a class="dropdown-item" href="perfil.php"><i class="bi bi-person-circle"></i> Meu perfil</a>
    <a class="dropdown-item" href="ajuda.php"><i class="bi bi-question-circle"></i> Central de ajuda</a>
    <div class="dropdown-divider"></div>
    <button class="dropdown-item" type="button" data-alternar="tema"><i class="bi bi-moon-stars"></i> Tema escuro <span class="ms-auto form-check form-switch m-0"><input class="form-check-input" type="checkbox" tabindex="-1" data-estado="tema"></span></button>
    <button class="dropdown-item" type="button" data-alternar="fonte"><i class="bi bi-fonts"></i> Fonte grande <span class="ms-auto form-check form-switch m-0"><input class="form-check-input" type="checkbox" tabindex="-1" data-estado="fonte"></span></button>
    <div class="dropdown-divider"></div>
    <a class="dropdown-item" href="../controller/logout.php" style="color:var(--danger)"><i class="bi bi-box-arrow-right"></i> Sair da conta</a>
</div>
