    </main>
</div>

<nav class="zen-tabbar" aria-label="Navegação rápida">
    <a href="index.php" class="<?= $ativo === 'inicio' ? 'ativo' : '' ?>"><i class="bi bi-house-door<?= $ativo === 'inicio' ? '-fill' : '' ?>"></i>Início</a>
    <a href="produtos.php" class="<?= $ativo === 'produtos' ? 'ativo' : '' ?>"><i class="bi bi-tags<?= $ativo === 'produtos' ? '-fill' : '' ?>"></i>Produtos</a>
    <a href="vender.php" class="vender"><i class="bi bi-cart3"></i>Vender</a>
    <a href="estoque.php" class="<?= in_array($ativo, ['estoque', 'validades'], true) ? 'ativo' : '' ?>"><i class="bi bi-box-seam<?= in_array($ativo, ['estoque', 'validades'], true) ? '-fill' : '' ?>"></i>Estoque</a>
    <a href="editar.php" class="<?= !in_array($ativo, ['inicio', 'produtos', 'vender', 'estoque', 'validades'], true) ? 'ativo' : '' ?>"><i class="bi bi-grid<?= !in_array($ativo, ['inicio', 'produtos', 'vender', 'estoque', 'validades'], true) ? '-fill' : '' ?>"></i>Mais</a>
</nav>

<div class="modal fade" id="modalConfirmar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-body text-center p-4">
                <div class="item-ic tom-danger mx-auto mb-3"><i class="bi bi-exclamation-triangle"></i></div>
                <p class="mb-0 fw-semibold" data-texto></p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-claro flex-fill" data-bs-dismiss="modal">Voltar</button>
                <button type="button" class="btn btn-danger flex-fill" data-ok>Confirmar</button>
            </div>
        </div>
    </div>
</div>

<script src="../vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="../js/zen.js?v=5"></script>
<?php foreach ($scripts ?? [] as $s): ?>
<script src="../js/<?= e($s) ?>?v=4"></script>
<?php endforeach; ?>
</body>
</html>
