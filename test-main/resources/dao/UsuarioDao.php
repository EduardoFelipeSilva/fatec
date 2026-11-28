<?php
// Usuários: login, cadastro (fica pendente até o administrador liberar),
// perfil e controle de acesso. Senhas guardadas com hash (password_hash).
class UsuarioDao
{
    public static function selectById($id)
    {
        return Conexao::linha('SELECT * FROM users WHERE id_user = ?', [$id]);
    }

    public static function porEmail($email)
    {
        return Conexao::linha('SELECT * FROM users WHERE email = ? LIMIT 1', [trim($email)]);
    }

    public static function emailExiste($email, $exceto = 0)
    {
        return (bool) Conexao::valor('SELECT COUNT(*) FROM users WHERE email = ? AND id_user <> ?', [trim($email), $exceto]);
    }

    // Confere a senha. Senhas antigas em texto puro viram hash no primeiro login.
    public static function autenticar($email, $senha)
    {
        $u = self::porEmail($email);
        $ok = false;
        if ($u && $u['senha'] !== null) {
            $info = password_get_info($u['senha']);
            if ($info['algo']) {
                $ok = password_verify($senha, $u['senha']);
            } elseif (hash_equals((string) $u['senha'], (string) $senha)) {
                $ok = true;
                Conexao::executar('UPDATE users SET senha = ? WHERE id_user = ?', [password_hash($senha, PASSWORD_DEFAULT), $u['id_user']]);
            }
        }
        if (!$ok) {
            throw new Exception('Email ou senha incorretos!');
        }
        if ((int) $u['id_status'] === STATUS_PENDENTE) {
            throw new Exception('Seu cadastro ainda não foi liberado. Aguarde a liberação do administrador.');
        }
        if ((int) $u['id_status'] === STATUS_BLOQUEADO) {
            throw new Exception('Seu acesso está bloqueado. Fale com o administrador.');
        }
        return $u;
    }

    private static function validar(array $d, $id = 0, $exigirSenha = true)
    {
        $erros = [];
        if (trim($d['nome'] ?? '') === '') {
            $erros[] = 'Digite seu nome.';
        }
        $cpf = preg_replace('/\D/', '', $d['cpf'] ?? '');
        if ($cpf === '') {
            $erros[] = 'Digite um CPF.';
        } elseif (strlen($cpf) !== 11) {
            $erros[] = 'O CPF deve conter 11 dígitos.';
        }
        $email = trim($d['email'] ?? '');
        if ($email === '') {
            $erros[] = 'Digite um email.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'Digite um email válido.';
        } elseif (self::emailExiste($email, $id)) {
            $erros[] = 'Este email já está cadastrado.';
        }
        if ($exigirSenha) {
            if (($d['senha'] ?? '') === '') {
                $erros[] = 'Digite uma senha.';
            } elseif (strlen($d['senha']) < 8) {
                $erros[] = 'A senha deve conter pelo menos 8 caracteres.';
            } elseif (isset($d['confirmar']) && $d['confirmar'] !== $d['senha']) {
                $erros[] = 'As senhas não conferem.';
            }
        }
        if ($erros) {
            throw new Exception(implode("\n", $erros));
        }
        return $cpf;
    }

    // Cadastro pela tela de login: entra como operador pendente
    public static function cadastrar(array $d)
    {
        $cpf = self::validar($d);
        return Conexao::inserir('users', [
            'nome' => trim($d['nome']), 'cpf' => $cpf, 'email' => trim($d['email']),
            'senha' => password_hash($d['senha'], PASSWORD_DEFAULT),
            'telefone' => trim($d['telefone'] ?? ''), 'endereco' => trim($d['endereco'] ?? ''),
            'cargo' => trim($d['cargo'] ?? '') ?: 'Operador', 'nivel_acesso' => NIVEL_OPERADOR,
            'foto' => null, 'id_status' => STATUS_PENDENTE, 'created_at' => agora(),
        ]);
    }

    public static function listar()
    {
        return Conexao::linhas('SELECT u.*, s.nome AS status_nome FROM users u LEFT JOIN status s ON s.id_status = u.id_status
            ORDER BY (u.id_status = 2) DESC, u.nome');
    }

    public static function contagem()
    {
        return Conexao::linha('SELECT COUNT(*) AS total, COUNT(CASE WHEN id_status = 2 THEN 1 END) AS pendentes,
            COUNT(CASE WHEN id_status = 1 THEN 1 END) AS ativos, COUNT(CASE WHEN id_status = 5 THEN 1 END) AS bloqueados,
            COUNT(CASE WHEN nivel_acesso = 1 AND id_status = 1 THEN 1 END) AS admins FROM users');
    }

    // Ações do administrador: liberar, recusar, bloquear, desbloquear, admin, operador
    public static function alterarAcesso($admin, $idAlvo, $acao)
    {
        if (!ehAdmin($admin)) {
            throw new Exception('Apenas o administrador pode alterar acessos.');
        }
        if ((int) $admin['id_user'] === (int) $idAlvo) {
            throw new Exception('Você não pode alterar o seu próprio acesso.');
        }
        $u = self::selectById($idAlvo);
        if (!$u) {
            throw new Exception('Usuário não encontrado.');
        }
        $admins = (int) Conexao::valor('SELECT COUNT(*) FROM users WHERE nivel_acesso = 1 AND id_status = 1');
        $ehAdminAtivo = (int) $u['nivel_acesso'] === NIVEL_ADMIN && (int) $u['id_status'] === STATUS_ATIVO;
        if (in_array($acao, ['bloquear', 'operador'], true) && $ehAdminAtivo && $admins <= 1) {
            throw new Exception('O sistema precisa de pelo menos um administrador ativo.');
        }
        switch ($acao) {
            case 'liberar':
            case 'desbloquear':
                Conexao::executar('UPDATE users SET id_status = 1 WHERE id_user = ?', [$idAlvo]);
                return "{$u['nome']} agora pode entrar no sistema.";
            case 'recusar':
                if ((int) $u['id_status'] !== STATUS_PENDENTE) {
                    throw new Exception('Só é possível recusar cadastros pendentes.');
                }
                Conexao::executar('DELETE FROM users WHERE id_user = ?', [$idAlvo]);
                return "Cadastro de {$u['nome']} recusado.";
            case 'bloquear':
                Conexao::executar('UPDATE users SET id_status = 5 WHERE id_user = ?', [$idAlvo]);
                return "{$u['nome']} foi bloqueado.";
            case 'admin':
                Conexao::executar('UPDATE users SET nivel_acesso = 1 WHERE id_user = ?', [$idAlvo]);
                return "{$u['nome']} agora é administrador.";
            case 'operador':
                Conexao::executar('UPDATE users SET nivel_acesso = 2 WHERE id_user = ?', [$idAlvo]);
                return "{$u['nome']} agora é operador.";
        }
        throw new Exception('Ação desconhecida.');
    }

    public static function atualizarPerfil($id, array $d, $foto = null)
    {
        $nome = trim($d['nome'] ?? '');
        $email = trim($d['email'] ?? '');
        if ($nome === '') {
            throw new Exception('Digite seu nome.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Digite um email válido.');
        }
        if (self::emailExiste($email, $id)) {
            throw new Exception('Este email já está em uso por outro usuário.');
        }
        $dados = ['nome' => $nome, 'email' => $email, 'telefone' => trim($d['telefone'] ?? ''), 'endereco' => trim($d['endereco'] ?? '')];
        if ($foto) {
            $dados['foto'] = $foto;
        }
        Conexao::atualizar('users', 'id_user', $id, $dados);
    }

    public static function trocarSenha($id, $atual, $nova, $confirmar)
    {
        $u = self::selectById($id);
        $info = password_get_info($u['senha'] ?? '');
        $confere = $info['algo'] ? password_verify($atual, $u['senha']) : hash_equals((string) $u['senha'], (string) $atual);
        if (!$confere) {
            throw new Exception('A senha atual está errada.');
        }
        if (strlen($nova) < 8) {
            throw new Exception('A nova senha deve ter pelo menos 8 caracteres.');
        }
        if ($nova !== $confirmar) {
            throw new Exception('As senhas novas não conferem.');
        }
        Conexao::executar('UPDATE users SET senha = ? WHERE id_user = ?', [password_hash($nova, PASSWORD_DEFAULT), $id]);
    }
}
