<?php

require_once __DIR__ . "/../dao/DuvidaDAO.php";

class DuvidaController
{
    private $duvidaDAO;

    public function __construct()
    {
        $this->duvidaDAO = new DuvidaDAO();
    }

    public function cadastrar(
        $id_usuario,
        $id_area,
        $titulo,
        $pergunta,
        $id_profissional = 0,
        $id_empresa = 0
    ) {
        $duvida = new Duvida(
            $id_usuario,
            $id_area,
            $titulo,
            $pergunta,
            $id_profissional,
            $id_empresa
        );

        return $this->duvidaDAO->cadastrar($duvida);
    }

    public function editarTexto(int $usuario, int $idDuvida, string $titulo, string $pergunta): bool
    {
        return $this->duvidaDAO->editarTexto($usuario, $idDuvida, $titulo, $pergunta);
    }

    public function listarDuvidas()
    {
        return $this->duvidaDAO->listarTodas();
    }

    public function listarMinhasDuvidas($id_usuario)
    {
        return $this->duvidaDAO->listarPorUsuario($id_usuario);
    }

    public function listarDuvidasDaProfissional($id_profissional)
    {
        return $this->duvidaDAO->listarPorProfissional(
            $id_profissional
        );
    }

    public function listarDuvidasDaEmpresa($id_empresa)
    {
        return $this->duvidaDAO->listarPorEmpresa(
            $id_empresa
        );
    }

    public function responder(
        $id_duvida,
        $id_usuario,
        $resposta
    ) {
        return $this->duvidaDAO->responder(
            $id_duvida,
            $id_usuario,
            $resposta
        );
    }

    // Listar respostas ativas de uma dúvida
    public function listarRespostas($id_duvida)
    {
        return $this->duvidaDAO->listarRespostas(
            $id_duvida
        );
    }

    // Remover resposta
    public function removerResposta($id_resposta)
    {
        return $this->duvidaDAO->alterarStatusResposta(
            $id_resposta,
            "REMOVIDA"
        );
    }

    // Reativar resposta
    public function reativarResposta($id_resposta)
    {
        return $this->duvidaDAO->alterarStatusResposta(
            $id_resposta,
            "ATIVA"
        );
    }
}
