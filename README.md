<div align="center">

<img src="./test-main/resources/public/Logo/icone.png" alt="Logo do ZenEstoque" width="96" />

# ZenEstoque · Web

**Seu estoque organizado, em qualquer lugar.**

Sistema de controle de estoque, caixa e validade para mercados, mercearias, hortifrútis e padarias.
Funciona no navegador do computador, do tablet e do celular, com as mesmas regras do app ZenEstoque.

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-banco%20v4-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![Responsivo](https://img.shields.io/badge/celular%20%7C%20tablet%20%7C%20PC-responsivo-6C3FC5)
![Idioma](https://img.shields.io/badge/idioma-PT--BR-009C3B)

<img src="./test-main/docs/telas/inicio.png" width="49%" alt="Tela Início no computador" />
<img src="./test-main/docs/telas/vender.png" width="49%" alt="Caixa no computador" />

<img src="./test-main/docs/telas/cel-inicio.png" width="19%" alt="Início no celular" />
<img src="./test-main/docs/telas/cel-carrinho.png" width="19%" alt="Carrinho no celular" />
<img src="./test-main/docs/telas/cel-validades.png" width="19%" alt="Validades no celular" />
<img src="./test-main/docs/telas/cel-mais.png" width="19%" alt="Cadastros no celular" />

</div>

---

## 📑 Sumário

1. [O que é](#-o-que-é)
2. [Principais funcionalidades](#-principais-funcionalidades)
3. [Como rodar no computador (XAMPP)](#-como-rodar-no-computador-xampp)
4. [Primeiro acesso](#-primeiro-acesso)
5. [Como usar, passo a passo](#-como-usar-passo-a-passo)
6. [Regras de negócio](#-regras-de-negócio)
7. [Banco de dados](#️-banco-de-dados)
8. [Estrutura do projeto](#-estrutura-do-projeto)
9. [Telas](#️-telas)
10. [Problemas comuns](#️-problemas-comuns)
11. [Segurança](#-segurança)

---

## 📦 O que é

O ZenEstoque ajuda o pequeno comércio a saber **o que tem**, **onde está**, **quando vence** e **quanto vendeu**.
Esta é a versão web, feita em **PHP + MySQL**. Ela usa as mesmas tabelas, mensagens e regras do app em React Native
(pasta `ZenEstoque-React-Native-main`), então quem aprende um sabe usar o outro.

## ✨ Principais funcionalidades

| Área | O que faz |
|---|---|
| 🏠 **Início** | Valor do estoque, vendas e faturamento do dia, produtos abaixo do mínimo, o que vence em breve e atalhos. |
| 🛒 **Vender (caixa)** | Vitrine com busca e leitor de código de barras, carrinho, 5 formas de pagamento, desconto, troco e recibo. |
| 🧾 **Vendas** | Pedidos com filtros, recibo para imprimir e cancelamento com devolução ao estoque. |
| 🏷️ **Produtos** | Preço, custo, lucro e margem calculados na hora, código de barras, estoque mínimo, fornecedor e **validade padrão**. |
| 📦 **Estoque** | Lotes por local com ocupação, entrada, saída (perda, avaria, consumo, devolução), transferência e ajuste. |
| ⏳ **Validades** | Cores por prazo, sino com avisos, baixa de vencidos e **promoção automática** por validade. |
| 🛍️ **Reposição** | Lista de compras por fornecedor com quantidade sugerida e custo estimado. |
| 🔁 **Movimentações** | Histórico de tudo o que entrou e saiu, com o saldo antes e depois e quem fez. |
| 📊 **Relatórios** | Faturamento, lucro, mais vendidos, formas de pagamento, categorias e dinheiro parado por local. Exporta para **Excel (CSV)** e **PDF**. |
| 🗂️ **Cadastros** | Categorias, marcas, tipos, períodos, locais, fornecedores e formas de pagamento em uma tela só. |
| 👥 **Usuários** | O administrador libera contas novas, bloqueia acessos e define quem é administrador. |
| 🙋 **Perfil e Ajuda** | Dados, foto e senha. Passo a passo e perguntas frequentes com busca. |
| 🌙 **Conforto** | Tema escuro e fonte grande, salvos no aparelho. |

## 🚀 Como rodar no computador (XAMPP)

> Você precisa do [XAMPP](https://www.apachefriends.org/) com **PHP 8.1 ou mais novo**.

1. **Copie a pasta** `test-main` para `C:\xampp\htdocs\`.
2. **Inicie** o **Apache** e o **MySQL** no painel do XAMPP.
3. **Crie o banco:** abra `http://localhost/phpmyadmin`, crie o banco `zenestoque` e importe o arquivo **`zenestoque_v4.sql`**.
4. **Configure a conexão:** dentro de `resources`, copie `config.local.php.example` para **`config.local.php`**. No XAMPP o padrão já funciona (`root` sem senha).
5. **Abra no navegador:** `http://localhost/test-main/`.

> [!WARNING]
> Sem o `config.local.php`, o sistema usa o banco do **Railway** que já estava no código e, no primeiro acesso, atualiza esse banco para a versão 4.
> Crie o arquivo **antes** de abrir o sistema se quiser testar só no seu computador.

<details>
<summary><b>Outras formas de rodar (Docker, Railway, celular na mesma rede)</b></summary>

- **Variáveis de ambiente:** o sistema também lê `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASS`.
- **Docker:**
  ```bash
  docker build -t zenestoque .
  docker run -p 8080:8080 -e DB_HOST=... -e DB_NAME=... -e DB_USER=... -e DB_PASS=... zenestoque
  ```
- **Abrir no celular:** com o XAMPP ligado, descubra o IP do computador (`ipconfig`) e acesse `http://SEU-IP/test-main/` no celular conectado ao mesmo Wi-Fi.

Ordem em que o sistema procura os dados do banco: `config.local.php` → variáveis de ambiente → valores padrão do `Conexao.php`.
</details>

## 🔑 Primeiro acesso

| Campo | Valor |
|---|---|
| Email | `teste@teste.com` |
| Senha | `12345678` |
| Nível | Administrador |

Quem clica em **Criar conta** entra como operador **pendente** e só consegue acessar depois que um administrador libera em **Usuários**.

> 💡 Para ver a central de validades funcionando logo de cara, o administrador pode clicar em **Criar lotes de exemplo** na tela **Validades**.

## 🧭 Como usar, passo a passo

1. **Cadastre o produto** em **Produtos → Novo produto**. Informe preço, custo, estoque mínimo e, se for perecível, a validade padrão em dias. O lucro e a margem aparecem enquanto você digita.
2. **Dê entrada no estoque** em **Entrada**. Escolha o produto, o local e a quantidade. A validade e o lote já vêm preenchidos.
3. **Venda no caixa** em **Vender**. Clique nos produtos ou leia o código de barras, escolha a forma de pagamento e confirme. Em dinheiro, o troco é calculado na hora.
4. **Acompanhe as validades** pelo sino ⏰ no topo. Lotes perto de vencer entram em promoção sozinhos. Os vencidos recebem baixa como perda.
5. **Reponha o estoque** em **Reposição**, que mostra o que comprar de cada fornecedor.
6. **Veja os resultados** em **Relatórios** e exporte para o contador em Excel ou PDF.

## 📏 Regras de negócio

| Regra | Como funciona |
|---|---|
| 🟢🟡🔴 **Cores de validade** | Verde: mais de 7 dias. Amarelo: de 3 a 7 dias. Vermelho: até 2 dias. Vencido aparece separado. |
| ⛔ **Vencido não vende** | Lotes vencidos ficam bloqueados no caixa até receberem baixa. |
| 🏷️ **Promoção automática** | 15% de desconto de 3 a 7 dias e 30% até 2 dias (o administrador muda os valores). Nunca vende abaixo do custo. |
| 📤 **FEFO** | A venda sai primeiro do lote que vence antes. |
| 💸 **Desconto no caixa** | Operador até 10%. Administrador até 50% e pode vender abaixo do custo. |
| ↩️ **Cancelar venda** | Só administrador. Os itens voltam para os mesmos lotes. |
| 🏬 **Capacidade do local** | A transferência não passa da capacidade do local de destino, e a ocupação de cada local aparece no estoque e nos cadastros. |
| 🗑️ **Excluir cadastros** | Não é possível excluir o que está em uso (por exemplo, uma categoria com produtos). |
| 👑 **Administrador** | Sempre fica pelo menos um administrador ativo. |

## 🗄️ Banco de dados

Na primeira conexão, `resources/dao/Migracao.php` confere a tabela `versao_banco` e atualiza o banco sozinho, **sem apagar dados**:

| Versão | O que muda |
|---|---|
| **v2** | Tabelas `fornecedor`, `forma_pagamento` e `movimentacao`. Código de barras, estoque mínimo, lote, validade e valores da venda. Corrige a chave de `venda.id_produto`, que apontava para `armazenamento`. |
| **v3** | Tabela `pedido` (uma venda com vários itens), cancelamento de venda e status Bloqueado. |
| **v4** | Validade padrão do produto, promoção na venda, tabela `configuracao` e catálogo de 44 perecíveis. |

- `zenestoque.sql`: banco original (v1). Pode importar que ele é atualizado no primeiro acesso.
- `zenestoque_v4.sql`: banco já atualizado, pronto para importar.

## 🧱 Estrutura do projeto

```
test-main/
├── index.php                  → abre a tela de login
├── zenestoque.sql             → banco original (v1)
├── zenestoque_v4.sql          → banco já atualizado (v4)
├── docs/telas/                → prints usados neste README
└── resources/
    ├── lib/                   → app.php (início de toda página), helpers, regras de validade e cadastros
    ├── dao/                   → acesso ao banco (um DAO por assunto) e a migração
    ├── controller/            → recebem os formulários e voltam com mensagem
    ├── views/                 → telas (layout/ tem o menu, o topo e a barra do celular)
    ├── css/zen.css            → todo o visual, tema claro e escuro
    ├── js/zen.js, vender.js   → interações e o caixa
    ├── vendor/                → Bootstrap 5.3 e Bootstrap Icons locais (funciona sem internet)
    └── database/catalogo.php  → catálogo de perecíveis
```

## 🖼️ Telas

| Computador | |
|---|---|
| <img src="./test-main/docs/telas/login.png" alt="Login" /> | <img src="./test-main/docs/telas/validades.png" alt="Validades" /> |
| **Login** | **Validades e promoção** |
| <img src="./test-main/docs/telas/estoque.png" alt="Estoque" /> | <img src="./test-main/docs/telas/relatorios.png" alt="Relatórios" /> |
| **Estoque por lote** | **Relatórios e exportação** |
| <img src="./test-main/docs/telas/produtos.png" alt="Produtos" /> | <img src="./test-main/docs/telas/cadastros.png" alt="Cadastros" /> |
| **Produtos** | **Cadastros** |

<p align="center"><img src="./test-main/docs/telas/tema-escuro.png" width="80%" alt="Tema escuro" /><br><b>Tema escuro</b></p>

## 🛠️ Problemas comuns

<details>
<summary><b>“Erro na conexão com o banco de dados”</b></summary>

Confira se o MySQL está ligado no XAMPP e se o `resources/config.local.php` tem o nome do banco, o usuário e a senha certos.
</details>

<details>
<summary><b>Página sem estilo ou sem ícones</b></summary>

Abra pelo endereço do Apache (`http://localhost/test-main/`), e não clicando duas vezes no arquivo. A pasta `resources/vendor` precisa ter sido copiada junto.
</details>

<details>
<summary><b>“Sessão expirada. Volte e tente de novo.”</b></summary>

O formulário ficou aberto por muito tempo ou a sessão foi encerrada. Volte, atualize a página e envie de novo.
</details>

<details>
<summary><b>Criei uma conta e não consigo entrar</b></summary>

Contas novas ficam pendentes. Entre como administrador e libere em **Usuários**.
</details>

<details>
<summary><b>Erro de “ONLY_FULL_GROUP_BY” no MySQL 8</b></summary>

O sistema já desliga essa opção na própria conexão. Se aparecer, confira se o arquivo `resources/dao/Conexao.php` é o desta versão.
</details>

## 🔒 Segurança

- Senhas guardadas com `password_hash`. Senhas antigas em texto puro são convertidas no primeiro login.
- Todo formulário tem proteção contra envio por outro site (CSRF), e todo texto exibido é escapado (XSS).
- Consultas ao banco com parâmetros (sem SQL montado com texto do usuário).
- ⚠️ A senha do banco do Railway está escrita no `Conexao.php` desde a versão original. O ideal é **trocar essa senha no Railway** e passar a nova pela variável `DB_PASS`.

---

<div align="center">

Feito por **Eduardo**, **Rafaela** e **Vinicius** · ZenEstoque, paz para o seu estoque

</div>
