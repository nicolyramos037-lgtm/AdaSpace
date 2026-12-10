<?php

require_once __DIR__ . "/../config/conexao.php";

class FavoritoDAO
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }

    /*
    |--------------------------------------------------------------------------
    | Favoritos de conteúdos
    |--------------------------------------------------------------------------
    */

    public function adicionarConteudo($id_usuario, $id_conteudo)
    {
        $sql = "INSERT IGNORE INTO favorito_conteudo
                (id_usuario, id_conteudo)
                VALUES (?, ?)";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "ii",
            $id_usuario,
            $id_conteudo
        );

        return $stmt->execute();
    }

    public function removerConteudo($id_usuario, $id_conteudo)
    {
        $sql = "DELETE FROM favorito_conteudo
                WHERE id_usuario = ?
                AND id_conteudo = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "ii",
            $id_usuario,
            $id_conteudo
        );

        return $stmt->execute();
    }

    public function listarConteudos($id_usuario)
    {
        $sql = "SELECT c.*
                FROM favorito_conteudo f
                INNER JOIN conteudo c
                    ON f.id_conteudo = c.id_conteudo
                WHERE f.id_usuario = ?
                ORDER BY f.data_favorito DESC, c.id_conteudo DESC";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_usuario
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        return $resultado->fetch_all(MYSQLI_ASSOC);
    }


    /*
    |--------------------------------------------------------------------------
    | Favoritos de cursos
    |--------------------------------------------------------------------------
    */

    public function adicionarCurso($id_usuario, $id_curso)
    {
        $sql = "INSERT IGNORE INTO favorito_curso
                (id_usuario, id_curso)
                VALUES (?, ?)";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "ii",
            $id_usuario,
            $id_curso
        );

        return $stmt->execute();
    }

    public function removerCurso($id_usuario, $id_curso)
    {
        $sql = "DELETE FROM favorito_curso
                WHERE id_usuario = ?
                AND id_curso = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "ii",
            $id_usuario,
            $id_curso
        );

        return $stmt->execute();
    }

    public function listarCursos($id_usuario)
    {
        $sql = "SELECT c.*
                FROM favorito_curso f
                INNER JOIN curso c
                    ON f.id_curso = c.id_curso
                WHERE f.id_usuario = ?
                ORDER BY f.data_favorito DESC, c.id_curso DESC";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_usuario
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        return $resultado->fetch_all(MYSQLI_ASSOC);
    }


    /*
    |--------------------------------------------------------------------------
    | Favoritos de eventos
    |--------------------------------------------------------------------------
    */

    public function adicionarEvento($id_usuario, $id_evento)
    {
        $sql = "INSERT IGNORE INTO favorito_evento
                (id_usuario, id_evento)
                VALUES (?, ?)";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "ii",
            $id_usuario,
            $id_evento
        );

        return $stmt->execute();
    }

    public function removerEvento($id_usuario, $id_evento)
    {
        $sql = "DELETE FROM favorito_evento
                WHERE id_usuario = ?
                AND id_evento = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "ii",
            $id_usuario,
            $id_evento
        );

        return $stmt->execute();
    }

    public function listarEventos($id_usuario)
    {
        $sql = "SELECT e.*
                FROM favorito_evento f
                INNER JOIN evento e
                    ON f.id_evento = e.id_evento
                WHERE f.id_usuario = ?
                ORDER BY f.data_favorito DESC, e.id_evento DESC";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_usuario
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        return $resultado->fetch_all(MYSQLI_ASSOC);
    }


    /*
    |--------------------------------------------------------------------------
    | Favoritos de oportunidades
    |--------------------------------------------------------------------------
    */

    public function adicionarOportunidade($id_usuario, $id_oportunidade)
    {
        $sql = "INSERT IGNORE INTO favorito_oportunidade
                (id_usuario, id_oportunidade)
                VALUES (?, ?)";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "ii",
            $id_usuario,
            $id_oportunidade
        );

        return $stmt->execute();
    }

    public function removerOportunidade($id_usuario, $id_oportunidade)
    {
        $sql = "DELETE FROM favorito_oportunidade
                WHERE id_usuario = ?
                AND id_oportunidade = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "ii",
            $id_usuario,
            $id_oportunidade
        );

        return $stmt->execute();
    }

    public function listarOportunidades($id_usuario)
    {
        $sql = "SELECT o.*
                FROM favorito_oportunidade f
                INNER JOIN oportunidade o
                    ON f.id_oportunidade = o.id_oportunidade
                WHERE f.id_usuario = ?
                ORDER BY f.data_favorito DESC, o.id_oportunidade DESC";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_usuario
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        return $resultado->fetch_all(MYSQLI_ASSOC);
    }
}