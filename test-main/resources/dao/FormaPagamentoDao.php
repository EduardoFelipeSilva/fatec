<?php
// Atalhos para o cadastro "forma_pagamento" (a lógica fica no CadastroDao).
class FormaPagamentoDao
{
    public static function selectAll()
    {
        return CadastroDao::opcoes('forma_pagamento');
    }

    public static function selectById($id)
    {
        return CadastroDao::buscar('forma_pagamento', $id);
    }
}
