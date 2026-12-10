# AdaSpace no outro computador

1. Instale o XAMPP com Apache, MariaDB e PHP 8 ou superior.
2. Coloque a pasta ConectaTI em C:/xampp/htdocs/ProjetoConectaTI/.
   O arquivo index.php deve ficar em C:/xampp/htdocs/ProjetoConectaTI/ConectaTI/index.php.
3. Inicie Apache e MySQL no painel do XAMPP.
4. Abra http://localhost/phpmyadmin/ e importe database/adaspace-instalacao.sql do ZIP do projeto
   em uma instalação nova. O SQL cria e seleciona o banco “ada space”.
   Ele contém instruções para recriar as tabelas. Se esse banco já existir no
   computador de destino, faça backup e use um banco separado para esta cópia.
5. Em uma cópia do GitHub, copie config/conexao.exemplo.php para config/conexao.php.
   Ajuste o usuário, a senha e o nome do banco para o MariaDB local.
   Para usar um banco com outro nome, ajuste também as linhas CREATE DATABASE
   e USE do SQL e a configuração do projeto.
6. Abra http://localhost/ProjetoConectaTI/ConectaTI/ e crie uma conta.

O ZIP contém o código e os recursos visuais atuais, a estrutura do banco, as
áreas de interesse e as categorias. Contas, fotos de perfil enviadas por usuárias,
mensagens, favoritos e demais registros da base local ficam fora desta cópia.
A migração em database/migrations serve para instalações antigas. O SQL de
instalação já contém a estrutura atual.

Para um banco existente, faça backup e aplique os arquivos de
`database/migrations/` em ordem de nome. A migração `20261208_perfil_social.sql`
habilita descrição curta, amizades, seguidores e interações nas publicações.

Os seletores de estado e município usam uma cópia local dos dados do IBGE em
`public/js/municipios-ibge.json`.
