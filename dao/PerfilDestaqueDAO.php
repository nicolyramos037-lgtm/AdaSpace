<?php

require_once __DIR__ . "/../config/conexao.php";

class PerfilDestaqueDAO
{
    public const CATEGORIAS = [
        "publicacao" => "Publicação",
        "projeto" => "Projeto",
        "conquista" => "Conquista",
        "compartilhamento" => "Compartilhamento",
        "empresa" => "Empresa",
        "outro" => "Outro"
    ];

    public function listarComunidade(string $categoria, int $pagina, string $busca = ""): ?array
    {
        global $conexao;
        $offset = ($pagina - 1) * 12;
        try {
            $stmt = $conexao->prepare(
                "SELECT d.*, u.nome, u.tipo, u.status AS status_usuario,
                        COALESCE(NULLIF(pu.foto_perfil, ''), p.foto, '') AS foto_perfil,
                        COALESCE(NULLIF(pu.titulo_profissional, ''), p.cargo, '') AS cargo
                 FROM perfil_destaque d
                 JOIN usuario u ON u.id_usuario = d.id_usuario AND u.status = 'ATIVO'
                 LEFT JOIN perfil_usuario pu ON pu.id_usuario = u.id_usuario
                 LEFT JOIN profissional p ON p.id_usuario = u.id_usuario
                     AND p.status = 'ATIVO' AND u.tipo = 'PROFISSIONAL'
                 LEFT JOIN empresa e ON e.id_usuario = u.id_usuario AND e.status = 'ATIVA'
                 WHERE (u.tipo <> 'EMPRESA' OR e.id_empresa IS NOT NULL)
                     AND (? = '' OR d.categoria = ?)
                     AND (? = '' OR LOCATE(?, CONCAT_WS(' ', d.titulo, d.descricao, u.nome)) > 0)
                 ORDER BY d.id_destaque DESC LIMIT 13 OFFSET ?"
            );
        } catch (mysqli_sql_exception $erro) {
            if ($erro->getCode() === 1146) {
                return null;
            }
            throw $erro;
        }
        $stmt->bind_param("ssssi", $categoria, $categoria, $busca, $busca, $offset);
        $stmt->execute();
        $itens = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $itens;
    }

    public function listar(int $usuario): ?array
    {
        global $conexao;
        try {
            $stmt = $conexao->prepare(
                "SELECT id_destaque, categoria, titulo, descricao, url, imagem_editorial
                 FROM perfil_destaque WHERE id_usuario = ? ORDER BY id_destaque DESC"
            );
        } catch (mysqli_sql_exception $erro) {
            if ($erro->getCode() === 1146) {
                return null;
            }
            throw $erro;
        }
        $stmt->bind_param("i", $usuario);
        $stmt->execute();
        $itens = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $itens;
    }

    public function numerosComunidade(int $usuario): array
    {
        global $conexao;
        $stmt = $conexao->prepare(
            "SELECT COUNT(*) AS publicacoes,
                    COALESCE(SUM(d.categoria = 'projeto'), 0) AS projetos,
                    COALESCE(SUM(d.id_usuario = ?), 0) AS minhas,
                    COALESCE(SUM(d.id_usuario = ? AND d.categoria = 'projeto'), 0) AS meus_projetos,
                    (SELECT COUNT(*) FROM usuario
                     WHERE status = 'ATIVO' AND tipo IN ('USUARIA', 'PROFISSIONAL')) AS membros
             FROM perfil_destaque d
             JOIN usuario u ON u.id_usuario = d.id_usuario AND u.status = 'ATIVO'
             LEFT JOIN empresa e ON e.id_usuario = u.id_usuario AND e.status = 'ATIVA'
             WHERE (u.tipo <> 'EMPRESA' OR e.id_empresa IS NOT NULL)"
        );
        try {
            $stmt->bind_param("ii", $usuario, $usuario);
            $stmt->execute();
            return $stmt->get_result()->fetch_assoc();
        } finally {
            $stmt->close();
        }
    }

    public function publicar(int $usuario, array $dados): ?string
    {
        global $conexao;
        foreach (["categoria", "titulo", "descricao", "url"] as $campo) {
            if (!is_string($dados[$campo] ?? null)) {
                return "Confira os campos da publicação.";
            }
        }

        $categoria = $dados["categoria"];
        $titulo = trim($dados["titulo"]);
        $descricao = trim($dados["descricao"]);
        $url = trim($dados["url"]);

        if (!isset(self::CATEGORIAS[$categoria]) || $titulo === "" ||
            mb_strlen($titulo) > 100 || mb_strlen($descricao) > 500) {
            return "Escolha um tipo e confira os limites do título e da descrição.";
        }
        if ($url !== "" && (strlen($url) > 255 || !filter_var($url, FILTER_VALIDATE_URL) ||
            !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ["http", "https"], true))) {
            return "Informe um link válido começando com https:// ou http://.";
        }

        $stmt = $conexao->prepare(
            "INSERT INTO perfil_destaque (id_usuario, categoria, titulo, descricao, url)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("issss", $usuario, $categoria, $titulo, $descricao, $url);
        $stmt->execute();
        $stmt->close();

        return null;
    }

    public function editarTexto(int $usuario, int $destaque, string $titulo, string $descricao): bool
    {
        global $conexao;
        $stmt = $conexao->prepare(
            "UPDATE perfil_destaque SET titulo = ?, descricao = ?
             WHERE id_usuario = ? AND id_destaque = ?"
        );
        $stmt->bind_param("ssii", $titulo, $descricao, $usuario, $destaque);
        $stmt->execute();
        $alterado = $stmt->affected_rows === 1;
        $stmt->close();
        if ($alterado) {
            return true;
        }

        $stmt = $conexao->prepare("SELECT 1 FROM perfil_destaque WHERE id_usuario = ? AND id_destaque = ?");
        $stmt->bind_param("ii", $usuario, $destaque);
        $stmt->execute();
        $existe = $stmt->get_result()->num_rows === 1;
        $stmt->close();
        return $existe;
    }

    public function remover(int $usuario, int $destaque): bool
    {
        global $conexao;
        $stmt = $conexao->prepare(
            "DELETE FROM perfil_destaque WHERE id_usuario = ? AND id_destaque = ?"
        );
        $stmt->bind_param("ii", $usuario, $destaque);
        $stmt->execute();
        $removido = $stmt->affected_rows === 1;
        $stmt->close();

        return $removido;
    }
}
