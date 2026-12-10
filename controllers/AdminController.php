<?php

require_once __DIR__ . "/../dao/UsuarioDAO.php";
require_once __DIR__ . "/../dao/EmpresaDAO.php";
require_once __DIR__ . "/../dao/ConteudoDAO.php";
require_once __DIR__ . "/../dao/CursoDAO.php";
require_once __DIR__ . "/../dao/EventoDAO.php";
require_once __DIR__ . "/../dao/OportunidadeDAO.php";

class AdminController
{
    private $usuarioDAO;
    private $empresaDAO;
    private $conteudoDAO;
    private $cursoDAO;
    private $eventoDAO;
    private $oportunidadeDAO;

    public function __construct()
    {
        $this->usuarioDAO = new UsuarioDAO();
        $this->empresaDAO = new EmpresaDAO();
        $this->conteudoDAO = new ConteudoDAO();
        $this->cursoDAO = new CursoDAO();
        $this->eventoDAO = new EventoDAO();
        $this->oportunidadeDAO = new OportunidadeDAO();
    }

    private function verificarAdministrador()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        return isset($_SESSION["tipo"]) &&
               $_SESSION["tipo"] === "ADMINISTRADORA";
    }

    // USUÁRIOS

    public function listarUsuarios()
    {
        if (!$this->verificarAdministrador()) {
            return [];
        }

        return $this->usuarioDAO->listarTodos();
    }

    public function alterarStatusUsuario($id_usuario, $status)
    {
        if (!$this->verificarAdministrador()) {
            return false;
        }

        if ($status !== "ATIVO" && $status !== "INATIVO") {
            return false;
        }

        if ((int)$id_usuario <= 0) {
            return false;
        }

        return $this->usuarioDAO->alterarStatus(
            $id_usuario,
            $status
        );
    }

    // EMPRESAS

    public function listarEmpresas()
    {
        if (!$this->verificarAdministrador()) {
            return [];
        }

        return $this->empresaDAO->listarTodas();
    }

    public function alterarStatusEmpresa($id_empresa, $status)
    {
        if (!$this->verificarAdministrador()) {
            return false;
        }

        if ($status !== "ATIVA" && $status !== "INATIVA") {
            return false;
        }

        if ((int)$id_empresa <= 0) {
            return false;
        }

        return $this->empresaDAO->alterarStatus(
            $id_empresa,
            $status
        );
    }

    // CONTEÚDOS

    public function listarConteudos()
    {
        if (!$this->verificarAdministrador()) {
            return [];
        }

        return $this->conteudoDAO->listarTodos();
    }

    public function alterarStatusConteudo($id_conteudo, $status)
    {
        if (!$this->verificarAdministrador()) {
            return false;
        }

        if (
            $status !== "PUBLICADO" &&
            $status !== "RASCUNHO" &&
            $status !== "INATIVO"
        ) {
            return false;
        }

        if ((int)$id_conteudo <= 0) {
            return false;
        }

        return $this->conteudoDAO->alterarStatus(
            $id_conteudo,
            $status
        );
    }

    // CURSOS

    public function listarCursos()
    {
        if (!$this->verificarAdministrador()) {
            return [];
        }

        return $this->cursoDAO->listarTodos();
    }

    public function alterarStatusCurso($id_curso, $status)
    {
        if (!$this->verificarAdministrador()) {
            return false;
        }

        if ($status !== "ATIVO" && $status !== "INATIVO") {
            return false;
        }

        if ((int)$id_curso <= 0) {
            return false;
        }

        return $this->cursoDAO->alterarStatus(
            $id_curso,
            $status
        );
    }

    // EVENTOS

    public function listarEventos()
    {
        if (!$this->verificarAdministrador()) {
            return [];
        }

        return $this->eventoDAO->listarTodos();
    }

    public function alterarStatusEvento($id_evento, $status)
    {
        if (!$this->verificarAdministrador()) {
            return false;
        }

        if ($status !== "ATIVO" && $status !== "INATIVO") {
            return false;
        }

        if ((int)$id_evento <= 0) {
            return false;
        }

        return $this->eventoDAO->alterarStatus(
            $id_evento,
            $status
        );
    }

    // OPORTUNIDADES

    public function listarOportunidades()
    {
        if (!$this->verificarAdministrador()) {
            return [];
        }

        return $this->oportunidadeDAO->listarTodas();
    }

    public function alterarStatusOportunidade($id_oportunidade, $status)
    {
        if (!$this->verificarAdministrador()) {
            return false;
        }

        if ($status !== "ATIVA" && $status !== "INATIVA") {
            return false;
        }

        if ((int)$id_oportunidade <= 0) {
            return false;
        }

        return $this->oportunidadeDAO->alterarStatus(
            $id_oportunidade,
            $status
        );
    }
}