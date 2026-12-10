<p align="center">
  <img src="public/img/logo-aquarela.png" alt="Logo do AdaSpace" width="250">
</p>

# AdaSpace

Um espaço para mulheres em tecnologia aprenderem juntas, compartilharem projetos e construírem conexões. O nome homenageia Ada Lovelace.

## O que você encontra no AdaSpace

- **Comunidade** para trocar experiências, tirar dúvidas e compartilhar projetos e publicações.
- **Aprendizado** com cursos, artigos, vídeos e materiais organizados por tema.
- **Eventos e oportunidades** para acompanhar atividades e descobrir vagas.
- **Profissionais e mentoras** para conhecer outras mulheres da área e encontrar caminhos para entrar em contato.
- **Histórias inspiradoras** sobre mulheres que contribuíram para a ciência e a tecnologia.
- **Perfil pessoal** com publicações, favoritos, conexões e notificações.

## Execute localmente

O projeto usa **PHP 8+**, **MariaDB**, **Apache**, HTML, CSS e JavaScript. No Windows, o XAMPP reúne os serviços necessários.

1. Coloque a cópia do repositório em `C:\xampp\htdocs\ProjetoConectaTI\ConectaTI`. Esse é o caminho usado pelas rotas locais, mesmo que o nome no GitHub seja AdaSpace.
2. Inicie o Apache e o MySQL no painel do XAMPP.
3. Para uma instalação nova, importe o SQL inicial que acompanha o ZIP do projeto. Para um banco existente, consulte as instruções de migração.
4. Copie [config/conexao.exemplo.php](config/conexao.exemplo.php) para `config/conexao.php` e preencha a configuração do seu banco local.
5. Acesse o [AdaSpace no XAMPP](http://localhost/ProjetoConectaTI/ConectaTI/).

Veja os detalhes no [guia de instalação](LEIA-ME-INSTALACAO.md).

## Testes

Com a aplicação local em execução, use o Node.js 24 para rodar a suíte de integração:

```powershell
$env:ADASPACE_DATABASE = 'ada space'
node tests/interface-smoke.mjs
```

Use em `ADASPACE_DATABASE` o nome do banco configurado no seu ambiente.
