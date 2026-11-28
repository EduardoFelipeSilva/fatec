<?php
// Cadastros auxiliares: textos, campos e regras de exclusão de cada um.
// Uma única tela (cadastros.php / cadastro.php) atende todos eles.

const ENTIDADES = [
    'categoria' => [
        'tabela' => 'categoria', 'pk' => 'id_categoria',
        'titulo' => 'Categorias', 'singular' => 'categoria', 'artigo' => 'a',
        'descricao' => 'Agrupe os produtos', 'icone' => 'tags', 'tom' => 'danger',
        'campos' => [
            ['nome' => 'nome', 'rotulo' => 'Nome', 'placeholder' => 'Ex.: Bebidas', 'obrigatorio' => true, 'max' => 300],
        ],
        'usado_em' => [['produto', 'id_categoria', 'produto(s)']],
    ],
    'marca' => [
        'tabela' => 'marca', 'pk' => 'id_marca',
        'titulo' => 'Marcas', 'singular' => 'marca', 'artigo' => 'a',
        'descricao' => 'Fabricantes e marcas', 'icone' => 'bookmark-star', 'tom' => 'info',
        'campos' => [
            ['nome' => 'nome', 'rotulo' => 'Nome', 'placeholder' => 'Ex.: Coca-Cola', 'obrigatorio' => true, 'max' => 100],
        ],
        'usado_em' => [['produto', 'id_marca', 'produto(s)']],
    ],
    'tipo' => [
        'tabela' => 'tipo', 'pk' => 'id_tipo',
        'titulo' => 'Tipos', 'singular' => 'tipo', 'artigo' => 'o',
        'descricao' => 'Unidade de venda', 'icone' => 'box', 'tom' => 'warning',
        'campos' => [
            ['nome' => 'nome', 'rotulo' => 'Nome', 'placeholder' => 'Ex.: Quilograma', 'obrigatorio' => true, 'max' => 300],
        ],
        'usado_em' => [['produto', 'id_tipo', 'produto(s)']],
    ],
    'periodo' => [
        'tabela' => 'periodo', 'pk' => 'id_periodo',
        'titulo' => 'Períodos', 'singular' => 'período', 'artigo' => 'o',
        'descricao' => 'Turnos das vendas', 'icone' => 'clock', 'tom' => 'purple',
        'campos' => [
            ['nome' => 'nome', 'rotulo' => 'Nome', 'placeholder' => 'Ex.: Manhã', 'obrigatorio' => true, 'max' => 100],
        ],
        'usado_em' => [['venda', 'id_periodo', 'venda(s)'], ['pedido', 'id_periodo', 'pedido(s)']],
    ],
    'armazenamento' => [
        'tabela' => 'armazenamento', 'pk' => 'id_armazenamento',
        'titulo' => 'Locais de armazenamento', 'singular' => 'local', 'artigo' => 'o',
        'descricao' => 'Locais e capacidade', 'icone' => 'building', 'tom' => 'success',
        'campos' => [
            ['nome' => 'nome', 'rotulo' => 'Nome', 'placeholder' => 'Ex.: Prateleira A1', 'obrigatorio' => true, 'max' => 100],
            ['nome' => 'local', 'rotulo' => 'Onde fica', 'placeholder' => 'Ex.: Corredor A', 'max' => 300],
            ['nome' => 'capacidade', 'rotulo' => 'Capacidade (unidades)', 'tipo' => 'number', 'placeholder' => '100', 'obrigatorio' => true, 'min' => 1],
        ],
        'extra' => ['id_status' => STATUS_ATIVO],
        'usado_em' => [['estoque', 'id_armazenamento', 'lote(s) em estoque']],
    ],
    'fornecedor' => [
        'tabela' => 'fornecedor', 'pk' => 'id_fornecedor',
        'titulo' => 'Fornecedores', 'singular' => 'fornecedor', 'artigo' => 'o',
        'descricao' => 'Quem abastece a loja', 'icone' => 'truck', 'tom' => 'purple',
        'campos' => [
            ['nome' => 'nome', 'rotulo' => 'Nome', 'placeholder' => 'Ex.: Ceasa Hortifruti', 'obrigatorio' => true, 'max' => 150],
            ['nome' => 'cnpj', 'rotulo' => 'CNPJ', 'placeholder' => '00.000.000/0000-00', 'max' => 18],
            ['nome' => 'telefone', 'rotulo' => 'Telefone', 'placeholder' => '(11) 99999-9999', 'max' => 20],
            ['nome' => 'email', 'rotulo' => 'Email', 'tipo' => 'email', 'placeholder' => 'contato@fornecedor.com', 'max' => 120],
            ['nome' => 'contato', 'rotulo' => 'Contato / observação', 'placeholder' => 'Ex.: Entrega diária', 'max' => 100],
        ],
        'extra' => ['id_status' => STATUS_ATIVO],
        'usado_em' => [['produto', 'id_fornecedor', 'produto(s)']],
    ],
    'forma_pagamento' => [
        'tabela' => 'forma_pagamento', 'pk' => 'id_forma_pagamento',
        'titulo' => 'Formas de pagamento', 'singular' => 'forma de pagamento', 'artigo' => 'a',
        'descricao' => 'Como o cliente paga', 'icone' => 'credit-card', 'tom' => 'info',
        'campos' => [
            ['nome' => 'nome', 'rotulo' => 'Nome', 'placeholder' => 'Ex.: Pix', 'obrigatorio' => true, 'max' => 60],
        ],
        'usado_em' => [['pedido', 'id_forma_pagamento', 'pedido(s)']],
    ],
];

function entidade($chave)
{
    return ENTIDADES[$chave] ?? null;
}
