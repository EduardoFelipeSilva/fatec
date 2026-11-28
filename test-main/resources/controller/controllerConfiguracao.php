<?php
// Promoção automática e lotes de exemplo (administrador).
require_once '../lib/app.php';
$usuario = exigirAdmin();
verificarCsrf();

try {
    if (($_POST['acao'] ?? '') === 'Promocao') {
        ConfiguracaoDao::salvarPromocao($usuario, !empty($_POST['promo_ativa']), $_POST['promo_amarelo'] ?? 15, $_POST['promo_vermelho'] ?? 30);
        flash('ok', 'Promoção automática atualizada.');
    }
    if (($_POST['acao'] ?? '') === 'LotesExemplo') {
        $n = Migracao::criarLotesExemplo(Conexao::conectar(), $usuario['id_user']);
        flash('ok', "$n lotes de exemplo criados com validades variadas.");
    }
} catch (Exception $e) {
    flash('erro', $e->getMessage());
}
redirecionar('../views/validades.php');
