<?php

require_once __DIR__ . "/../config/conexao.php";
require_once __DIR__ . "/../models/Duvida.php";

class DuvidaDAO
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }

    // Cadastrar dúvida
    public function cadastrar(Duvida $duvida)
    {
        $sql = "INSERT INTO duvida
                (
                    id_usuario,
                    id_area,
                    id_profissional,
                    id_empresa,
                    titulo,
                    pergunta,
                    status
                )
                VALUES (?, ?, NULLIF(?, 0), NULLIF(?, 0), ?, ?, ?)";

        $stmt = $this->conexao->prepare($sql);

        $id_usuario = $duvida->getIdUsuario();
        $id_area = $duvida->getIdArea();
        $id_profissional = $duvida->getIdProfissional();
        $id_empresa = $duvida->getIdEmpresa();
        $titulo = $duvida->getTitulo();
        $pergunta = $duvida->getPergunta();
        $status = $duvida->getStatus();

        $stmt->bind_param(
            "iiiisss",
            $id_usuario,
            $id_area,
            $id_profissional,
            $id_empresa,
            $titulo,
            $pergunta,
            $status
        );

        return $stmt->execute();
    }

    public function editarTexto(int $usuario, int $idDuvida, string $titulo, string $pergunta): bool
    {
        $stmt = $this->conexao->prepare(
            "UPDATE duvida SET titulo = ?, pergunta = ? WHERE id_usuario = ? AND id_duvida = ?"
        );
        $stmt->bind_param("ssii", $titulo, $pergunta, $usuario, $idDuvida);
        $stmt->execute();
        $alterado = $stmt->affected_rows === 1;
        $stmt->close();
        if ($alterado) {
            return true;
        }

        $stmt = $this->conexao->prepare("SELECT 1 FROM duvida WHERE id_usuario = ? AND id_duvida = ?");
        $stmt->bind_param("ii", $usuario, $idDuvida);
        $stmt->execute();
        $existe = $stmt->get_result()->num_rows === 1;
        $stmt->close();
        return $existe;
    }

    // Listar todas as dúvidas
    public function listarTodas()
    {
        $sql = "SELECT
                    d.id_duvida,
                    d.id_usuario,
                    d.id_area,
                    d.id_profissional,
                    d.id_empresa,
                    d.titulo,
                    d.pergunta,
                    d.status,
                    d.data_criacao,
                    COALESCE(a.nome, 'Área não informada') AS area
                FROM duvida d
                LEFT JOIN area_ti a
                    ON d.id_area = a.id_area
                ORDER BY d.id_duvida DESC";

        $resultado = $this->conexao->query($sql);

        $duvidas = [];

        if ($resultado) {
            while ($duvida = $resultado->fetch_assoc()) {
                $duvidas[] = $duvida;
            }
        }

        return $duvidas;
    }

    // Listar dúvidas da usuária
    public function listarPorUsuario($id_usuario)
    {
        $sql = "SELECT
                    d.id_duvida,
                    d.id_usuario,
                    d.id_area,
                    d.id_profissional,
                    d.id_empresa,
                    d.titulo,
                    d.pergunta,
                    d.status,
                    d.data_criacao,
                    COALESCE(a.nome, 'Área não informada') AS area,
                    u.nome AS nome_autora,
                    u.tipo AS tipo_autora,
                    u.status AS status_autora,
                    COALESCE(
                        NULLIF(pu.foto_perfil, ''),
                        p.foto,
                        ''
                    ) AS foto_autora,
                    p.id_profissional AS id_profissional_autora,
                    p.status AS status_profissional_autora
                FROM duvida d
                LEFT JOIN area_ti a
                    ON d.id_area = a.id_area
                INNER JOIN usuario u
                    ON d.id_usuario = u.id_usuario
                LEFT JOIN perfil_usuario pu
                    ON pu.id_usuario = u.id_usuario
                LEFT JOIN profissional p
                    ON p.id_usuario = u.id_usuario
                   AND p.status = 'ATIVO'
                   AND u.tipo = 'PROFISSIONAL'
                WHERE d.id_usuario = ?
                ORDER BY d.id_duvida DESC";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_usuario
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        $duvidas = [];

        while ($duvida = $resultado->fetch_assoc()) {
            $duvidas[] = $duvida;
        }

        $stmt->close();

        return $this->anexarRespostas($duvidas);
    }

    // Listar dúvidas recebidas por uma profissional
    public function listarPorProfissional($id_profissional)
    {
        $sql = "SELECT
                    d.id_duvida,
                    d.id_usuario,
                    d.id_area,
                    d.id_profissional,
                    d.id_empresa,
                    d.titulo,
                    d.pergunta,
                    d.status,
                    d.data_criacao,
                    COALESCE(a.nome, 'Área não informada') AS area,
                    u.nome AS nome_autora,
                    u.tipo AS tipo_autora,
                    u.status AS status_autora,
                    COALESCE(
                        NULLIF(pu.foto_perfil, ''),
                        p.foto,
                        ''
                    ) AS foto_autora,
                    p.id_profissional AS id_profissional_autora,
                    p.status AS status_profissional_autora
                FROM duvida d
                LEFT JOIN area_ti a
                    ON d.id_area = a.id_area
                INNER JOIN usuario u
                    ON d.id_usuario = u.id_usuario
                LEFT JOIN perfil_usuario pu
                    ON pu.id_usuario = u.id_usuario
                LEFT JOIN profissional p
                    ON p.id_usuario = u.id_usuario
                   AND p.status = 'ATIVO'
                   AND u.tipo = 'PROFISSIONAL'
                WHERE d.id_profissional = ?
                ORDER BY d.id_duvida DESC";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_profissional
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        $duvidas = [];

        while ($duvida = $resultado->fetch_assoc()) {
            $duvidas[] = $duvida;
        }

        $stmt->close();

        return $this->anexarRespostas($duvidas);
    }

    // Listar dúvidas recebidas por uma empresa
    public function listarPorEmpresa($id_empresa)
    {
        $sql = "SELECT
                    d.id_duvida,
                    d.id_usuario,
                    d.id_area,
                    d.id_profissional,
                    d.id_empresa,
                    d.titulo,
                    d.pergunta,
                    d.status,
                    d.data_criacao,
                    COALESCE(a.nome, 'Área não informada') AS area,
                    u.nome AS nome_autora,
                    u.tipo AS tipo_autora,
                    u.status AS status_autora,
                    COALESCE(
                        NULLIF(pu.foto_perfil, ''),
                        p.foto,
                        ''
                    ) AS foto_autora,
                    p.id_profissional AS id_profissional_autora,
                    p.status AS status_profissional_autora,
                    e.nome_fantasia
                FROM duvida d
                LEFT JOIN area_ti a
                    ON d.id_area = a.id_area
                INNER JOIN usuario u
                    ON d.id_usuario = u.id_usuario
                LEFT JOIN perfil_usuario pu
                    ON pu.id_usuario = u.id_usuario
                LEFT JOIN profissional p
                    ON p.id_usuario = u.id_usuario
                   AND p.status = 'ATIVO'
                   AND u.tipo = 'PROFISSIONAL'
                INNER JOIN empresa e
                    ON d.id_empresa = e.id_empresa
                WHERE d.id_empresa = ?
                ORDER BY d.id_duvida DESC";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_empresa
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        $duvidas = [];

        while ($duvida = $resultado->fetch_assoc()) {
            $duvidas[] = $duvida;
        }

        $stmt->close();

        return $this->anexarRespostas($duvidas);
    }

    private function anexarRespostas(array $duvidas)
    {
        if ($duvidas === []) {
            return [];
        }

        $idsDuvidas = array_unique(
            array_map(
                "intval",
                array_column($duvidas, "id_duvida")
            )
        );
        $idsDuvidas = array_filter(
            $idsDuvidas,
            static function ($id) {
                return $id > 0;
            }
        );
        $idsDuvidas = array_values($idsDuvidas);

        if ($idsDuvidas === []) {
            foreach ($duvidas as &$duvida) {
                $duvida["respostas"] = [];
            }
            unset($duvida);

            return $duvidas;
        }

        $placeholders = implode(
            ",",
            array_fill(0, count($idsDuvidas), "?")
        );
        $sql = "SELECT
                    r.id_duvida,
                    r.id_usuario,
                    u.nome,
                    u.tipo,
                    u.status AS status_usuario,
                    COALESCE(
                        NULLIF(pu.foto_perfil, ''),
                        p.foto,
                        ''
                    ) AS foto_perfil,
                    p.id_profissional,
                    p.status AS status_profissional,
                    r.data_resposta
                FROM resposta r
                INNER JOIN usuario u
                    ON u.id_usuario = r.id_usuario
                LEFT JOIN perfil_usuario pu
                    ON pu.id_usuario = u.id_usuario
                LEFT JOIN profissional p
                    ON p.id_usuario = u.id_usuario
                   AND p.status = 'ATIVO'
                   AND u.tipo = 'PROFISSIONAL'
                WHERE r.status = 'ATIVA'
                  AND r.id_duvida IN (" . $placeholders . ")
                ORDER BY r.data_resposta ASC, r.id_resposta ASC";

        $stmt = $this->conexao->prepare($sql);
        $parametros = [str_repeat("i", count($idsDuvidas))];
        foreach ($idsDuvidas as $indice => $idDuvida) {
            $parametros[] = &$idsDuvidas[$indice];
        }
        call_user_func_array(
            [$stmt, "bind_param"],
            $parametros
        );
        $stmt->execute();
        $resultado = $stmt->get_result();
        $respostasPorDuvida = [];

        while ($resposta = $resultado->fetch_assoc()) {
            $respostasPorDuvida[(int) $resposta["id_duvida"]][] =
                $resposta;
        }
        $stmt->close();

        foreach ($duvidas as &$duvida) {
            $duvida["respostas"] =
                $respostasPorDuvida[(int) $duvida["id_duvida"]] ?? [];
        }
        unset($duvida);

        return $duvidas;
    }

    // Responder dúvida
    public function responder($id_duvida, $id_usuario, $resposta)
    {
        $sql = "INSERT INTO resposta
                (
                    id_duvida,
                    id_usuario,
                    resposta
                )
                VALUES (?, ?, ?)";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "iis",
            $id_duvida,
            $id_usuario,
            $resposta
        );

        return $stmt->execute();
    }
}
