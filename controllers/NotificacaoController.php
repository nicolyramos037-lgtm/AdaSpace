<?php

require_once __DIR__ . "/../dao/NotificacaoDAO.php";

class NotificacaoController
{
    private $notificacaoDAO;


    public function __construct()
    {
        $this->notificacaoDAO = new NotificacaoDAO();
    }


    // ============================================
    // CADASTRAR NOTIFICAÇÃO
    // ============================================

    public function cadastrar(
        $id_usuario,
        $titulo,
        $mensagem,
        $tipo = "SISTEMA",
        $id_duvida = null
    ) {

        $notificacao = new Notificacao(
            $id_usuario,
            $titulo,
            $mensagem,
            $tipo,
            $id_duvida
        );

        return $this->notificacaoDAO->cadastrar(
            $notificacao
        );
    }


    // ============================================
    // LISTAR NOTIFICAÇÕES
    // ============================================

    public function listarPorUsuario($id_usuario)
    {
        return $this->notificacaoDAO->listarPorUsuario(
            $id_usuario
        );
    }

    public function buscarIdDuvidaRelacionada(
        $id_notificacao,
        $id_usuario
    ) {
        $id_notificacao = filter_var(
            $id_notificacao,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );
        $id_usuario = filter_var(
            $id_usuario,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        if ($id_notificacao === false || $id_usuario === false) {
            return false;
        }

        return $this->notificacaoDAO->buscarIdDuvidaRelacionada(
            $id_notificacao,
            $id_usuario
        );
    }


    // ============================================
    // CONTAR NÃO LIDAS
    // ============================================

    public function contarNaoLidas($id_usuario)
    {
        return $this->notificacaoDAO->contarNaoLidas(
            $id_usuario
        );
    }


    // ============================================
    // MARCAR UMA COMO LIDA
    // ============================================

    public function marcarComoLida(
        $id_notificacao,
        $id_usuario
    ) {

        return $this->notificacaoDAO->marcarComoLida(
            $id_notificacao,
            $id_usuario
        );
    }


    // ============================================
    // MARCAR TODAS COMO LIDAS
    // ============================================

    public function marcarTodasComoLidas($id_usuario)
    {
        return $this->notificacaoDAO->marcarTodasComoLidas(
            $id_usuario
        );
    }
}