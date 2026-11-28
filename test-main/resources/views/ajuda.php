<?php
// Central de ajuda: passo a passo do dia a dia e perguntas frequentes.
require_once '../lib/app.php';
$usuario = exigirLogin();
$titulo = 'Central de ajuda';
$subtitulo = 'Como usar o ZenEstoque';
$ativo = 'ajuda';
include 'layout/inicio.php';
$passos = [
    ['tags', 'purple', 'Cadastre o produto', 'Em Produtos > Novo, informe preço, custo, estoque mínimo e o prazo de validade (perecíveis).', 'cadastroProduto.php'],
    ['box-arrow-in-down', 'success', 'Dê entrada no estoque', 'Escolha o produto, a quantidade e o local. A validade e o lote já vêm preenchidos.', 'cadastroEstoque.php'],
    ['cart3', 'info', 'Venda no caixa', 'Toque nos produtos ou leia o código de barras. O sistema tira primeiro o lote que vence antes.', 'vender.php'],
    ['hourglass-split', 'danger', 'Acompanhe as validades', 'O sino mostra o que vence logo. Produtos perto do vencimento entram em promoção automática.', 'validades.php'],
    ['bar-chart-line', 'warning', 'Veja os resultados', 'Relatórios de vendas, lucro e perdas, com exportação para planilha ou PDF.', 'relatorios.php'],
];
$faq = [
    'Por que não consigo vender um produto?' => 'O produto precisa ter estoque em um lote que não esteja vencido. Lotes vencidos não podem ser vendidos: dê baixa neles em Validades ou Estoque.',
    'Como funciona a promoção automática?' => 'Lotes que vencem em 3 a 7 dias recebem um desconto (padrão 15%) e lotes que vencem em até 2 dias recebem outro maior (padrão 30%). O preço promocional nunca fica abaixo do custo. O administrador muda os percentuais em Validades.',
    'O que significam as cores de validade?' => 'Verde: mais de 7 dias. Amarelo: de 3 a 7 dias. Vermelho: até 2 dias. Vencido aparece separado e não pode ser vendido.',
    'Qual desconto posso dar no caixa?' => 'Operador pode dar até 10% de desconto na venda. Administrador pode dar até 50% e vender abaixo do custo.',
    'Como cancelo uma venda?' => 'Abra a venda em Vendas e toque em Cancelar. Só o administrador pode cancelar. Os produtos voltam para o estoque nos mesmos lotes.',
    'Como registro uma perda ou avaria?' => 'Em Estoque, abra o lote e use Saída. Escolha o motivo (perda, avaria, consumo ou devolução). Tudo fica no histórico de Movimentações.',
    'Como sei o que preciso comprar?' => 'A tela Reposição lista os produtos abaixo do estoque mínimo, separados por fornecedor, com a quantidade sugerida e o custo estimado.',
    'Criei minha conta e não consigo entrar.' => 'Toda conta nova fica pendente até um administrador liberar em Usuários. Peça a liberação para o responsável pela loja.',
    'Como deixo a tela mais confortável?' => 'No menu da sua conta (foto no canto superior) você liga o tema escuro e a fonte grande. A escolha fica salva neste aparelho.',
];
?>
<div class="destaque mb-3 d-flex align-items-center gap-3">
    <div class="item-ic" style="background:rgba(255,255,255,.18);color:#fff"><i class="bi bi-life-preserver"></i></div>
    <div><div class="valor" style="font-size:1.3rem">Olá, <?= e(primeiroNome($usuario['nome'])) ?>! Precisa de ajuda?</div><small>Veja o passo a passo do dia a dia e as dúvidas mais comuns.</small></div>
</div>
<div class="secao"><h2>Passo a passo</h2></div>
<div class="grade" style="grid-template-columns:repeat(auto-fill,minmax(min(100%,220px),1fr))">
    <?php foreach ($passos as $i => [$ic, $tom, $nome, $txt, $url]): ?>
        <a class="item text-reset" href="<?= $url ?>" style="text-decoration:none">
            <div class="d-flex align-items-center gap-2"><div class="item-ic tom-<?= $tom ?>"><i class="bi bi-<?= $ic ?>"></i></div><span class="pill tom-muted">Passo <?= $i + 1 ?></span></div>
            <h3 class="m-0" style="font-size:1rem"><?= $nome ?></h3>
            <div class="sub" style="font-size:.85rem"><?= $txt ?></div>
        </a>
    <?php endforeach; ?>
</div>
<div class="secao"><h2>Perguntas frequentes</h2></div>
<div class="barra-filtros"><div class="busca flex-grow-1"><i class="bi bi-search"></i><input class="form-control" data-filtrar="#faq" placeholder="Buscar uma dúvida"></div></div>
<div class="faq" id="faq">
    <?php foreach ($faq as $p => $r): ?>
        <details data-busca="<?= e($p . ' ' . $r) ?>"><summary><?= e($p) ?></summary><p><?= e($r) ?></p></details>
    <?php endforeach; ?>
</div>
<div class="cartao vazio" id="semResultado" style="display:none"><i class="bi bi-search"></i><b>Nenhuma dúvida encontrada</b>Tente outras palavras.</div>
<div class="cartao d-flex align-items-center gap-3 flex-wrap">
    <div class="item-ic tom-info"><i class="bi bi-chat-dots"></i></div>
    <div class="flex-grow-1"><b>Não encontrou o que precisava?</b><div class="muted" style="font-size:.88rem">Fale com o administrador da loja. Ele pode liberar acessos, cancelar vendas e ajustar a promoção.</div></div>
</div>
<?php include 'layout/fim.php'; ?>
