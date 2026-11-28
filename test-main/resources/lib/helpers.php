<?php
// Funções usadas em todo o sistema: formatação, sessão, mensagens e segurança.

const STATUS_ATIVO = 1;
const STATUS_PENDENTE = 2;
const STATUS_BLOQUEADO = 5;
const NIVEL_ADMIN = 1;
const NIVEL_OPERADOR = 2;

// Escapa texto para HTML (evita XSS)
function e($texto)
{
    return htmlspecialchars((string) ($texto ?? ''), ENT_QUOTES, 'UTF-8');
}

function arred($n)
{
    return round((float) $n, 2);
}

function dinheiro($valor)
{
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

function numero($valor, $casas = 0)
{
    return number_format((float) $valor, $casas, ',', '.');
}

function pct($valor, $casas = 0)
{
    return numero($valor, $casas) . '%';
}

// Lê "12,50" ou "12.50" como número
function lerNumero($valor)
{
    $v = trim((string) $valor);
    if ($v === '') {
        return null;
    }
    if (strpos($v, ',') !== false) {
        $v = str_replace(['.', ','], ['', '.'], $v);
    }
    return is_numeric($v) ? (float) $v : null;
}

function hojeISO()
{
    return date('Y-m-d');
}

function agora()
{
    return date('Y-m-d H:i:s');
}

function dataBR($iso)
{
    if (!$iso) {
        return '—';
    }
    $t = strtotime($iso);
    return $t ? date('d/m/Y', $t) : '—';
}

function dataHoraBR($iso)
{
    if (!$iso) {
        return '—';
    }
    $t = strtotime($iso);
    return $t ? date('d/m/Y H:i', $t) : '—';
}

function dataValida($iso)
{
    $d = DateTime::createFromFormat('Y-m-d', (string) $iso);
    return $d && $d->format('Y-m-d') === $iso;
}

function iniciais($nome)
{
    $nome = trim((string) $nome);
    return $nome === '' ? '?' : mb_strtoupper(mb_substr($nome, 0, 1));
}

function saudacao()
{
    $h = (int) date('H');
    return $h < 12 ? 'Bom dia' : ($h < 18 ? 'Boa tarde' : 'Boa noite');
}

function primeiroNome($nome)
{
    $partes = preg_split('/\s+/', trim((string) $nome));
    return mb_convert_case($partes[0] ?? '', MB_CASE_TITLE, 'UTF-8');
}

// ---------- Sessão e acesso ----------

function usuarioAtual($recarregar = false)
{
    static $usuario = false;
    if (empty($_SESSION['usuario_id'])) {
        return null;
    }
    if ($usuario === false || $recarregar) {
        $usuario = UsuarioDao::selectById($_SESSION['usuario_id']) ?: null;
    }
    return $usuario;
}

function ehAdmin($usuario = null)
{
    $u = $usuario ?? usuarioAtual();
    return $u && (int) $u['nivel_acesso'] === NIVEL_ADMIN;
}

// Página exige login. Quem foi bloqueado depois de entrar é desconectado.
function exigirLogin()
{
    $u = usuarioAtual();
    if (!$u || (int) $u['id_status'] !== STATUS_ATIVO) {
        $_SESSION = [];
        header('Location: login.php');
        exit();
    }
    return $u;
}

function exigirAdmin()
{
    $u = exigirLogin();
    if (!ehAdmin($u)) {
        flash('erro', 'Apenas o administrador pode acessar essa área.');
        header('Location: index.php');
        exit();
    }
    return $u;
}

// ---------- Mensagens (aparecem uma vez na próxima página) ----------

function flash($tipo, $mensagem)
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

function pegarFlashes()
{
    $lista = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $lista;
}

function redirecionar($url)
{
    header('Location: ' . $url);
    exit();
}

// Volta para a página anterior (ou para o destino padrão)
function voltar($padrao = '../views/index.php')
{
    $destino = $_POST['voltar'] ?? $padrao;
    if (!preg_match('/^[\w\/\.\-\?=&%]+$/', $destino)) {
        $destino = $padrao;
    }
    redirecionar($destino);
}

// ---------- Proteção contra envio de formulário por outro site (CSRF) ----------

function csrfToken()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrfCampo()
{
    return '<input type="hidden" name="csrf" value="' . csrfToken() . '">';
}

function verificarCsrf()
{
    $enviado = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals(csrfToken(), (string) $enviado)) {
        http_response_code(400);
        exit('Sessão expirada. Volte e tente de novo.');
    }
}

function responderJson($dados, $codigo = 200)
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit();
}

// Valor de um filtro da URL limitado a uma lista de opções
function opcao($chave, array $permitidas, $padrao)
{
    $v = $_GET[$chave] ?? $padrao;
    return in_array($v, $permitidas, true) ? $v : $padrao;
}

// Normaliza nomes para comparar (sem acento, minúsculo)
function normalizar($texto)
{
    $t = mb_strtolower(trim((string) $texto), 'UTF-8');
    $t = strtr($t, ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c']);
    return preg_replace('/\s+/', ' ', $t);
}

// "sábado, 28 de novembro" sem depender do locale do servidor
function strftime_br($ts = null)
{
    $ts = $ts ?? time();
    $dias = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
    $meses = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
    return $dias[(int) date('w', $ts)] . ', ' . (int) date('j', $ts) . ' de ' . $meses[(int) date('n', $ts)];
}
