<?php
// Estoque: cada lote em um cartão, com quantidade, validade, ocupação do local
// e as ações de entrada, saída, ajuste e transferência.
require_once '../lib/app.php';
$usuario = exigirLogin();
$f = [
    'busca' => trim($_GET['busca'] ?? ''),
    'filtro' => opcao('filtro', ['todos', 'baixo', 'validade'], 'todos'),
    'ordem' => opcao('ordem', array_keys(EstoqueDao::ORDENS), 'recentes'),
    'local' => (int) ($_GET['local'] ?? 0),
];
$lotes = EstoqueDao::listar($f);
$cont = EstoqueDao::contagens();
$locais = EstoqueDao::locais();
$titulo = 'Estoque';
$subtitulo = count($lotes) . ' lote(s) em estoque';
$ativo = 'estoque';
$acoesTopo = '<a href="movimentacoes.php" class="icone-btn" title="Histórico de movimentações" aria-label="Histórico de movimentações"><i class="bi bi-clock-history"></i></a>
    <a href="cadastroEstoque.php" class="btn btn-suave so-pc"><i class="bi bi-box-arrow-in-down"></i> Nova entrada</a>';
$url = fn($m) => 'estoque.php?' . http_build_query(array_filter(array_merge($f, $m), fn($v) => $v !== '' && $v !== 0 && $v !== 'todos'));
$self = 'estoque.php?' . http_build_query($_GET);
include 'layout/inicio.php';
?>
<form class="barra-filtros" method="get">
    <div class="busca"><i class="bi bi-search"></i><input class="form-control" name="busca" value="<?= e($f['busca']) ?>" placeholder="Buscar produto, local, lote ou código"></div>
    <select class="form-select" name="local" style="max-width:230px" onchange="this.form.submit()">
        <option value="">Todos os locais</option>
        <?php foreach ($locais as $l): ?><option value="<?= $l['id_armazenamento'] ?>" <?= $f['local'] == $l['id_armazenamento'] ? 'selected' : '' ?>><?= e($l['nome']) ?></option><?php endforeach; ?>
    </select>
    <input type="hidden" name="filtro" value="<?= e($f['filtro']) ?>"><input type="hidden" name="ordem" value="<?= e($f['ordem']) ?>">
    <button class="btn btn-primary"><i class="bi bi-search"></i><span class="so-tablet-pc">Buscar</span></button>
</form>
<div class="chips mb-2">
    <a class="chip <?= $f['filtro'] === 'todos' ? 'ativo' : '' ?>" href="<?= e($url(['filtro' => 'todos'])) ?>"><i class="bi bi-grid"></i> Todos <span class="n"><?= $cont['todos'] ?></span></a>
    <a class="chip <?= $f['filtro'] === 'baixo' ? 'ativo' : '' ?>" href="<?= e($url(['filtro' => 'baixo'])) ?>"><i class="bi bi-exclamation-triangle"></i> Baixo <span class="n"><?= $cont['baixo'] ?></span></a>
    <a class="chip <?= $f['filtro'] === 'validade' ? 'ativo' : '' ?>" href="<?= e($url(['filtro' => 'validade'])) ?>"><i class="bi bi-hourglass-split"></i> Vencendo <span class="n"><?= $cont['validade'] ?></span></a>
</div>
<div class="chips mb-3">
    <?php foreach (['recentes' => 'Recentes', 'produto' => 'Produto', 'local' => 'Local', 'validade' => 'Validade', 'quantidade' => 'Quantidade'] as $k => $r): ?>
        <a class="chip <?= $f['ordem'] === $k ? 'ativo' : '' ?>" style="padding:6px 12px;font-size:.78rem" href="<?= e($url(['ordem' => $k])) ?>"><?= $r ?></a>
    <?php endforeach; ?>
</div>

<?php if (!$lotes): ?>
    <div class="cartao vazio"><i class="bi bi-box-seam"></i><b>Nada encontrado</b>Nenhum lote com esses filtros.<div class="mt-3"><a href="cadastroEstoque.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Dar entrada</a></div></div>
<?php endif; ?>

<div class="grade">
<?php foreach ($lotes as $l):
    $vencido = $l['faixa'] && $l['faixa']['chave'] === 'vencido';
    $ocup = $l['capacidade'] ? min(100, $l['ocupacao'] / $l['capacidade'] * 100) : 0;
    $borda = $l['faixa'] && $l['faixa']['chave'] !== 'verde' ? 'borda-' . $l['faixa']['tom'] : '';
    $campos = e(json_encode(['id' => $l['id_estoque'], 'produto' => $l['produto'], 'local' => $l['armazenamento'], 'qtd' => (int) $l['quantidade'], 'lote' => $l['lote'] ?: 'sem lote'], JSON_UNESCAPED_UNICODE)); ?>
    <div class="item <?= $borda ?>">
        <div class="item-topo">
            <div class="qtd-box"><b><?= (int) $l['quantidade'] ?></b><small>unid.</small></div>
            <div class="flex-grow-1 min-w-0">
                <h3><?= e($l['produto']) ?></h3>
                <div class="sub"><i class="bi bi-geo-alt"></i> <?= e($l['armazenamento']) ?><?= $l['setor'] ? ' · ' . e($l['setor']) : '' ?></div>
                <div class="tags mt-2">
                    <?php if ($l['faixa']): ?><span class="pill tom-<?= $l['faixa']['tom'] ?>"><i class="bi bi-<?= $l['faixa']['icone'] ?>"></i> <?= textoDias($l['dias']) ?></span><?php endif; ?>
                    <?php if ($l['baixo']): ?><span class="pill tom-warning"><i class="bi bi-exclamation-triangle"></i> Baixo (<?= (int) $l['total_produto'] ?>/<?= (int) $l['estoque_minimo'] ?>)</span><?php endif; ?>
                </div>
            </div>
        </div>
        <div class="d-flex justify-content-between muted" style="font-size:.8rem">
            <span>Lote <b class="text-2"><?= e($l['lote'] ?: '—') ?></b></span>
            <span>Validade <b class="text-2"><?= dataBR($l['data_validade']) ?></b></span>
        </div>
        <div>
            <div class="d-flex justify-content-between muted" style="font-size:.75rem"><span>Ocupação do local</span><span><?= (int) $l['ocupacao'] ?>/<?= (int) $l['capacidade'] ?></span></div>
            <div class="barra <?= $ocup > 90 ? 'danger' : ($ocup > 70 ? 'warning' : 'info') ?> mt-1"><span style="width:<?= max(2, $ocup) ?>%"></span></div>
        </div>
        <div class="acoes">
            <?php if ($vencido): ?>
                <form method="post" action="../controller/controllerEstoque.php" class="flex-grow-1 d-flex" data-confirmar="Dar baixa em <?= (int) $l['quantidade'] ?> un. de <?= e($l['produto']) ?> como perda por vencimento?" data-botao="Dar baixa">
                    <?= csrfCampo() ?><input type="hidden" name="acao" value="BaixaVencido"><input type="hidden" name="id" value="<?= $l['id_estoque'] ?>"><input type="hidden" name="voltar" value="<?= e($self) ?>">
                    <button class="btn btn-danger btn-sm flex-grow-1"><i class="bi bi-trash3"></i> Dar baixa (vencido)</button>
                </form>
            <?php else: ?>
                <button class="btn btn-tom-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalEntrada" data-campos="<?= $campos ?>"><i class="bi bi-plus-circle"></i> Entrada</button>
                <a class="btn btn-tom-danger btn-sm" href="vender.php?produto=<?= $l['id_produto'] ?>"><i class="bi bi-cart3"></i> Vender</a>
            <?php endif; ?>
            <div class="dropdown">
                <button class="btn btn-claro btn-sm btn-icone" data-bs-toggle="dropdown" aria-label="Mais ações de <?= e($l['produto']) ?>"><i class="bi bi-three-dots"></i></button>
                <div class="dropdown-menu dropdown-menu-end">
                    <button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalSaida" data-campos="<?= $campos ?>"><i class="bi bi-box-arrow-up"></i> Saída (perda, avaria, consumo)</button>
                    <button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalTransferir" data-campos="<?= $campos ?>"><i class="bi bi-arrow-left-right"></i> Transferir de local</button>
                    <button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalAjustar" data-campos="<?= $campos ?>"><i class="bi bi-sliders"></i> Ajustar pela contagem</button>
                    <a class="dropdown-item" href="movimentacoes.php?lote=<?= $l['id_estoque'] ?>"><i class="bi bi-clock-history"></i> Histórico deste lote</a>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div>

<?php
// Modais das ações (os dados do lote chegam pelo botão, em data-campos)
$modal = function ($id, $tituloM, $acao, $corpo, $botao, $cor = 'primary') use ($self) { ?>
    <div class="modal fade" id="<?= $id ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="../controller/controllerEstoque.php">
                <?= csrfCampo() ?><input type="hidden" name="acao" value="<?= $acao ?>"><input type="hidden" name="id" data-campo="id"><input type="hidden" name="voltar" value="<?= e($self) ?>">
                <div class="modal-header"><h5 class="modal-title"><?= $tituloM ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
                <div class="modal-body">
                    <div class="previa mb-3"><b data-campo="produto"></b><div class="muted" style="font-size:.82rem"><span data-campo="local"></span> · lote <span data-campo="lote"></span> · <span data-campo="qtd"></span> un. agora</div></div>
                    <?= $corpo ?>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-claro" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-<?= $cor ?>"><?= $botao ?></button></div>
            </form>
        </div>
    </div>
<?php };
$qtd = '<label class="form-label">Quantidade</label><input class="form-control" type="number" name="quantidade" min="1" required placeholder="0">';
$modal('modalEntrada', 'Entrada no lote', 'Entrada', $qtd . '<div class="form-text">A mercadoria entra neste mesmo lote e validade. Para outra validade, use <a href="cadastroEstoque.php">Nova entrada</a>.</div>', '<i class="bi bi-plus-circle"></i> Adicionar', 'success');
$modal('modalSaida', 'Saída do estoque', 'Saida', '<div class="mb-3"><label class="form-label">Motivo</label><select class="form-select" name="motivo" required><option value="perda">Perda</option><option value="avaria">Avaria / quebra</option><option value="consumo">Consumo interno</option><option value="devolucao">Devolução ao fornecedor</option></select><div class="form-text">Venda é feita pelo caixa (botão Vender), com pagamento e recibo.</div></div>' . $qtd . '<label class="form-label mt-3">Observação</label><input class="form-control" name="observacao" maxlength="150" placeholder="Opcional">', '<i class="bi bi-box-arrow-up"></i> Registrar saída', 'danger');
$opcoesLocais = implode('', array_map(fn($x) => '<option value="' . $x['id_armazenamento'] . '">' . e($x['nome']) . ' (' . max(0, $x['capacidade'] - $x['ocupacao']) . ' livres)</option>', $locais));
$modal('modalTransferir', 'Transferir de local', 'Transferir', '<div class="mb-3"><label class="form-label">Para onde</label><select class="form-select" name="destino" required><option value="">Selecione o local de destino</option>' . $opcoesLocais . '</select></div>' . $qtd, '<i class="bi bi-arrow-left-right"></i> Transferir');
$modal('modalAjustar', 'Ajustar pela contagem', 'Ajustar', '<label class="form-label">Quantidade contada</label><input class="form-control" type="number" name="quantidade" min="0" required data-campo="qtd"><label class="form-label mt-3">Motivo</label><input class="form-control" name="observacao" maxlength="150" placeholder="Ex.: inventário do mês">', '<i class="bi bi-check2"></i> Salvar ajuste', 'warning');
?>
<a href="cadastroEstoque.php" class="btn btn-primary btn-lg so-celular" style="position:fixed;right:16px;bottom:84px;z-index:1025;border-radius:18px;box-shadow:var(--sombra-forte)"><i class="bi bi-box-arrow-in-down"></i> Entrada</a>
<?php include 'layout/fim.php'; ?>
