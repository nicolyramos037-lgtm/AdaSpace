
<?php

require_once __DIR__ . "/../dao/AprovacaoProfissionalDAO.php";

class AprovacaoProfissionalController
{
    private $dao;

    public function __construct()
    {
        $this->dao = new AprovacaoProfissionalDAO();
    }

    public function verificarPermissao()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $id_usuario =
            (int) ($_SESSION["id_usuario"] ?? 0);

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

    public function listarSolicitacoesPendentes()
    {
        if (!$this->verificarPermissao()) {
            return [];
        }

        return $this->dao->listarPendentes();
    }

    public function listarAreasDaSolicitacao($id_solicitacao)
    {
        if (
            !$this->verificarPermissao() ||
            (int) $id_solicitacao <= 0
        ) {
            return [];
        }

        return $this->dao->listarAreas(
            (int) $id_solicitacao
        );
    }

    public function decidir($id_solicitacao, $acao)
    {
        if (!$this->verificarPermissao()) {
            return [
                "sucesso" => false,
                "mensagem" => "Acesso não autorizado."
            ];
        }

        $id_solicitacao = filter_var(
            $id_solicitacao,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        if ($id_solicitacao === false) {
            return [
                "sucesso" => false,
                "mensagem" => "Solicitação inválida."
            ];
        }

        if (!in_array($acao, ["aprovar", "recusar"], true)) {
            return [
                "sucesso" => false,
                "mensagem" => "Ação inválida."
            ];
        }

        $id_administradora =
            (int) $_SESSION["id_usuario"];

        if ($acao === "aprovar") {
            $resultado = $this->dao->aprovar(
                $id_solicitacao,
                $id_administradora
            );
        } else {
            $resultado = $this->dao->recusar(
                $id_solicitacao,
                $id_administradora
            );
        }

        if (!$resultado) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Não foi possível concluir a análise. Verifique se a solicitação continua pendente e possui especialidades válidas."
            ];
        }

        return [
            "sucesso" => true,
            "mensagem" => $acao === "aprovar"
                ? "Solicitação aprovada com sucesso."
                : "Solicitação recusada com sucesso."
        ];
    }
}
