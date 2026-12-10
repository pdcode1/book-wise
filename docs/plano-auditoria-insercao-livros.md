# Plano: auditoria de inserção de livros

## Estado atual

O projeto autentica usuários e permite adicionar livros pessoais em `/novo-livro`. O controller obtém o ID do usuário da sessão e `BookRepository::createUserBook()` grava esse ID em `meus_livros.usuario_id`, no SQLite. Ainda não existe histórico separado de eventos nem serviço MongoDB no Compose.

Este plano mantém os livros e usuários no SQLite e define o MongoDB em um container chamado `mongo-db` como destino dos documentos de auditoria.

## Objetivo

Registrar cada inclusão com o usuário autenticado, o livro criado e o horário do evento. O registro local do livro e a intenção de auditoria devem ser atômicos. A publicação no MongoDB será assíncrona, com repetição segura em caso de indisponibilidade.

## Arquitetura proposta

- Adicionar ao `compose.yaml` um serviço `mongo-db`, usando imagem oficial MongoDB, volume persistente próprio, autenticação por credenciais configuradas por variáveis de ambiente e rede interna do Compose. Não publicar a porta do MongoDB para a máquina host por padrão.
- Conectar o app ao serviço pelo hostname `mongo-db` na rede do Compose. Guardar credenciais em secrets ou variáveis de ambiente, nunca no repositório.
- Adicionar a extensão/biblioteca PHP necessária para MongoDB à imagem do app e configurar uma variável de conexão, por exemplo `MONGODB_URI`.
- Criar uma tabela de outbox no SQLite. A mesma transação que cria `meus_livros` insere um evento pendente na outbox. Um publicador envia esses eventos ao MongoDB e marca os itens como publicados; falhas são repetidas com backoff.

SQLite e uma instância MongoDB standalone não participam da mesma transação distribuída. A outbox garante que a inclusão do livro e a intenção do evento sejam atômicas, enquanto a entrega ao MongoDB é eventual. O publicador deve usar um identificador estável do evento para evitar documentos duplicados quando repetir uma entrega.

## Documento de auditoria

Usar a coleção `auditoria_livros`, com documentos contendo:

- `_id`: identificador estável do evento, compartilhado com a outbox.
- `usuario_id`: ID do usuário que realizou a inclusão, ou `null` após remoção da conta.
- `ator_email`: cópia do e-mail no momento da ação.
- `livro_id`: ID do livro pessoal, ou `null` após remoção do livro.
- `livro_titulo`: título no momento da inclusão.
- `acao`: tipo do evento, inicialmente `inserido`.
- `criado_em`: data UTC do evento.

Criar índices para data, usuário e livro. Não registrar senha, hash de senha, token CSRF, conteúdo de sessão ou IP por padrão. Definir política de retenção antes da implantação; não configurar expiração automática sem essa decisão.

## Etapas de implementação

1. Definir credenciais, política de retenção e operação segura do container `mongo-db`.
2. Atualizar o Dockerfile e o Compose para instalar/conectar o driver PHP do MongoDB e persistir os dados em volume dedicado.
3. Criar migração SQLite versionada para a outbox sem apagar livros ou usuários existentes.
4. Criar `BookAuditRepository` para publicar documentos com consultas idempotentes e índices apropriados.
5. Alterar a criação de livro para inserir livro e evento pendente na mesma transação SQLite. O ator deve vir exclusivamente de `$_SESSION['usuario']['id']`; ignorar qualquer `usuario_id` enviado pelo formulário.
6. Implementar publicador com novas tentativas, backoff e observabilidade de itens pendentes. Não bloquear a resposta do usuário esperando o MongoDB.
7. Definir controle de acesso antes de expor uma consulta do histórico. Como não há papéis de administrador, manter a coleção sem rota pública até essa política existir.
8. Documentar backup e restauração do volume MongoDB, retenção e procedimento para reprocessar a outbox.

## Critérios de aceite

- Uma inclusão válida cria exatamente um evento eventual no MongoDB, associado ao usuário da sessão e ao livro criado.
- Falha ao inserir a outbox reverte a inclusão do livro.
- Indisponibilidade do MongoDB mantém o evento pendente para repetição, sem perder a inclusão nem criar duplicatas.
- O evento continua consultável se o livro ou a conta forem apagados, mantendo os campos de contexto necessários.
- Tentativas sem sessão ou com `usuario_id` adulterado não conseguem atribuir a inclusão a outra pessoa.
- A aplicação não expõe a porta do MongoDB publicamente por padrão e não guarda credenciais no código.
- Títulos e e-mails são gravados como dados, nunca interpolados em comandos.
- O histórico não expõe hashes, senhas ou tokens.
- Migrações e publicações repetidas preservam dados e não duplicam eventos.

## Decisões pendentes

- Definir quem poderá consultar o histórico; recomendação: papel de administrador antes de criar uma rota.
- Definir retenção dos documentos e prazo de expurgo da outbox publicada.
- Definir se a outbox será publicada por worker dedicado ou por processo agendado.
