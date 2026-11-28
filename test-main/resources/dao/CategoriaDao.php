<?php
// Atalhos para o cadastro "categoria" (a lógica fica no CadastroDao).
class CategoriaDao
{
    public static function selectAll()
    {
        return CadastroDao::opcoes('categoria');
    }

    public static function selectById($id)
    {
        return CadastroDao::buscar('categoria', $id);
    }
}
