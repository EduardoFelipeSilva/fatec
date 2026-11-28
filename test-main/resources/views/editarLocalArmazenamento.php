<?php
// Tela antiga: agora a edição fica em cadastro.php
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? $_GET['id_armazenamento'] ?? 0);
header('Location: cadastro.php?e=armazenamento' . ($id ? '&id=' . $id : ''));
