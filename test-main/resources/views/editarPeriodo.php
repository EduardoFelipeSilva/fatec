<?php
// Tela antiga: agora a edição fica em cadastro.php
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? $_GET['id_periodo'] ?? 0);
header('Location: cadastro.php?e=periodo' . ($id ? '&id=' . $id : ''));
