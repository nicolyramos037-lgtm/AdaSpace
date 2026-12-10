<?php

require_once __DIR__ . "/../config/conexao.php";

class PerfilSocialDAO
{
    private function consultar(string $sql, array $parametros): mysqli_result|int
    {
        global $conexao;
        $stmt = $conexao->prepare($sql);
        try {
            $stmt->bind_param(implode("", array_map(
                static fn ($valor) => is_int($valor) ? "i" : "s",
                $parametros
            )), ...$parametros);
            $stmt->execute();
            return $stmt->get_result() ?: $stmt->affected_rows;
        } finally {
            $stmt->close();
        }
    }

    public function usuarioAtivo(int $usuario): bool
    {
        return $this->consultar(
            "SELECT 1 FROM usuario WHERE id_usuario = ? AND status = 'ATIVO'", [$usuario]
        )->num_rows === 1;
    }

    public const FILTROS = [
        "pessoas" => "Pessoas",
        "empresas" => "Empresas",
        "mentoras" => "Mentoras",
        "minhas" => "Minhas conexões"
    ];

    private const MENTORA_ATIVA = "EXISTS (
        SELECT 1 FROM profissional p JOIN mentoria m USING (id_profissional)
        WHERE p.id_usuario = u.id_usuario AND p.status = 'ATIVO' AND m.status = 'APROVADA'
    )";

    public function listarRede(int $visitante, string $filtro, string $busca, int $pagina): array
    {
        $condicao = match ($filtro) {
            "empresas" => "u.tipo = 'EMPRESA' AND e.id_empresa IS NOT NULL",
            "mentoras" => "u.tipo = 'PROFISSIONAL' AND " . self::MENTORA_ATIVA,
            "minhas" => "EXISTS (
                SELECT 1 FROM perfil_amizade a
                WHERE a.menor = LEAST(u.id_usuario, ?) AND a.maior = GREATEST(u.id_usuario, ?) AND a.aceita = 1
            ) OR EXISTS (
                SELECT 1 FROM perfil_seguidor s WHERE s.seguido = u.id_usuario AND s.seguidor = ?
            )",
            default => "u.tipo = 'USUARIA'"
        };
        $args = [$visitante];
        if ($filtro === "minhas") {
            array_push($args, $visitante, $visitante, $visitante);
        }
        array_push($args, $busca, $busca, ($pagina - 1) * 24);

        return $this->consultar(
            "SELECT u.id_usuario, u.tipo, COALESCE(e.nome_fantasia, u.nome) AS nome,
                    COALESCE(pu.foto_perfil, '') AS foto_perfil,
                    COALESCE(pu.titulo_profissional, '') AS titulo_profissional
             FROM usuario u
             LEFT JOIN empresa e ON e.id_usuario = u.id_usuario AND u.tipo = 'EMPRESA' AND e.status = 'ATIVA'
             LEFT JOIN perfil_usuario pu ON pu.id_usuario = u.id_usuario
             WHERE u.status = 'ATIVO' AND u.id_usuario <> ? AND ($condicao)
               AND (u.tipo <> 'EMPRESA' OR e.id_empresa IS NOT NULL)
               AND (? = '' OR LOCATE(?, COALESCE(e.nome_fantasia, u.nome)) > 0)
             ORDER BY nome, u.id_usuario LIMIT 25 OFFSET ?", $args
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function empresaPublica(int $usuario): ?array
    {
        return $this->consultar(
            "SELECT e.nome_fantasia, COALESCE(e.descricao, '') AS descricao
             FROM empresa e JOIN usuario u USING (id_usuario)
             WHERE e.id_usuario = ? AND e.status = 'ATIVA' AND u.status = 'ATIVO' AND u.tipo = 'EMPRESA'",
            [$usuario]
        )->fetch_assoc();
    }

    public function tipoConexao(int $alvo): ?string
    {
        $usuario = $this->consultar(
            "SELECT CASE WHEN (u.tipo = 'EMPRESA' AND EXISTS (
                SELECT 1 FROM empresa e WHERE e.id_usuario = u.id_usuario AND e.status = 'ATIVA'
            )) OR (u.tipo = 'PROFISSIONAL' AND " . self::MENTORA_ATIVA . ") THEN 'seguir' WHEN u.tipo = 'USUARIA' THEN 'amizade' END AS relacao
             FROM usuario u WHERE u.id_usuario = ? AND u.status = 'ATIVO'", [$alvo]
        )->fetch_assoc();

        return $usuario["relacao"] ?? null;
    }

    public function conexao(int $alvo, int $visitante): ?array
    {
        $tipo = $this->tipoConexao($alvo);
        if ($tipo === null) return null;

        if ($tipo === "seguir") {
            $dados = $this->consultar(
                "SELECT COUNT(*) AS total, COALESCE(MAX(seguidor = ?), 0) AS seguiu
                 FROM perfil_seguidor s JOIN usuario u ON u.id_usuario = s.seguidor
                 WHERE seguido = ? AND u.status = 'ATIVO'", [$visitante, $alvo]
            )->fetch_assoc();
            return ["tipo" => $tipo, "total" => (int) $dados["total"], "seguiu" => (bool) $dados["seguiu"]];
        }

        $total = $this->consultar(
            "SELECT COUNT(*) AS total FROM perfil_amizade a
             JOIN usuario u ON u.id_usuario = IF(a.menor = ?, a.maior, a.menor)
             WHERE a.aceita = 1 AND (a.menor = ? OR a.maior = ?) AND u.status = 'ATIVO'", [$alvo, $alvo, $alvo]
        )->fetch_assoc();
        $par = $this->consultar(
            "SELECT solicitante, aceita FROM perfil_amizade WHERE menor = ? AND maior = ?",
            [min($alvo, $visitante), max($alvo, $visitante)]
        )->fetch_assoc();
        return ["tipo" => $tipo, "total" => (int) $total["total"], "par" => $par];
    }

    public function atualizarConexao(int $alvo, int $visitante, string $acao): bool
    {
        if ($alvo === $visitante) return false;
        $tipo = $this->tipoConexao($alvo);
        if ($tipo === "seguir" && in_array($acao, ["seguir", "deixar_seguir"], true)) {
            return match ($acao) {
                "seguir" => $this->consultar("INSERT IGNORE INTO perfil_seguidor VALUES (?, ?)", [$alvo, $visitante]) >= 0,
                "deixar_seguir" => $this->consultar("DELETE FROM perfil_seguidor WHERE seguido = ? AND seguidor = ?", [$alvo, $visitante]) >= 0,
                default => false
            };
        }

        $menor = min($alvo, $visitante);
        $maior = max($alvo, $visitante);
        if ($acao === "solicitar" && $tipo === "amizade") {
            return $this->consultar("INSERT IGNORE INTO perfil_amizade (menor, maior, solicitante) VALUES (?, ?, ?)", [$menor, $maior, $visitante]) >= 0;
        }
        // Uma solicitação recebida continua acessível mesmo se a conta solicitante mudar de tipo.
        return match ($acao) {
            "aceitar" => $this->consultar(
                "UPDATE perfil_amizade SET aceita = 1 WHERE menor = ? AND maior = ? AND solicitante = ? AND aceita = 0",
                [$menor, $maior, $alvo]
            ) >= 0,
            "remover_amizade" => $this->consultar("DELETE FROM perfil_amizade WHERE menor = ? AND maior = ?", [$menor, $maior]) >= 0,
            default => false
        };
    }

    public function conexoesPendentes(int $visitante): array
    {
        return $this->consultar(
            "SELECT u.id_usuario, u.nome FROM perfil_amizade a JOIN usuario u ON u.id_usuario = a.solicitante
             WHERE a.aceita = 0 AND a.solicitante <> ? AND (a.menor = ? OR a.maior = ?) AND u.status = 'ATIVO'
             ORDER BY u.nome", [$visitante, $visitante, $visitante]
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function comentarios(int $publicacao): array
    {
        return $this->consultar(
            "SELECT c.texto, u.nome, u.id_usuario FROM perfil_publicacao_comentario c JOIN usuario u ON u.id_usuario = c.autor
             WHERE c.publicacao = ? AND u.status = 'ATIVO' ORDER BY c.id", [$publicacao]
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function reacoes(int $publicacao, int $visitante): array
    {
        return $this->consultar(
            "SELECT tipo, COUNT(*) AS total, MAX(autor = ?) AS minha FROM perfil_publicacao_reacao
             WHERE publicacao = ? GROUP BY tipo", [$visitante, $publicacao]
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function atualizarPublicacao(int $publicacao, int $visitante, string $acao, string $texto): ?int
    {
        global $conexao;
        $conexao->begin_transaction();
        try {
            $post = $this->consultar(
                "SELECT d.id_usuario, d.titulo FROM perfil_destaque d JOIN usuario u USING (id_usuario)
                 WHERE d.id_destaque = ? AND u.status = 'ATIVO' FOR UPDATE", [$publicacao]
            )->fetch_assoc();
            if (!$post) {
                $conexao->rollback();
                return null;
            }

            switch ($acao) {
                case "curtir":
                    $this->consultar("INSERT IGNORE INTO perfil_publicacao_reacao VALUES (?, ?, 'curtida')", [$publicacao, $visitante]);
                    break;
                case "descurtir":
                    $this->consultar("DELETE FROM perfil_publicacao_reacao WHERE publicacao = ? AND autor = ? AND tipo = 'curtida'", [$publicacao, $visitante]);
                    break;
                case "comentar":
                    $this->consultar("INSERT INTO perfil_publicacao_comentario (publicacao, autor, texto) VALUES (?, ?, ?)", [$publicacao, $visitante, $texto]);
                    break;
                case "compartilhar":
                    $novo = $this->consultar("INSERT IGNORE INTO perfil_publicacao_reacao VALUES (?, ?, 'compartilhamento')", [$publicacao, $visitante]);
                    if ($novo === 1) {
                        $url = "/ProjetoConectaTI/ConectaTI/views/perfil/publico.php?id=" . (int) $post["id_usuario"] . "#publicacao-" . $publicacao;
                        $this->consultar(
                            "INSERT INTO perfil_destaque (id_usuario, categoria, titulo, descricao, url)
                             VALUES (?, 'compartilhamento', ?, '', ?)", [$visitante, $post["titulo"], $url]
                        );
                    }
                    break;
                default:
                    $conexao->rollback();
                    return null;
            }
            $conexao->commit();
            return (int) $post["id_usuario"];
        } catch (Throwable $erro) {
            $conexao->rollback();
            throw $erro;
        }
    }
}
