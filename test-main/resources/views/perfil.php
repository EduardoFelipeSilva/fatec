<?php
// Meu perfil: dados pessoais, foto e troca de senha.
require_once '../lib/app.php';
$usuario = exigirLogin();
$titulo = 'Meu perfil';
$subtitulo = 'Seus dados e sua senha';
$ativo = '';
include 'layout/inicio.php';
$adm = ehAdmin($usuario);
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="cartao text-center">
            <span class="avatar mx-auto mb-2" style="width:96px;height:96px;border-radius:30px;font-size:2.4rem"><?php if ($fotoUsuario): ?><img src="<?= e($fotoUsuario) ?>" alt="Sua foto"><?php else: ?><?= e(iniciais($usuario['nome'])) ?><?php endif; ?></span>
            <h2 style="font-size:1.2rem" class="mb-1"><?= e(mb_convert_case($usuario['nome'], MB_CASE_TITLE)) ?></h2>
            <div class="muted text-truncate mb-2"><?= e($usuario['email']) ?></div>
            <div class="d-flex justify-content-center flex-wrap gap-2">
                <span class="pill tom-<?= $adm ? 'purple' : 'muted' ?>"><i class="bi bi-<?= $adm ? 'shield-check' : 'person' ?>"></i> <?= $adm ? 'Administrador' : 'Operador' ?></span>
                <?php if (!empty($usuario['created_at'])): ?><span class="pill tom-muted">desde <?= dataBR($usuario['created_at']) ?></span><?php endif; ?>
            </div>
            <hr>
            <div class="text-start" style="font-size:.88rem">
                <b class="d-block mb-1">O que você pode fazer</b>
                <ul class="text-2 ps-3 mb-0">
                    <li>Vender com até <?= $adm ? '50' : '10' ?>% de desconto</li>
                    <?php if ($adm): ?><li>Vender abaixo do custo e cancelar vendas</li><li>Liberar usuários e configurar a promoção</li>
                    <?php else: ?><li>Cadastrar produtos e dar entrada no estoque</li><li>Pedir a um administrador para cancelar vendas</li><?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <form class="cartao" method="post" action="../controller/controllerUsuario.php" enctype="multipart/form-data">
            <div class="cartao-titulo"><h3><i class="bi bi-person-vcard"></i> Dados pessoais</h3></div>
            <?= csrfCampo() ?><input type="hidden" name="acao" value="UpdatePerfil">
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="nome">Nome *</label><input class="form-control" id="nome" name="nome" required maxlength="100" value="<?= e($usuario['nome']) ?>"></div>
                <div class="col-md-6"><label class="form-label" for="email">Email *</label><input class="form-control" id="email" type="email" name="email" required maxlength="100" value="<?= e($usuario['email']) ?>"></div>
                <div class="col-md-6"><label class="form-label" for="telefone">Telefone</label><input class="form-control" id="telefone" name="telefone" inputmode="tel" maxlength="20" placeholder="(11) 99999-9999" value="<?= e($usuario['telefone'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="form-label" for="foto">Foto (JPG, PNG ou WEBP até 2 MB)</label><input class="form-control" id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp"></div>
                <div class="col-12"><label class="form-label" for="endereco">Endereço</label><input class="form-control" id="endereco" name="endereco" maxlength="200" placeholder="Rua, número, bairro" value="<?= e($usuario['endereco'] ?? '') ?>"></div>
            </div>
            <div class="text-end mt-3"><button class="btn btn-primary"><i class="bi bi-check2"></i> Salvar dados</button></div>
        </form>
        <form class="cartao" method="post" action="../controller/controllerUsuario.php">
            <div class="cartao-titulo"><h3><i class="bi bi-key"></i> Trocar senha</h3></div>
            <?= csrfCampo() ?><input type="hidden" name="acao" value="TrocarSenha">
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label" for="atual">Senha atual</label><input class="form-control" id="atual" type="password" name="atual" required autocomplete="current-password"></div>
                <div class="col-md-4"><label class="form-label" for="nova">Nova senha</label><input class="form-control" id="nova" type="password" name="nova" required minlength="8" autocomplete="new-password" placeholder="Mínimo 8 caracteres"></div>
                <div class="col-md-4"><label class="form-label" for="confirmar">Confirmar</label><input class="form-control" id="confirmar" type="password" name="confirmar" required minlength="8" autocomplete="new-password"></div>
            </div>
            <div class="text-end mt-3"><button class="btn btn-suave"><i class="bi bi-shield-lock"></i> Alterar senha</button></div>
        </form>
        <div class="cartao">
            <div class="cartao-titulo"><h3><i class="bi bi-palette"></i> Aparência</h3></div>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-claro" type="button" data-alternar="tema"><i class="bi bi-moon-stars"></i> Tema escuro <span class="form-check form-switch d-inline-block m-0 ms-1"><input class="form-check-input" type="checkbox" tabindex="-1" data-estado="tema"></span></button>
                <button class="btn btn-claro" type="button" data-alternar="fonte"><i class="bi bi-fonts"></i> Fonte grande <span class="form-check form-switch d-inline-block m-0 ms-1"><input class="form-check-input" type="checkbox" tabindex="-1" data-estado="fonte"></span></button>
            </div>
        </div>
    </div>
</div>
<?php include 'layout/fim.php'; ?>
