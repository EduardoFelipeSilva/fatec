<?php
// Atalhos para o cadastro "marca" (a lógica fica no CadastroDao).
class MarcaDao
{
    public static function selectAll()
    {
        return CadastroDao::opcoes('marca');
    }

    public static function selectById($id)
    {
        return CadastroDao::buscar('marca', $id);
    }
}
