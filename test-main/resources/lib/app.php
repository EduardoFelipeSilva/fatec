<?php
// Ponto de partida de todas as páginas e controllers do ZenEstoque.
// Abre a sessão, acerta o fuso horário e carrega os helpers e os DAOs.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('America/Sao_Paulo');

define('ZEN_RAIZ', dirname(__DIR__));

require_once ZEN_RAIZ . '/dao/Conexao.php';
require_once ZEN_RAIZ . '/lib/helpers.php';
require_once ZEN_RAIZ . '/lib/validade.php';
require_once ZEN_RAIZ . '/lib/entidades.php';

// Carrega os DAOs (ProdutoDao, EstoqueDao...) só quando forem usados
spl_autoload_register(function ($classe) {
    $arquivo = ZEN_RAIZ . '/dao/' . basename($classe) . '.php';
    if (substr($classe, -3) === 'Dao' && is_file($arquivo)) {
        require_once $arquivo;
    }
});
