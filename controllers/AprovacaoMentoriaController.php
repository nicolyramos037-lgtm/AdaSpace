
<?php

require_once __DIR__ . "/../dao/AprovacaoMentoriaDAO.php";

class AprovacaoMentoriaController
{
    private $dao;

    public function __construct()
    {
        $this->dao = new AprovacaoMentoriaDAO();
    }

    // Confirmar sessão administrativa e conta ativa.
    public function verificarPermissao()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $id_usuario = (int) (
            $_SESSION["id_usuario"] ?? 0
        );

        if (
            $id_usuario <= 0 ||
            ($_SESSION["tipo"] ?? "") !== "ADMINISTRADORA"
        ) {
            return false;
        }

        return $this->dao->administradoraAtiva(
            $id_usuario
        );
    }

    // Listar solicitações pendentes.
    public function listarSolicitacoesPendentes()
    {
        if (!$this->verificarPermissao()) {
            return [];
        }

        return $this->dao->listarPendentes();
    }

    // Listar Mentorias com status APROVADA.
    public function listarMentoriasAprovadas()
    {
        if (!$this->verificarPermissao()) {
            return [];
        }

        return $this->dao->listarAprovadas();
    }

    // Consultar especialidades da profissional.
    public function listarAreasDaProfissional($id_profissional)
    {
        if (!$this->verificarPermissao()) {
            return [];
        }

        $id_profissional = filter_var(
            $id_profissional,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        if ($id_profissional === false) {
            return [];
        }

        return $this->dao->listarAreas(
            $id_profissional
        );
    }

    // Aprovar, recusar ou revogar Mentoria.
    public function decidir($id_mentoria, $acao)
    {
        if (!$this->verificarPermissao()) {
            return [
                "sucesso" => false,
                "mensagem" => "Acesso não autorizado."
            ];
        }

        $id_mentoria = filter_var(
            $id_mentoria,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        if ($id_mentoria === false) {
            return [
                "sucesso" => false,
                "mensagem" => "Solicitação de Mentoria inválida."
            ];
        }

        if (
            !is_string($acao) ||
            !in_array(
                $acao,
                ["aprovar", "recusar", "revogar"],
                true
            )
        ) {
            return [
                "sucesso" => false,
                "mensagem" => "Ação inválida."
            ];
        }

        $id_administradora =
            (int) $_SESSION["id_usuario"];

        if ($acao === "aprovar") {
            $resultado = $this->dao->aprovar(
                $id_mentoria,
                $id_administradora
            );

        } elseif ($acao === "recusar") {
            $resultado = $this->dao->recusar(
                $id_mentoria,
                $id_administradora
            );

        } else {
            $resultado = $this->dao->revogar(
                $id_mentoria,
                $id_administradora
            );
        }

        if (!$resultado) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Não foi possível concluir a operação. " .
                    "Verifique se o registro está no estado " .
                    "correto e se a conta possui permissão."
            ];
        }

        $mensagens = [
            "aprovar" =>
                "Solicitação de Mentoria aprovada com sucesso.",
            "recusar" =>
                "Solicitação de Mentoria recusada com sucesso.",
            "revogar" =>
                "Função de Mentora revogada com sucesso."
        ];

        return [
            "sucesso" => true,
            "mensagem" => $mensagens[$acao]
        ];
    }
}
