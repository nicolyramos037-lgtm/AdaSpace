<?php

require_once __DIR__ . "/../config/conexao.php";
require_once __DIR__ . "/../models/Notificacao.php";

class NotificacaoDAO
{
    private $conexao;

    public function __construct()
    {
        global $conexao;
        $this->conexao = $conexao;
    }

    // Cadastrar notificação
    public function cadastrar(Notificacao $notificacao)
    {
        $sql = "INSERT INTO notificacao
                (
                    id_usuario,
                    titulo,
                    mensagem,
                    tipo,
                    id_duvida
                )
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $this->conexao->prepare($sql);

        $id_usuario = $notificacao->getIdUsuario();
        $titulo = $notificacao->getTitulo();
        $mensagem = $notificacao->getMensagem();
        $tipo = $notificacao->getTipo();
        $id_duvida = $notificacao->getIdDuvida();

        $stmt->bind_param(
            "isssi",
            $id_usuario,
            $titulo,
            $mensagem,
            $tipo,
            $id_duvida
        );

        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    // Listar notificações do usuário
    public function listarPorUsuario($id_usuario)
    {
        $sql = "SELECT
                    n.id_notificacao,
                    n.titulo,
                    n.mensagem,
                    n.tipo,
                    n.lida,
                    n.data_criacao,
                    d.id_duvida AS id_duvida_destino
                FROM notificacao n
                LEFT JOIN duvida d
                    ON d.id_duvida = n.id_duvida
                   AND n.tipo = 'DUVIDA'
                WHERE n.id_usuario = ?
                ORDER BY n.data_criacao DESC";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_usuario
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        $notificacoes = [];

        while ($notificacao = $resultado->fetch_assoc()) {
            $notificacoes[] = $notificacao;
        }

        return $notificacoes;
    }

    public function buscarIdDuvidaRelacionada(
        $id_notificacao,
        $id_usuario
    ) {
        $sql = "SELECT d.id_duvida
                FROM notificacao n
                INNER JOIN duvida d
                    ON d.id_duvida = n.id_duvida
                WHERE n.id_notificacao = ?
                  AND n.id_usuario = ?
                  AND n.tipo = 'DUVIDA'
                LIMIT 1";

        $stmt = $this->conexao->prepare($sql);
        $stmt->bind_param(
            "ii",
            $id_notificacao,
            $id_usuario
        );
        $stmt->execute();

        $resultado = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$resultado) {
            return false;
        }

        return (int) $resultado["id_duvida"];
    }

    // Contar notificações não lidas
    public function contarNaoLidas($id_usuario)
    {
        $sql = "SELECT COUNT(*) AS total
                FROM notificacao
                WHERE id_usuario = ?
                AND lida = 0";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_usuario
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        $dados = $resultado->fetch_assoc();

        return $dados["total"];
    }

    // Marcar uma notificação como lida
    public function marcarComoLida(
        $id_notificacao,
        $id_usuario
    ) {
        $sql = "UPDATE notificacao
                SET lida = 1
                WHERE id_notificacao = ?
                AND id_usuario = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "ii",
            $id_notificacao,
            $id_usuario
        );

        return $stmt->execute();
    }

    // Marcar todas as notificações como lidas
    public function marcarTodasComoLidas($id_usuario)
    {
        $sql = "UPDATE notificacao
                SET lida = 1
                WHERE id_usuario = ?";

        $stmt = $this->conexao->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_usuario
        );

        return $stmt->execute();
    }
}