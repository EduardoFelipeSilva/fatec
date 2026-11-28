<?php
// Cadastros auxiliares (categoria, marca, tipo, período, local, fornecedor, forma de pagamento).
require_once '../lib/app.php';
$usuario = exigirLogin();
verificarCsrf();

$chave = $_POST['entidade'] ?? '';
$cfg = entidade($chave);
if (!$cfg) {
    redirecionar('../views/editar.php');
}
$acao = $_POST['acao'] ?? '';
$id = (int) ($_POST['id'] ?? 0);
try {
    if ($acao === 'Delete') {
        CadastroDao::excluir($chave, $id);
        flash('ok', ucfirst($cfg['singular']) . ' excluíd' . $cfg['artigo'] . ' com sucesso!');
    } else {
        CadastroDao::salvar($chave, $_POST, $id ?: null);
        flash('ok', ucfirst($cfg['singular']) . ($id ? ' atualizad' : ' cadastrad') . $cfg['artigo'] . ' com sucesso!');
    }
} catch (Exception $e) {
    flash('erro', $e->getMessage());
    if ($acao !== 'Delete') {
        $_SESSION['form_cadastro'] = $_POST;
        redirecionar("../views/cadastro.php?e=$chave" . ($id ? "&id=$id" : ''));
    }
}
redirecionar("../views/cadastros.php?e=$chave");
