<?php
require_once '../lib/app.php';
$usuario = exigirLogin();
$editando = false;
$titulo = 'Novo produto';
$subtitulo = 'Preencha os dados do produto';
$ativo = 'produtos';
include 'layout/inicio.php';
include 'parciais/form_produto.php';
include 'layout/fim.php';
