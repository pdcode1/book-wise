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

Criar índices para data, usuário e livro. Não registrar senha, hash de senha, token CSRF, conteúdo de sessão ou IP por padrão. Manter documentos por 30 dias após a inclusão, com expiração automática por TTL. Eventos publicados são removidos da outbox quando o evento completar 30 dias; eventos pendentes não expiram até publicação para evitar perda durante indisponibilidade prolongada.

## Etapas de implementação

1. Configurar credenciais por variáveis de ambiente, retenção de 30 dias e operação segura do container `mongo-db`.
2. Atualizar o Dockerfile e o Compose para instalar/conectar o driver PHP do MongoDB e persistir os dados em volume dedicado.
3. Criar migração SQLite versionada para a outbox sem apagar livros ou usuários existentes.
4. Criar `BookAuditRepository` para publicar documentos com consultas idempotentes e índices apropriados.
5. Alterar a criação de livro para inserir livro e evento pendente na mesma transação SQLite. O ator deve vir exclusivamente de `$_SESSION['usuario']['id']`; ignorar qualquer `usuario_id` enviado pelo formulário.
6. Implementar publicador com novas tentativas, backoff e observabilidade de itens pendentes. Não bloquear a resposta do usuário esperando o MongoDB.
7. Manter a coleção sem rota pública. Nenhuma consulta do histórico é exposta nesta implementação.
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

## Decisões tomadas

- Qualquer usuário autenticado pode ser registrado ao incluir um livro. O ID e email vêm exclusivamente da sessão; nenhum campo do formulário pode escolher o ator.
- A auditoria não tem rota de consulta.
- Documentos MongoDB e eventos publicados da outbox são retidos por até 30 dias desde a inclusão. Eventos pendentes não são removidos.
- A publicação roda em worker dedicado no Compose, com ciclo de cinco segundos e repetição com backoff persistida na outbox.

## Worker contínuo ou processo agendado

O worker contínuo entrega eventos poucos segundos após a inclusão e acompanha a outbox sem depender de um agendador externo. Também deixa clara a responsabilidade operacional em um serviço próprio. Em contrapartida, ocupa um container continuamente, precisa de política de reinício/monitoramento e executa ciclos ociosos.

Um processo agendado (por exemplo, cron a cada minuto) consome recursos apenas quando roda e combina bem com infraestrutura que já opera cron. A entrega pode atrasar até o próximo intervalo, e configuração do agendador, sobreposição entre execuções e tratamento de falhas passam a ser responsabilidades externas. Execuções frequentes também podem iniciar processos sem trabalho.

Neste projeto foi escolhido o worker dedicado, pois o Compose já é a unidade operacional e a aplicação se beneficia de entrega em poucos segundos. O web app não depende do MongoDB para iniciar nem para aceitar inclusão; apenas o publicador depende do serviço.
