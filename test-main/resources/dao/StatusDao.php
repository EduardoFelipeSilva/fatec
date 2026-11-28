<?php
// Situações usadas em usuários, produtos e locais (1 ativo, 2 pendente, 5 bloqueado).
class StatusDao
{
    public static function selectAll()
    {
        return Conexao::linhas('SELECT * FROM status ORDER BY id_status');
    }
}
