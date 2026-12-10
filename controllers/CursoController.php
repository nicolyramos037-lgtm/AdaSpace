<?php

require_once __DIR__ . "/../dao/CursoDAO.php";

class CursoController
{
    private $cursoDAO;

    public function __construct()
    {
        $this->cursoDAO = new CursoDAO();
    }

    public function listarCursos()
    {
        return $this->cursoDAO->listarTodos();
    }

    public function listarCursosPorUsuario($id_usuario)
    {
        return $this->cursoDAO->listarPorUsuario($id_usuario);
    }

    public function buscarCursoPorUsuario($id_curso, $id_usuario)
    {
        return $this->cursoDAO->buscarPorIdEUsuario(
            $id_curso,
            $id_usuario
        );
    }
}
