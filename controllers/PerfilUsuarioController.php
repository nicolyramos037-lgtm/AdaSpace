<?php

require_once __DIR__ . "/../dao/PerfilUsuarioDAO.php";

class PerfilUsuarioController
{
    public const TITULOS_PROFISSIONAIS = [
        "Estudante",
        "Professora",
        "Professor",
        "Pesquisadora",
        "Pesquisador",
        "Desenvolvedora",
        "Desenvolvedor",
        "Desenvolvedora Web",
        "Desenvolvedor Web",
        "Designer",
        "Analista",
        "Empreendedora",
        "Empreendedor"
    ];

    private const PROFILE_UPLOAD_DIRECTORY =
        __DIR__ . "/../public/uploads/perfil";
    private const PROFILE_UPLOAD_URL =
        "/ProjetoConectaTI/ConectaTI/public/uploads/perfil/";

    private $perfilDAO;

    public function __construct()
    {
        $this->perfilDAO = new PerfilUsuarioDAO();
    }

    public function csrfToken()
    {
        if (
            !isset($_SESSION["csrf_perfil_interativo"]) ||
            !is_string($_SESSION["csrf_perfil_interativo"]) ||
            $_SESSION["csrf_perfil_interativo"] === ""
        ) {
            $_SESSION["csrf_perfil_interativo"] =
                bin2hex(random_bytes(32));
        }

        return $_SESSION["csrf_perfil_interativo"];
    }

    public function buscarPerfil()
    {
        $id_usuario = $this->idUsuarioSessao();

        if ($id_usuario === null) {
            return null;
        }

        return $this->perfilDAO->buscarPorUsuario($id_usuario);
    }

    public function listarAreas()
    {
        $id_usuario = $this->idUsuarioSessao();

        return $id_usuario === null
            ? []
            : $this->perfilDAO->listarAreas($id_usuario);
    }

    public function listarHabilidades()
    {
        $id_usuario = $this->idUsuarioSessao();

        return $id_usuario === null
            ? []
            : $this->perfilDAO->listarHabilidades($id_usuario);
    }

    public function buscarDadosPublicos($id_usuario)
    {
        $id_usuario = filter_var(
            $id_usuario,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        return $id_usuario === false
            ? null
            : $this->perfilDAO->buscarDadosPublicos($id_usuario);
    }

    public function listarHabilidadesPublicas($id_usuario)
    {
        $id_usuario = filter_var(
            $id_usuario,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        return $id_usuario === false
            ? []
            : $this->perfilDAO->listarHabilidades($id_usuario);
    }

    public function listarAreasPublicas($id_usuario)
    {
        $id_usuario = filter_var(
            $id_usuario,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        return $id_usuario === false
            ? []
            : $this->perfilDAO->listarAreas($id_usuario);
    }

    public function imagemPublicaSegura($caminho)
    {
        if (
            is_string($caminho) &&
            preg_match(
                '#\A/ProjetoConectaTI/ConectaTI/public/uploads/perfil/[a-f0-9]{40}\.(?:jpg|png|webp)\z#',
                $caminho
            )
        ) {
            return $caminho;
        }

        return "";
    }

    public static function municipios(): array
    {
        static $municipios;
        return $municipios ??= json_decode(
            file_get_contents(__DIR__ . "/../public/js/municipios-ibge.json"),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    public function salvarPerfil(array $post, array $files)
    {
        $id_usuario = $this->idUsuarioSessao();

        if ($id_usuario === null) {
            return [
                "sucesso" => false,
                "mensagem" => "Sua sessão expirou. Entre novamente."
            ];
        }

        $token = $post["csrf_token"] ?? "";
        $tokenEsperado = $this->csrfToken();

        if (
            !is_string($token) ||
            $token === "" ||
            !hash_equals($tokenEsperado, $token)
        ) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Sua sessão do formulário expirou. Atualize a página."
            ];
        }

        $perfilAtual = $this->perfilDAO->buscarPorUsuario($id_usuario);
        if (array_key_exists("uf", $post) || array_key_exists("cidade", $post)) {
            $uf = $post["uf"] ?? "";
            $cidade = $post["cidade"] ?? "";
            if ($uf === "" && $cidade === "") {
                $localAnterior = $perfilAtual["localizacao"] ?? "";
                preg_match('/^(.*?)\s*[-–]\s*([A-Z]{2})$/u', $localAnterior, $partes);
                $municipioAnterior = in_array(
                    $partes[1] ?? "",
                    self::municipios()[$partes[2] ?? ""]["cidades"] ?? [],
                    true
                );
                $post["localizacao"] = $municipioAnterior ? "" : $localAnterior;
            } elseif (!is_string($uf) || !is_string($cidade) ||
                !in_array($cidade, self::municipios()[$uf]["cidades"] ?? [], true)) {
                return ["sucesso" => false, "mensagem" => "Selecione uma cidade do estado escolhido."];
            } else {
                $post["localizacao"] = $cidade . " – " . $uf;
            }
        }

        $dadosValidados = $this->validarDados($post);

        if (!$dadosValidados["sucesso"]) {
            return $dadosValidados;
        }

        $titulo = $dadosValidados["perfil"]["titulo_profissional"];
        if (
            $titulo !== "" &&
            $titulo !== ($perfilAtual["titulo_profissional"] ?? "") &&
            !in_array($titulo, self::TITULOS_PROFISSIONAIS, true)
        ) {
            return [
                "sucesso" => false,
                "mensagem" => "Escolha um título profissional da lista."
            ];
        }

        $areasAtivas = $this->perfilDAO->listarAreas($id_usuario);
        $idsAtivos = array_fill_keys(
            array_map(
                "strval",
                array_column($areasAtivas, "id_area")
            ),
            true
        );
        $idsAreas = $this->validarAreas(
            $post["areas"] ?? [],
            $idsAtivos
        );

        if ($idsAreas === null) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Uma ou mais áreas selecionadas são inválidas."
            ];
        }

        $habilidades = $this->validarHabilidades(
            $post["habilidades_texto"] ?? ""
        );

        if ($habilidades === null) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Informe no máximo 30 habilidades, com até 80 caracteres cada."
            ];
        }

        if ($perfilAtual === null) {
            return [
                "sucesso" => false,
                "mensagem" =>
                    "Não foi possível carregar os dados da sua conta."
            ];
        }

        $interessesPessoais = $this->validarHabilidades(
            $post["interesses_pessoais"] ?? $perfilAtual["interesses_pessoais"]
        );
        if ($interessesPessoais === null) {
            return [
                "sucesso" => false,
                "mensagem" => "Informe no máximo 30 interesses, com até 80 caracteres cada."
            ];
        }

        $novosArquivos = [];

        try {
            $fotoNova = $this->salvarUpload(
                $files["foto_perfil"] ?? [],
                2 * 1024 * 1024,
                "foto de perfil"
            );
            if ($fotoNova !== null) {
                $novosArquivos[] = $fotoNova;
            }

            $capaNova = $this->salvarUpload(
                $files["imagem_capa"] ?? [],
                5 * 1024 * 1024,
                "imagem de capa"
            );
            if ($capaNova !== null) {
                $novosArquivos[] = $capaNova;
            }

            $dados = $dadosValidados["perfil"];
            $dados["interesses_pessoais"] = implode("\n", $interessesPessoais);
            $dados["tipo"] = $perfilAtual["tipo"];
            $dados["foto_perfil"] =
                $fotoNova ?? $perfilAtual["foto_perfil"];
            $dados["imagem_capa"] =
                $capaNova ?? $perfilAtual["imagem_capa"];

            $salvo = $this->perfilDAO->salvar(
                $id_usuario,
                $dados,
                $idsAreas,
                $habilidades
            );

            if (!$salvo) {
                throw new RuntimeException(
                    "A atualização do perfil não foi concluída."
                );
            }

            $_SESSION["nome"] = $dados["nome"];
            $_SESSION["csrf_perfil_interativo"] =
                bin2hex(random_bytes(32));

            if ($fotoNova !== null) {
                $this->excluirUploadAntigo(
                    $perfilAtual["foto_perfil"]
                );
            }
            if ($capaNova !== null) {
                $this->excluirUploadAntigo(
                    $perfilAtual["imagem_capa"]
                );
            }

            return [
                "sucesso" => true,
                "mensagem" => "Perfil atualizado com sucesso."
            ];
        } catch (InvalidArgumentException $erro) {
            $this->excluirNovosUploads($novosArquivos);

            return [
                "sucesso" => false,
                "mensagem" => $erro->getMessage()
            ];
        } catch (Throwable $erro) {
            $this->excluirNovosUploads($novosArquivos);
            error_log(
                "Erro ao salvar perfil do usuário "
                . $id_usuario
                . ": "
                . $erro->getMessage()
            );

            return [
                "sucesso" => false,
                "mensagem" =>
                    "Não foi possível salvar seu perfil. Tente novamente."
            ];
        }
    }

    private function idUsuarioSessao()
    {
        $id_usuario = filter_var(
            $_SESSION["id_usuario"] ?? null,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        return $id_usuario === false ? null : $id_usuario;
    }

    private function validarDados(array $post)
    {
        $campos = [
            "nome" => 100,
            "titulo_profissional" => 100,
            "localizacao" => 150,
            "descricao_curta" => 160,
            "sobre" => 10000,
            "formacao" => 5000,
            "experiencia" => 10000
        ];
        $perfil = [];

        foreach ($campos as $campo => $limite) {
            $valor = $post[$campo] ?? "";

            if (!is_string($valor)) {
                return [
                    "sucesso" => false,
                    "mensagem" => "Um ou mais campos são inválidos."
                ];
            }

            $valor = trim($valor);

            if (mb_strlen($valor, "UTF-8") > $limite) {
                return [
                    "sucesso" => false,
                    "mensagem" =>
                        "O campo \"" . $campo . "\" ultrapassou o limite permitido."
                ];
            }

            $perfil[$campo] = $valor;
        }

        if ($perfil["nome"] === "") {
            return [
                "sucesso" => false,
                "mensagem" => "O nome não pode ficar vazio."
            ];
        }

        foreach (
            [
                "linkedin_url" => "LinkedIn",
                "github_url" => "GitHub",
                "portfolio_url" => "portfólio"
            ] as $campo => $rotulo
        ) {
            $valor = $post[$campo] ?? "";

            if (!is_string($valor)) {
                return [
                    "sucesso" => false,
                    "mensagem" => "O endereço de " . $rotulo . " é inválido."
                ];
            }

            $valor = trim($valor);
            if (
                $valor !== "" &&
                (
                    mb_strlen($valor, "UTF-8") > 255 ||
                    filter_var($valor, FILTER_VALIDATE_URL) === false ||
                    !in_array(
                        strtolower((string) parse_url($valor, PHP_URL_SCHEME)),
                        ["http", "https"],
                        true
                    )
                )
            ) {
                return [
                    "sucesso" => false,
                    "mensagem" =>
                        "Informe um endereço HTTP ou HTTPS válido para "
                        . $rotulo
                        . "."
                ];
            }

            $perfil[$campo] = $valor;
        }

        return [
            "sucesso" => true,
            "perfil" => $perfil
        ];
    }

    private function validarAreas($areas, array $idsAtivos)
    {
        if (!is_array($areas)) {
            return null;
        }

        $ids = [];

        foreach ($areas as $area) {
            if (!is_string($area) && !is_int($area)) {
                return null;
            }

            $id = filter_var(
                $area,
                FILTER_VALIDATE_INT,
                ["options" => ["min_range" => 1]]
            );

            if (
                $id === false ||
                !isset($idsAtivos[(string) $id])
            ) {
                return null;
            }

            $ids[$id] = $id;
        }

        return array_values($ids);
    }

    private function validarHabilidades($texto)
    {
        if (!is_string($texto)) {
            return null;
        }

        $itens = preg_split('/[\r\n,;]+/', $texto);
        $habilidades = [];
        $chaves = [];

        foreach ($itens as $item) {
            $habilidade = trim($item);

            if ($habilidade === "") {
                continue;
            }

            if (mb_strlen($habilidade, "UTF-8") > 80) {
                return null;
            }

            $chave = mb_strtolower($habilidade, "UTF-8");
            if (!isset($chaves[$chave])) {
                $chaves[$chave] = true;
                $habilidades[] = $habilidade;
            }

            if (count($habilidades) > 30) {
                return null;
            }
        }

        return $habilidades;
    }

    private function salvarUpload(
        array $arquivo,
        $tamanhoMaximo,
        $rotulo
    ) {
        $erro = $arquivo["error"] ?? UPLOAD_ERR_NO_FILE;

        if ($erro === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($erro !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException(
                "Não foi possível enviar a " . $rotulo . "."
            );
        }

        $temporario = $arquivo["tmp_name"] ?? "";
        $tamanho = $arquivo["size"] ?? 0;
        $nome = $arquivo["name"] ?? "";

        if (
            !is_string($temporario) ||
            !is_uploaded_file($temporario) ||
            !is_string($nome) ||
            $tamanho <= 0 ||
            $tamanho > $tamanhoMaximo
        ) {
            throw new InvalidArgumentException(
                "A " . $rotulo . " deve ter um tamanho válido "
                . "e não ultrapassar "
                . ($tamanhoMaximo / 1024 / 1024)
                . " MB."
            );
        }

        $tamanhoReal = filesize($temporario);
        if (
            $tamanhoReal === false ||
            $tamanhoReal <= 0 ||
            $tamanhoReal > $tamanhoMaximo
        ) {
            throw new InvalidArgumentException(
                "A " . $rotulo . " deve ter um tamanho válido "
                . "e não ultrapassar "
                . ($tamanhoMaximo / 1024 / 1024)
                . " MB."
            );
        }

        $extensao = strtolower(
            pathinfo($nome, PATHINFO_EXTENSION)
        );
        $extensoesMime = [
            "image/jpeg" => ["jpg", "jpeg"],
            "image/png" => ["png"],
            "image/webp" => ["webp"]
        ];

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            throw new RuntimeException(
                "Não foi possível validar o tipo da imagem."
            );
        }

        $mime = finfo_file($finfo, $temporario);
        finfo_close($finfo);

        $imagem = @getimagesize($temporario);
        if (
            !is_string($mime) ||
            !isset($extensoesMime[$mime]) ||
            !in_array($extensao, $extensoesMime[$mime], true) ||
            $imagem === false ||
            ($imagem["mime"] ?? "") !== $mime ||
            (int) ($imagem[0] ?? 0) > 8000 ||
            (int) ($imagem[1] ?? 0) > 8000 ||
            (int) ($imagem[0] ?? 0) * (int) ($imagem[1] ?? 0) > 40000000
        ) {
            throw new InvalidArgumentException(
                "Envie a " . $rotulo . " em formato JPEG, PNG ou WebP."
            );
        }

        $extensaoDestino = $mime === "image/jpeg"
            ? "jpg"
            : $extensoesMime[$mime][0];
        $nomeDestino = bin2hex(random_bytes(20))
            . "."
            . $extensaoDestino;

        if (
            !is_dir(self::PROFILE_UPLOAD_DIRECTORY) &&
            !mkdir(self::PROFILE_UPLOAD_DIRECTORY, 0750, true) &&
            !is_dir(self::PROFILE_UPLOAD_DIRECTORY)
        ) {
            throw new RuntimeException(
                "Não foi possível preparar o armazenamento de imagens."
            );
        }

        $destino = self::PROFILE_UPLOAD_DIRECTORY
            . DIRECTORY_SEPARATOR
            . $nomeDestino;

        if (!move_uploaded_file($temporario, $destino)) {
            throw new RuntimeException(
                "Não foi possível armazenar a " . $rotulo . "."
            );
        }

        return self::PROFILE_UPLOAD_URL . $nomeDestino;
    }

    private function excluirNovosUploads(array $urls)
    {
        foreach ($urls as $url) {
            $this->excluirUploadAntigo($url);
        }
    }

    private function excluirUploadAntigo($url)
    {
        if (!is_string($url)) {
            return;
        }

        $prefixo = self::PROFILE_UPLOAD_URL;
        if (strpos($url, $prefixo) !== 0) {
            return;
        }

        $nome = substr($url, strlen($prefixo));
        if (!preg_match('/\A[a-f0-9]{40}\.(?:jpg|png|webp)\z/', $nome)) {
            return;
        }

        $caminho = self::PROFILE_UPLOAD_DIRECTORY
            . DIRECTORY_SEPARATOR
            . $nome;

        if (is_file($caminho) && !unlink($caminho)) {
            error_log("Não foi possível excluir uma imagem antiga de perfil.");
        }
    }
}
