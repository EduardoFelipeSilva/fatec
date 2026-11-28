<?php
// Exporta os relatórios: Excel (CSV com ";" e acentos) ou PDF (página pronta para imprimir/salvar).
require_once '../lib/app.php';
$usuario = exigirLogin();
$tipo = opcao('tipo', ['vendas', 'resumo', 'validades'], 'vendas');
$dias = (int) opcao('dias', ['7', '15', '30', '90'], '7');
$formato = opcao('formato', ['csv', 'pdf'], 'csv');
$rel = RelatorioDao::exportacao($tipo, $dias);
$arquivo = 'zenestoque-' . $rel['arquivo'] . '-' . hojeISO();

if ($formato === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $arquivo . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM: o Excel abre com acentos
    fputcsv($out, [$rel['titulo']], ';');
    fputcsv($out, [$rel['subtitulo']], ';');
    foreach ($rel['secoes'] as $s) {
        fputcsv($out, [], ';');
        fputcsv($out, [$s['titulo']], ';');
        fputcsv($out, $s['colunas'], ';');
        foreach ($s['linhas'] as $l) {
            fputcsv($out, $l, ';');
        }
    }
    fclose($out);
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($arquivo) ?></title>
<style>
  @page { size: A4; margin: 14mm; }
  body { font-family: "Inter", "Segoe UI", Arial, sans-serif; color: #1f1b2d; font-size: 11px; margin: 0; padding: 18px; }
  header { display: flex; align-items: center; gap: 12px; border-bottom: 3px solid #6f42c1; padding-bottom: 10px; margin-bottom: 16px; }
  header img { width: 42px; height: 42px; }
  h1 { font-size: 20px; margin: 0; color: #5a32a3; }
  header small { color: #5e5a72; }
  h2 { font-size: 13px; margin: 18px 0 6px; color: #5a32a3; }
  table { width: 100%; border-collapse: collapse; }
  th { background: #6f42c1; color: #fff; text-align: left; padding: 6px 8px; font-size: 10px; }
  td { padding: 5px 8px; border-bottom: 1px solid #ece8f5; }
  tr:nth-child(even) td { background: #faf8fe; }
  footer { margin-top: 20px; color: #8a869c; font-size: 9px; }
  .acoes { margin-bottom: 14px; } .acoes button { background: #6f42c1; color: #fff; border: 0; padding: 8px 14px; border-radius: 8px; font-weight: 700; cursor: pointer; }
  @media print { .acoes { display: none; } body { padding: 0; } }
</style>
</head>
<body>
<div class="acoes"><button onclick="window.print()">Salvar como PDF / Imprimir</button></div>
<header>
  <img src="../public/Logo/logo.png" alt="">
  <div><h1><?= e($rel['titulo']) ?></h1><small>ZenEstoque · <?= e($rel['subtitulo']) ?> · gerado em <?= dataHoraBR(agora()) ?> por <?= e($usuario['nome']) ?></small></div>
</header>
<?php foreach ($rel['secoes'] as $s): ?>
  <h2><?= e($s['titulo']) ?></h2>
  <table>
    <tr><?php foreach ($s['colunas'] as $c): ?><th><?= e($c) ?></th><?php endforeach; ?></tr>
    <?php foreach ($s['linhas'] as $l): ?><tr><?php foreach ($l as $c): ?><td><?= e($c) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
    <?php if (!$s['linhas']): ?><tr><td colspan="<?= count($s['colunas']) ?>">Sem dados no período.</td></tr><?php endif; ?>
  </table>
<?php endforeach; ?>
<footer>Valores em reais (R$). Relatório gerado pelo ZenEstoque.</footer>
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
</body>
</html>
