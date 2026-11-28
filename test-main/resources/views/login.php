<?php
// Login e cadastro no mesmo cartão (abas "Entrar" e "Criar conta").
require_once '../lib/app.php';
if (usuarioAtual() && (int) usuarioAtual()['id_status'] === STATUS_ATIVO) {
    redirecionar('index.php');
}
$form = $_SESSION['form_login'] ?? ['aba' => 'entrar', 'dados' => []];
unset($_SESSION['form_login']);
$d = $form['dados'];
$flashes = pegarFlashes();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#6f42c1">
    <title>Entrar · ZenEstoque</title>
    <link rel="icon" href="../public/Logo/icone.png" type="image/png">
    <script>try { document.documentElement.dataset.theme = localStorage.getItem('zen-tema') || 'light'; } catch (e) {}</script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="../vendor/bootstrap-icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/zen.css?v=4">
</head>
<body>
<div class="login-pagina">
    <section class="login-arte">
        <div class="d-flex align-items-center gap-3">
            <img src="../public/Logo/icone.png" alt="" style="width:52px;height:52px;border-radius:15px;background:#fff;padding:5px">
            <b style="font-size:1.3rem">ZenEstoque</b>
        </div>
        <div style="position:relative">
            <h1>Seu estoque organizado,<br>em qualquer lugar.</h1>
            <p>Controle o que tem, saiba o que vai vencer, venda antes de perder e veja os números da loja na hora.</p>
            <ul>
                <li><i class="bi bi-cart3"></i> Caixa com troco, recibo e promoção automática</li>
                <li><i class="bi bi-hourglass-split"></i> Validades em verde, amarelo e vermelho</li>
                <li><i class="bi bi-bar-chart-line"></i> Relatórios e exportação para o contador</li>
            </ul>
        </div>
        <small class="rodape" style="opacity:.7">© <?= date('Y') ?> ZenEstoque</small>
    </section>

    <section class="login-form">
        <div class="login-caixa">
            <?php foreach ($flashes as $f): ?>
                <div class="aviso tom-<?= $f['tipo'] === 'erro' ? 'danger' : 'success' ?>">
                    <i class="bi bi-<?= $f['tipo'] === 'erro' ? 'exclamation-octagon-fill' : 'check-circle-fill' ?>"></i>
                    <div style="white-space:pre-line"><?= e($f['mensagem']) ?></div>
                </div>
            <?php endforeach; ?>

            <div class="abas" role="tablist">
                <button type="button" class="<?= $form['aba'] === 'entrar' ? 'ativo' : '' ?>" data-aba="entrar">Entrar</button>
                <button type="button" class="<?= $form['aba'] === 'cadastro' ? 'ativo' : '' ?>" data-aba="cadastro">Criar conta</button>
            </div>

            <form method="post" action="../controller/controllerUsuario.php" id="aba-entrar" <?= $form['aba'] !== 'entrar' ? 'hidden' : '' ?>>
                <?= csrfCampo() ?>
                <input type="hidden" name="acao" value="Login">
                <h2 class="h4 mb-1">Bem-vindo de volta!</h2>
                <p class="muted mb-4">Entre com seu email e senha para continuar.</p>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" placeholder="seu@email.com" required autocomplete="username" value="<?= e($d['email'] ?? '') ?>">
                </div>
                <div class="mb-4">
                    <label class="form-label" for="senha">Senha</label>
                    <div class="input-group">
                        <input class="form-control" type="password" id="senha" name="senha" placeholder="Sua senha" required autocomplete="current-password" style="border-right:0">
                        <button class="input-group-text" type="button" data-ver-senha="senha" aria-label="Mostrar senha"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <button class="btn btn-primary btn-lg w-100" type="submit"><i class="bi bi-box-arrow-in-right"></i> Entrar</button>
                <p class="text-center muted mt-3 mb-0" style="font-size:.88rem">Ainda não tem conta? <a href="#" data-aba="cadastro">Cadastre-se</a></p>
            </form>

            <form method="post" action="../controller/controllerUsuario.php" id="aba-cadastro" <?= $form['aba'] !== 'cadastro' ? 'hidden' : '' ?>>
                <?= csrfCampo() ?>
                <input type="hidden" name="acao" value="Salvar">
                <h2 class="h4 mb-1">Criar conta</h2>
                <p class="muted mb-3">Depois do cadastro, o administrador libera o seu acesso.</p>
                <div class="row g-3">
                    <div class="col-12"><label class="form-label">Nome completo</label><input class="form-control" name="nome" required value="<?= e($d['nome'] ?? '') ?>"></div>
                    <div class="col-sm-6"><label class="form-label">CPF</label><input class="form-control" name="cpf" inputmode="numeric" placeholder="Só números" maxlength="14" required value="<?= e($d['cpf'] ?? '') ?>"></div>
                    <div class="col-sm-6"><label class="form-label">Telefone</label><input class="form-control" name="telefone" placeholder="(11) 99999-9999" value="<?= e($d['telefone'] ?? '') ?>"></div>
                    <div class="col-12"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required value="<?= e($d['email'] ?? '') ?>"></div>
                    <div class="col-sm-6"><label class="form-label">Senha</label><input class="form-control" type="password" name="senha" minlength="8" required placeholder="Mínimo 8 caracteres" autocomplete="new-password"></div>
                    <div class="col-sm-6"><label class="form-label">Confirmar senha</label><input class="form-control" type="password" name="confirmar" minlength="8" required autocomplete="new-password"></div>
                </div>
                <button class="btn btn-primary btn-lg w-100 mt-4" type="submit"><i class="bi bi-person-plus"></i> Cadastrar</button>
                <p class="text-center muted mt-3 mb-0" style="font-size:.88rem">Já tem conta? <a href="#" data-aba="entrar">Entrar</a></p>
            </form>
        </div>
    </section>
</div>
<script>
document.addEventListener('click', (ev) => {
  const a = ev.target.closest('[data-aba]');
  if (a) {
    ev.preventDefault();
    document.querySelectorAll('.abas [data-aba]').forEach((b) => b.classList.toggle('ativo', b.dataset.aba === a.dataset.aba));
    document.getElementById('aba-entrar').hidden = a.dataset.aba !== 'entrar';
    document.getElementById('aba-cadastro').hidden = a.dataset.aba !== 'cadastro';
  }
  const v = ev.target.closest('[data-ver-senha]');
  if (v) {
    const i = document.getElementById(v.dataset.verSenha);
    i.type = i.type === 'password' ? 'text' : 'password';
    v.innerHTML = i.type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
  }
});
</script>
</body>
</html>
