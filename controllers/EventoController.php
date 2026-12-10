<?php

require_once __DIR__ . "/../dao/EventoDAO.php";

class EventoController
{
    private $eventoDAO;

    public function __construct()
    {
        $this->eventoDAO = new EventoDAO();
    }

    public function listarEventos()
    {
        return $this->eventoDAO->listarTodos();
    }

    public function listarEventosPorUsuario($id_usuario)
    {
        return $this->eventoDAO->listarPorUsuario($id_usuario);
    }
}