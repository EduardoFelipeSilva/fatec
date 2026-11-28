<?php
// Validades: central de avisos de vencimento.
// Verde: mais de 7 dias · Amarelo: 3 a 7 dias · Vermelho: até 2 dias.
// Lotes perto de vencer entram sozinhos na promoção automática; lotes
// vencidos não podem ser vendidos e têm o botão de baixa como perda.
require_once '../lib/app.php';
$usuario = exigirLogin();
$todos = ValidadeDao::lotes();
$resumo = ValidadeDao::resumo($todos);
$cfg = ConfiguracaoDao::get();
$faixa = opcao('faixa', array_merge([''], array_keys(FAIXAS)), '');
$lotes = $faixa ? array_values(array_filter($todos, fn($l) => $l['faixa']['chave'] === $faixa)) : $todos;
$emPromo = count(array_filter($todos, fn($l) => $l['promocao_pct'] > 0));
$titulo = 'Validades';
$subtitulo = count($todos) . ' lote(s) com validade · ' . $emPromo . ' em promoção';
$ativo = 'validades';
include 'layout/inicio.php';
$avisos = [
    ['vencido', 'x-octagon-fill', 'danger', 'lote(s) vencido(s)', 'unid. bloqueadas para venda · ' . dinheiro($resumo['vencido']['custo']) . ' de custo. Dê baixa como perda.'],
    ['vermelho', 'exclamation-circle-fill', 'danger', 'lote(s) vencem em até 2 dias', $cfg['promo_ativa'] ? "Já estão com {$cfg['promo_vermelho']}% de desconto no caixa. Coloque na vitrine." : 'Promoção automática desligada.'],
    ['amarelo', 'clock-fill', 'warning', 'lote(s) vencem de 3 a 7 dias', $cfg['promo_ativa'] ? "Promoção automática de {$cfg['promo_amarelo']}% no caixa." : 'Promoção automática desligada.'],
];
?>
<div class="row g-3">
    <div class="col-xl-8">
        <?php $temAviso = false; foreach ($avisos as [$k, $ic, $tom, $txt, $det]): if (!$resumo[$k]['lotes']) continue; $temAviso = true; ?>
            <div class="aviso tom-<?= $tom ?>" style="border:1px solid currentColor;border-color:color-mix(in srgb,currentColor 25%,transparent)">
                <i class="bi bi-<?= $ic ?>"></i>
                <div><b><?= $resumo[$k]['lotes'] ?> <?= $txt ?></b><?= $k === 'vencido' ? $resumo[$k]['unidades'] . ' ' : '' ?><?= e($det) ?></div>
            </div>
        <?php endforeach; ?>
        <?php if (!$temAviso): ?>
            <div class="aviso tom-success"><i class="bi bi-check-circle-fill"></i><div><b>Tudo no prazo</b>Nenhum lote vencido ou vencendo nos próximos 7 dias.</div></div>
        <?php endif; ?>

        <div class="grade-4 my-3">
            <?php foreach (FAIXAS as $k => $fx): $n = $resumo[$k]; $ligado = $faixa === $k; $cor = $n['lotes'] || $k === 'verde' ? $fx['tom'] : 'muted'; ?>
                <a class="stat text-reset d-block" href="validades.php<?= $ligado ? '' : '?faixa=' . $k ?>" style="<?= $ligado ? 'outline:3px solid var(--roxo);outline-offset:-1px' : '' ?>">
                    <div class="ic tom-<?= $cor ?>"><i class="bi bi-<?= $fx['icone'] ?>"></i></div>
                    <div class="num"><?= $n['lotes'] ?></div>
                    <div class="rot"><b class="text-2"><?= $fx['titulo'] ?></b><br><?= $n['unidades'] ?> unid.</div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="barra-filtros">
            <div class="busca"><i class="bi bi-search"></i><input class="form-control" data-filtrar="#lotes" placeholder="Buscar produto, local ou lote"></div>
            <?php if ($faixa): ?><a href="validades.php" class="btn btn-claro"><i class="bi bi-x"></i> <?= FAIXAS[$faixa]['titulo'] ?></a><?php endif; ?>
        </div>

        <div class="secao"><h2>Lotes por vencimento</h2><small class="muted"><?= count($lotes) ?> lote(s)</small></div>
        <?php if (!$todos && ehAdmin($usuario)): ?>
            <div class="cartao vazio"><i class="bi bi-hourglass"></i><b>Nenhum lote com validade</b>Dê entrada em perecíveis ou crie lotes de exemplo para ver a central funcionando.
                <form method="post" action="../controller/controllerConfiguracao.php" class="mt-3"><?= csrfCampo() ?><input type="hidden" name="acao" value="LotesExemplo"><button class="btn btn-suave"><i class="bi bi-magic"></i> Criar lotes de exemplo</button></form>
            </div>
        <?php endif; ?>
        <div class="grade" id="lotes" style="grid-template-columns:repeat(auto-fill,minmax(min(100%,280px),1fr))">
            <?php foreach ($lotes as $l): $fx = $l['faixa']; $venc = $fx['chave'] === 'vencido'; ?>
                <div class="item borda-<?= $fx['tom'] ?>" data-busca="<?= e($l['produto'] . ' ' . $l['armazenamento'] . ' ' . $l['lote']) ?>">
                    <div class="item-topo">
                        <div class="flex-grow-1 min-w-0">
                            <h3><?= e($l['produto']) ?></h3>
                            <div class="sub"><?= e($l['armazenamento']) ?> · <?= e($l['lote'] ?: 'sem lote') ?></div>
                        </div>
                        <div class="qtd-box tom-<?= $fx['tom'] ?>" style="width:50px;height:50px"><b><?= (int) $l['quantidade'] ?></b><small>unid.</small></div>
                    </div>
                    <div class="tags">
                        <span class="pill tom-<?= $fx['tom'] ?>"><i class="bi bi-<?= $fx['icone'] ?>"></i> <?= textoDias($l['dias']) ?></span>
                        <span class="pill tom-muted"><i class="bi bi-calendar-event"></i> <?= dataBR($l['data_validade']) ?></span>
                        <?php if ($l['promocao_pct']): ?><span class="pill tom-success"><i class="bi bi-lightning-charge"></i> −<?= $l['promocao_pct'] ?>% · <?= dinheiro($l['preco_promocional']) ?></span><?php endif; ?>
                    </div>
                    <?php if ($venc): ?>
                        <form method="post" action="../controller/controllerEstoque.php" data-confirmar="Dar baixa em <?= (int) $l['quantidade'] ?> un. de <?= e($l['produto']) ?> como perda por vencimento?" data-botao="Dar baixa">
                            <?= csrfCampo() ?><input type="hidden" name="acao" value="BaixaVencido"><input type="hidden" name="id" value="<?= $l['id_estoque'] ?>"><input type="hidden" name="voltar" value="../views/validades.php">
                            <button class="btn btn-danger btn-sm w-100"><i class="bi bi-trash3"></i> Dar baixa (perda)</button>
                        </form>
                    <?php elseif ($fx['chave'] !== 'verde'): ?>
                        <a class="btn btn-suave btn-sm" href="vender.php?produto=<?= $l['id_produto'] ?>"><i class="bi bi-cart3"></i> Vender agora</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="cartao vazio" id="semResultado" style="display:none"><i class="bi bi-search"></i><b>Nada encontrado</b></div>
    </div>

    <div class="col-xl-4">
        <div class="cartao" style="position:sticky;top:calc(var(--topo) + 20px)">
            <div class="cartao-titulo"><h3><i class="bi bi-lightning-charge text-success"></i> Promoção automática</h3></div>
            <p class="text-2" style="font-size:.88rem">Lotes perto de vencer saem com desconto no caixa, sozinhos. O preço nunca fica abaixo do custo.</p>
            <?php if (ehAdmin($usuario)): ?>
                <form method="post" action="../controller/controllerConfiguracao.php">
                    <?= csrfCampo() ?><input type="hidden" name="acao" value="Promocao">
                    <div class="form-check form-switch d-flex align-items-center gap-2 ps-0 mb-3">
                        <label class="form-check-label fw-bold flex-grow-1" for="promoAtiva">Desconto por validade no caixa</label>
                        <input class="form-check-input ms-0" type="checkbox" role="switch" id="promoAtiva" name="promo_ativa" value="1" <?= $cfg['promo_ativa'] ? 'checked' : '' ?>>
                    </div>
                    <?php foreach (['promo_vermelho' => ['danger', 'Até 2 dias'], 'promo_amarelo' => ['warning', '3 a 7 dias']] as $campo => [$tom, $rot]): ?>
                        <label class="form-label"><span class="pill tom-<?= $tom ?>"><?= $rot ?></span> desconto de</label>
                        <div class="opcoes mb-3">
                            <?php foreach ([0, 10, 15, 20, 25, 30, 40, 50] as $v): ?>
                                <label style="flex:1 1 20%"><input type="radio" name="<?= $campo ?>" value="<?= $v ?>" <?= (int) $cfg[$campo] === $v ? 'checked' : '' ?>><span><?= $v ?>%</span></label>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                    <button class="btn btn-primary w-100"><i class="bi bi-check2"></i> Salvar promoção</button>
                </form>
                <?php if ($todos): ?>
                    <form method="post" action="../controller/controllerConfiguracao.php" class="mt-2" data-confirmar="Criar 16 lotes de exemplo (perecíveis com validades variadas)?" data-botao="Criar">
                        <?= csrfCampo() ?><input type="hidden" name="acao" value="LotesExemplo"><button class="btn btn-claro btn-sm w-100"><i class="bi bi-magic"></i> Criar lotes de exemplo</button>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <div class="d-flex justify-content-between"><span class="pill tom-danger">Até 2 dias</span><b><?= $cfg['promo_ativa'] ? $cfg['promo_vermelho'] . '%' : 'desligada' ?></b></div>
                    <div class="d-flex justify-content-between"><span class="pill tom-warning">3 a 7 dias</span><b><?= $cfg['promo_ativa'] ? $cfg['promo_amarelo'] . '%' : 'desligada' ?></b></div>
                    <small class="muted">Só o administrador muda esses valores.</small>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'layout/fim.php'; ?>
