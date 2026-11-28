<?php
// Tela antiga: agora a edição fica em cadastro.php
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? $_GET['id_categoria'] ?? 0);
header('Location: cadastro.php?e=categoria' . ($id ? '&id=' . $id : ''));
