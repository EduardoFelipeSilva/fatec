<?php
// Atalhos para o cadastro "tipo" (a lógica fica no CadastroDao).
class TipoDao
{
    public static function selectAll()
    {
        return CadastroDao::opcoes('tipo');
    }

    public static function selectById($id)
    {
        return CadastroDao::buscar('tipo', $id);
    }
}
