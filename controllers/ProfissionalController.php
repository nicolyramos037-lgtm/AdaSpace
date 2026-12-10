
<?php

require_once __DIR__ . "/../dao/ProfissionalDAO.php";

class ProfissionalController
{
    private $profissionalDAO;

    public function __construct()
    {
        $this->profissionalDAO = new ProfissionalDAO();
    }

    public function listarProfissionais()
    {
        return $this->profissionalDAO->listarTodos();
    }

    public function listarProfissionaisPorUsuario($id_usuario)
    {
        return $this->profissionalDAO->listarPorUsuario(
            $id_usuario
        );
    }

    public function listarMentorasAprovadas()
    {
        return $this->profissionalDAO->listarMentorasAprovadas();
    }

    public function buscarProfissional($id_profissional)
    {
        return $this->profissionalDAO->buscarPorId(
            $id_profissional
        );
    }
}
