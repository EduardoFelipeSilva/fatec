<?php
// Conexão com o MySQL. Uma conexão por requisição, reaproveitada por todos os DAOs.
//
// Os dados de acesso vêm, nesta ordem:
//   1. do arquivo resources/config.local.php (se existir), para rodar no XAMPP;
//   2. das variáveis de ambiente DB_HOST, DB_PORT, DB_NAME, DB_USER e DB_PASS;
//   3. dos valores padrão abaixo (o banco do Railway que o sistema já usava).
//
// Na primeira conexão, a Migracao atualiza o banco para a versão 4 sozinha.
require_once __DIR__ . '/Migracao.php';

class Conexao
{
    private static $pdo = null;

    private static function config()
    {
        $padrao = [
            'host' => 'zephyr.proxy.rlwy.net',
            'porta' => '57309',
            'banco' => 'railway',
            'usuario' => 'root',
            'senha' => 'OegcwTymITDxxJIKHIMfoKbSwXmiFPjS',
        ];
        $ambiente = array_filter([
            'host' => getenv('DB_HOST'),
            'porta' => getenv('DB_PORT'),
            'banco' => getenv('DB_NAME'),
            'usuario' => getenv('DB_USER'),
            'senha' => getenv('DB_PASS'),
        ], fn($v) => $v !== false && $v !== '');
        $local = [];
        $arquivo = dirname(__DIR__) . '/config.local.php';
        if (is_file($arquivo)) {
            $local = include $arquivo;
        }
        return array_merge($padrao, $ambiente, is_array($local) ? $local : []);
    }

    public static function conectar()
    {
        if (self::$pdo) {
            return self::$pdo;
        }
        $c = self::config();
        try {
            $pdo = new PDO(
                "mysql:host={$c['host']};port={$c['porta']};dbname={$c['banco']};charset=utf8mb4",
                $c['usuario'],
                $c['senha']
            );
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec("SET time_zone = '" . date('P') . "'");
            // MySQL 8 vem com ONLY_FULL_GROUP_BY; as consultas agrupam pela chave do produto/local
            $pdo->exec("SET SESSION sql_mode = REPLACE(@@SESSION.sql_mode, 'ONLY_FULL_GROUP_BY', '')");
        } catch (PDOException $e) {
            http_response_code(500);
            die('Erro na conexão com o banco de dados. Confira o arquivo resources/config.local.php. (' . htmlspecialchars($e->getMessage()) . ')');
        }
        self::$pdo = $pdo;
        Migracao::executar($pdo);
        return $pdo;
    }

    // Atalhos para as consultas mais comuns
    public static function linhas($sql, array $params = [])
    {
        $stmt = self::conectar()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function linha($sql, array $params = [])
    {
        $stmt = self::conectar()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    public static function valor($sql, array $params = [])
    {
        $stmt = self::conectar()->prepare($sql);
        $stmt->execute($params);
        $v = $stmt->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function executar($sql, array $params = [])
    {
        $stmt = self::conectar()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public static function inserir($tabela, array $dados)
    {
        $colunas = array_keys($dados);
        $sql = "INSERT INTO `$tabela` (`" . implode('`,`', $colunas) . '`) VALUES (' . implode(',', array_fill(0, count($colunas), '?')) . ')';
        self::executar($sql, array_values($dados));
        return (int) self::conectar()->lastInsertId();
    }

    public static function atualizar($tabela, $pk, $id, array $dados)
    {
        $sets = implode(',', array_map(fn($c) => "`$c` = ?", array_keys($dados)));
        return self::executar("UPDATE `$tabela` SET $sets WHERE `$pk` = ?", [...array_values($dados), $id]);
    }

    // Executa uma função dentro de uma transação (tudo ou nada)
    public static function transacao(callable $fn)
    {
        $pdo = self::conectar();
        if ($pdo->inTransaction()) {
            return $fn($pdo);
        }
        $pdo->beginTransaction();
        try {
            $r = $fn($pdo);
            $pdo->commit();
            return $r;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
