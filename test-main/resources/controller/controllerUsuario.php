<?php
// Login, cadastro, perfil, senha e acessos dos usuários.
require_once '../lib/app.php';

$acao = $_POST['acao'] ?? '';
verificarCsrf();

try {
    switch ($acao) {
        case 'Login':
            $u = UsuarioDao::autenticar($_POST['email'] ?? '', $_POST['senha'] ?? '');
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = $u['id_user'];
            $_SESSION['usuario_nome'] = $u['nome'];
            $_SESSION['usuario_email'] = $u['email'];
            redirecionar('../views/index.php');

        case 'Salvar': // cadastro pela tela de login
            UsuarioDao::cadastrar($_POST);
            flash('ok', "Cadastro enviado! Assim que o administrador liberar, você já pode entrar.");
            redirecionar('../views/login.php');

        case 'UpdatePerfil':
            $u = exigirLogin();
            $foto = null;
            if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $tipo = mime_content_type($_FILES['foto']['tmp_name']);
                $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$tipo] ?? null;
                if (!$ext) {
                    throw new Exception('A foto precisa ser JPG, PNG ou WEBP.');
                }
                if ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
                    throw new Exception('A foto pode ter no máximo 2 MB.');
                }
                $pasta = ZEN_RAIZ . '/imagens';
                if (!is_dir($pasta)) {
                    mkdir($pasta, 0775, true);
                }
                $nome = 'perfil_' . $u['id_user'] . '_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['foto']['tmp_name'], "$pasta/$nome");
                $foto = "../imagens/$nome";
            }
            UsuarioDao::atualizarPerfil($u['id_user'], $_POST, $foto);
            flash('ok', 'Perfil atualizado com sucesso!');
            redirecionar('../views/perfil.php');

        case 'TrocarSenha':
            $u = exigirLogin();
            UsuarioDao::trocarSenha($u['id_user'], $_POST['atual'] ?? '', $_POST['nova'] ?? '', $_POST['confirmar'] ?? '');
            flash('ok', 'Senha alterada com sucesso!');
            redirecionar('../views/perfil.php');

        case 'Acesso':
            $u = exigirAdmin();
            flash('ok', UsuarioDao::alterarAcesso($u, (int) $_POST['id'], $_POST['tipo'] ?? ''));
            redirecionar('../views/usuarios.php');
    }
    redirecionar('../views/index.php');
} catch (Exception $e) {
    flash('erro', $e->getMessage());
    if ($acao === 'Login' || $acao === 'Salvar') {
        $_SESSION['form_login'] = ['aba' => $acao === 'Salvar' ? 'cadastro' : 'entrar', 'dados' => array_diff_key($_POST, ['senha' => 1, 'confirmar' => 1, 'csrf' => 1])];
        redirecionar('../views/login.php');
    }
    redirecionar($acao === 'Acesso' ? '../views/usuarios.php' : '../views/perfil.php');
}
