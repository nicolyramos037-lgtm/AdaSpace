<?php

require_once __DIR__ . "/../config/conexao.php";
require_once __DIR__ . "/../models/Conteudo.php";

class ConteudoDAO
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }

    public function cadastrar(Conteudo $conteudo)
    {
        $sql = "INSERT INTO conteudo
                (id_usuario, titulo, descricao, tipo, link, imagem, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->conexao->prepare($sql);

        $id_usuario = $conteudo->getIdUsuario();
        $titulo = $conteudo->getTitulo();
        $descricao = $conteudo->getDescricao();
        $tipo = $conteudo->getTipo();
        $link = $conteudo->getLink();
        $imagem = $conteudo->getImagem();
        $status = $conteudo->getStatus();

        $stmt->bind_param(
            "issssss",
            $id_usuario,
            $titulo,
            $descricao,
            $tipo,
            $link,
            $imagem,
            $status
        );

        return $stmt->execute();
    }

    public function listarTodos()
    {
        $sql = "SELECT
                    id_conteudo,
                    id_usuario,
                    titulo,
                    descricao,
                    tipo,
                    link,
                    imagem,
                    status,
                    data_publicacao
                FROM conteudo
                ORDER BY id_conteudo DESC";

        $resultado = $this->conexao->query($sql);

        $conteudos = [];

        if ($resultado) {

            while ($conteudo = $resultado->fetch_assoc()) {
                $conteudos[] = $conteudo;
            }
        }

        return $conteudos;
    }

    public function listarPorUsuario($id_usuario)
    {
        $sql = "SELECT DISTINCT
                    c.id_conteudo,
                    c.id_usuario,
                    c.titulo,
                    c.descricao,
                    c.tipo,
                    c.link,
                    c.imagem,
                    c.status,
                    c.data_publicacao,
                    (
                        SELECT GROUP_CONCAT(
                            DISTINCT a.nome
                            ORDER BY a.nome
                            SEPARATOR '||'
                        )
                        FROM conteudo_area ca2
                        INNER JOIN area_ti a
                            ON ca2.id_area = a.id_area
                        WHERE ca2.id_conteudo = c.id_conteudo
                    ) AS areas
                FROM conteudo c

                INNER JOIN conteudo_area ca
                    ON c.id_conteudo = ca.id_conteudo

                INNER JOIN usuario_area ua
                    ON ca.id_area = ua.id_area

                WHERE ua.id_usuario = ?
                AND c.status = 'PUBLICADO'

                ORDER BY c.id_conteudo DESC";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_usuario
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        $conteudos = [];

        while ($conteudo = $resultado->fetch_assoc()) {
            $conteudos[] = $conteudo;
        }

        return $conteudos;
    }

    // Alterar status do conteúdo
    public function alterarStatus(
        $id_conteudo,
        $status
    ) {
        $sql = "UPDATE conteudo
                SET status = ?
                WHERE id_conteudo = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "si",
            $status,
            $id_conteudo
        );

        return $stmt->execute();
    }
}