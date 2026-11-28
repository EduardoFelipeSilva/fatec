# ZenEstoque · versão web (PHP)

Sistema de estoque, caixa e controle de validade para mercados e hortifrútis. Esta é a versão web, que funciona no computador e no celular pelo navegador. Ela tem as mesmas regras do app React Native.

## O que o sistema faz

| Área | O que tem |
|---|---|
| **Início** | Valor do estoque, vendas do dia, faturamento, produtos abaixo do mínimo, o que vence em breve e atalhos. |
| **Vender (caixa)** | Vitrine com busca e leitor de código de barras, carrinho, 5 formas de pagamento, desconto, troco e recibo. Vende primeiro o lote que vence antes (FEFO). |
| **Vendas** | Lista de pedidos com filtros, recibo para imprimir e cancelamento (só administrador), que devolve os itens ao estoque. |
| **Produtos** | Cadastro com preço, custo, prévia do lucro e da margem, código de barras, estoque mínimo, fornecedor e prazo de validade. |
| **Estoque** | Lotes por local, com entrada, saída (perda, avaria, consumo, devolução), ajuste, transferência entre locais e ocupação do local. |
| **Validades** | Cores por prazo, avisos no sino, baixa de vencidos e **promoção automática** (15% de 3 a 7 dias, 30% até 2 dias, nunca abaixo do custo). |
| **Reposição** | Lista de compras por fornecedor, com quantidade sugerida e custo estimado. |
| **Movimentações** | Histórico de tudo o que entrou e saiu, com o saldo antes e depois. |
| **Relatórios** | Faturamento, lucro, mais vendidos, formas de pagamento, categorias e dinheiro parado por local. Exporta para Excel (CSV) e PDF. |
| **Cadastros** | Categorias, marcas, tipos, períodos, locais de armazenamento, fornecedores e formas de pagamento, todos na mesma tela. |
| **Usuários** | O administrador libera contas novas, bloqueia acessos e define quem é administrador. |
| **Perfil e Ajuda** | Dados, foto e senha. Passo a passo e perguntas frequentes. |

Também tem **tema escuro** e **fonte grande** (no menu da conta), e o layout se adapta a celular, tablet e computador.

### Regras importantes

- **Cores de validade:** verde, mais de 7 dias. Amarelo, de 3 a 7 dias. Vermelho, até 2 dias. Vencido aparece separado e **não pode ser vendido**.
- **Desconto no caixa:** operador até 10%. Administrador até 50% e pode vender abaixo do custo.
- **Cancelar venda:** só administrador. Os itens voltam para os mesmos lotes.
- **Contas novas** entram como operador pendente e só acessam depois que um administrador libera. Sempre fica pelo menos um administrador ativo.
- **Senhas** são guardadas com `password_hash`. Senhas antigas em texto puro são convertidas no primeiro login.
- Todos os formulários têm proteção contra envio por outro site (CSRF) e todo texto é escapado (XSS).

## Como rodar no computador (XAMPP)

1. Instale o [XAMPP](https://www.apachefriends.org/) com PHP 8.1 ou mais novo e inicie o **Apache** e o **MySQL**.
2. Copie a pasta `test-main` para `C:\xampp\htdocs\`.
3. Abra o phpMyAdmin (`http://localhost/phpmyadmin`), crie o banco `zenestoque` e importe **`zenestoque_v4.sql`**. Se preferir, importe o `zenestoque.sql` antigo: o sistema atualiza o banco sozinho no primeiro acesso.
4. Na pasta `resources`, copie `config.local.php.example` para **`config.local.php`** e confira usuário e senha do MySQL (no XAMPP o padrão é `root` sem senha).
5. Acesse `http://localhost/test-main/` e entre com **teste@teste.com** / **12345678**.

> **Atenção:** sem o `config.local.php`, o sistema usa o banco do Railway que já estava no código. No primeiro acesso, ele atualiza esse banco para a versão 4 (cria tabelas e colunas novas e adiciona o catálogo de 44 perecíveis). Crie o `config.local.php` antes de abrir o sistema se quiser testar só no seu computador.

### Outras formas de configurar o banco

O sistema procura os dados de acesso nesta ordem:

1. o arquivo `resources/config.local.php`;
2. as variáveis de ambiente `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASS` (útil no Railway e no Docker);
3. os valores padrão em `resources/dao/Conexao.php`.

Com Docker: `docker build -t zenestoque . && docker run -p 8080:8080 -e DB_HOST=... -e DB_PASS=... zenestoque`.

### Atualização automática do banco

Na primeira conexão, `resources/dao/Migracao.php` confere a tabela `versao_banco` e aplica o que falta:

- **v2:** tabelas `fornecedor`, `forma_pagamento` e `movimentacao`. Colunas de código de barras, estoque mínimo, lote e validade, valores da venda e quem vendeu. Corrige a chave estrangeira de `venda.id_produto`, que apontava para `armazenamento`.
- **v3:** tabela `pedido` (uma venda com vários itens), cancelamento de venda e o status Bloqueado.
- **v4:** `produto.validade_dias`, `venda.promocao_pct`, tabela `configuracao` (percentuais da promoção) e o catálogo de perecíveis.

Cada passo pode rodar de novo sem estragar nada, e os dados que já existem são mantidos. Para ter lotes de exemplo, o administrador pode usar o botão **Criar lotes de exemplo** na tela Validades.

## Estrutura

```
test-main/
├── index.php                 → abre a tela de login
├── zenestoque.sql            → banco original (versão 1)
├── zenestoque_v4.sql         → banco já atualizado (versão 4)
└── resources/
    ├── lib/                  → app.php (início de toda página), helpers, regras de validade, cadastros
    ├── dao/                  → acesso ao banco (um DAO por assunto) e a migração
    ├── controller/           → recebem os formulários e redirecionam com mensagem
    ├── views/                → telas (layout/ tem o menu, o topo e a barra do celular)
    ├── css/zen.css           → todo o visual (tema claro e escuro)
    ├── js/zen.js, vender.js  → interações e o caixa
    ├── vendor/               → Bootstrap 5.3 e Bootstrap Icons (local, funciona sem internet)
    └── database/catalogo.php → catálogo de perecíveis
```

## Segurança

A senha do banco do Railway está escrita no `Conexao.php` desde a versão original. Como o código é compartilhado, o ideal é **trocar essa senha no Railway** e passar a nova pelas variáveis de ambiente (`DB_PASS`), apagando o valor padrão do arquivo.
