# Book Wise

Book Wise é uma aplicação PHP para explorar livros técnicos e manter uma coleção pessoal. O projeto usa SQLite, sessões PHP e uma estrutura simples de controllers, views e repositórios.

## Executar com Docker

Requisitos: Docker e Docker Compose. Defina `MONGO_USER` e `MONGO_PASSWORD` no ambiente antes de iniciar; use credenciais fortes com caracteres seguros para URI (letras e números).

```bash
docker compose up --build
```

Abra [http://localhost:8000](http://localhost:8000). Para parar o servidor, pressione `Ctrl+C` ou execute `docker compose down`.

O Compose instala e ativa `pdo_sqlite` e o driver MongoDB na imagem PHP. O arquivo SQLite fica em um volume chamado `database_data`; os documentos de auditoria ficam em `mongo_data`. `docker compose down -v` apaga os dois volumes e seus dados. MongoDB não publica uma porta no host.

Cada inclusão válida por usuário autenticado grava livro e evento na mesma transação SQLite. Um serviço dedicado publica a auditoria em `bookwise.auditoria_livros` e repete falhas com backoff. Os documentos expiram após 30 dias; itens já publicados na outbox também são removidos após 30 dias. Itens pendentes são mantidos até publicação. A coleção não tem rota de consulta.

Para criar a conta inicial de superadmin, execute `docker compose exec app php bin/create-superadmin.php` e informe nome, e-mail e senha no prompt. O comando cria uma conta nova e não altera contas existentes; a senha precisa ter exatamente 8 caracteres conforme a validação atual do app. Depois, entre novamente: a aba **Histórico** aparecerá para o superadmin e mostrará até 100 eventos recentes do MongoDB.

Para desenvolvimento local sem Docker, a gravação local da outbox funciona com SQLite, mas a publicação exige a extensão PHP `mongodb` e `MONGODB_URI`. O comando `php bin/publish-book-audit.php` processa um lote pendente.

## Contas e livros

1. Acesse `/cadastro` e crie uma conta. O cadastro inicia a sessão automaticamente.
2. Acesse `/login` para entrar novamente em uma conta existente.
3. Use `/meus-livros` para ver e editar sua coleção.
4. Use `/novo-livro` para adicionar um livro à coleção.

As senhas são armazenadas como hashes e o cadastro exige exatamente 8 caracteres. Após cinco falhas de login para um e-mail, novas tentativas ficam bloqueadas por 15 minutos. As operações de formulário usam token CSRF, e os livros pessoais são associados ao usuário autenticado.

## Rotas principais

| Rota | Uso |
| --- | --- |
| `/` | Explorar os livros técnicos cadastrados no catálogo |
| `/livro?id=1` | Ver os detalhes de um livro do catálogo |
| `/cadastro` | Criar conta |
| `/login` | Entrar |
| `/logout` | Sair por uma solicitação POST protegida por CSRF |
| `/meus-livros` | Listar, editar e excluir livros da coleção pessoal |
| `/novo-livro` | Adicionar livro à coleção pessoal |
| `/historico` | Consultar auditoria MongoDB (superadmin) |

## Estrutura e dados

- `index.php` inicia a sessão e encaminha a requisição para o controller correspondente.
- `controllers/` contém a lógica das rotas.
- `views/` contém as páginas e o template compartilhado.
- `database.php` configura o PDO SQLite e contém o `BookRepository`.
- `repositories/LoginRepository.php` cria contas e valida credenciais.
- `livros` guarda o catálogo inicial; `meus_livros` guarda os livros pertencentes a cada usuário; `usuarios` guarda as contas.
- As capas do catálogo inicial são servidas pela API de capas da Open Library. Capas da coleção pessoal são URLs opcionais.

O caminho do banco pode ser configurado com `DB_PATH`. O padrão local é `database.sqlite`; no Compose é `/data/database.sqlite`, dentro do volume persistente.

## Execução local sem Docker

É necessário PHP 8.4 ou compatível com o código e as extensões `pdo_sqlite` e `iconv`.

```bash
php -S localhost:8000 index.php
```

Depois abra [http://localhost:8000](http://localhost:8000).

## Próximos passos

O plano para registrar quem adiciona livros à coleção está em [`docs/plano-auditoria-insercao-livros.md`](docs/plano-auditoria-insercao-livros.md).
