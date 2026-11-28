<?php
// Atalhos para o cadastro "periodo" (a lógica fica no CadastroDao).
class PeriodoDao
{
    public static function selectAll()
    {
        return CadastroDao::opcoes('periodo');
    }

    public static function selectById($id)
    {
        return CadastroDao::buscar('periodo', $id);
    }
}
