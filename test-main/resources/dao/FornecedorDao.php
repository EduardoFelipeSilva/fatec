<?php
// Atalhos para o cadastro "fornecedor" (a lógica fica no CadastroDao).
class FornecedorDao
{
    public static function selectAll()
    {
        return CadastroDao::opcoes('fornecedor');
    }

    public static function selectById($id)
    {
        return CadastroDao::buscar('fornecedor', $id);
    }
}
