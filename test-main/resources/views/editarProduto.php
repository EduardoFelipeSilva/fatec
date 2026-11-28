<?php
require_once '../lib/app.php';
$usuario = exigirLogin();
$produto = ProdutoDao::buscar((int) ($_GET['id'] ?? 0));
if (!$produto) {
    flash('erro', 'Produto não encontrado.');
    redirecionar('produtos.php');
}
$editando = true;
$titulo = 'Editar produto';
$subtitulo = $produto['nome'];
$ativo = 'produtos';
include 'layout/inicio.php';
include 'parciais/form_produto.php';
include 'layout/fim.php';
