<?php
// Atalhos para o cadastro "armazenamento" (a lógica fica no CadastroDao).
class ArmazenamentoDao
{
    public static function selectAll()
    {
        return CadastroDao::opcoes('armazenamento');
    }

    public static function selectById($id)
    {
        return CadastroDao::buscar('armazenamento', $id);
    }
}
