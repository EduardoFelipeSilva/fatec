<?php
// Cadastro, edição e exclusão de produtos.
require_once '../lib/app.php';
$usuario = exigirLogin();
verificarCsrf();

$acao = $_POST['acao'] ?? '';
$id = (int) ($_POST['id'] ?? 0);
try {
    if ($acao === 'Salvar' || $acao === 'Update') {
        $novo = ProdutoDao::salvar($_POST, $acao === 'Update' ? $id : null);
        flash('ok', $acao === 'Update' ? 'Produto atualizado com sucesso!' : 'Produto cadastrado com sucesso!');
        if ($acao === 'Salvar' && !empty($_POST['depois']) && $_POST['depois'] === 'estoque') {
            redirecionar('../views/cadastroEstoque.php?produto=' . $novo);
        }
        redirecionar('../views/produtos.php');
    }
    if ($acao === 'Delete') {
        ProdutoDao::excluir($id);
        flash('ok', 'Produto excluído com sucesso!');
        redirecionar('../views/produtos.php');
    }
} catch (Exception $e) {
    flash('erro', $e->getMessage());
    $_SESSION['form_produto'] = $_POST;
    redirecionar($acao === 'Delete' ? '../views/produtos.php' : ($acao === 'Update' ? "../views/editarProduto.php?id=$id" : '../views/cadastroProduto.php'));
}
redirecionar('../views/produtos.php');
