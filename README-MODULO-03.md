# Módulo 03 — Gestão Institucional (Sobre Nós)

O M03 foi integrado na arquitectura MVC, Router, autenticação, permissões e auditoria que já existem no projecto. A estrutura original de pastas foi mantida; as alterações funcionais ficam limitadas às rotas, controllers, models e views do módulo, ao menu administrativo e ao esquema SQL necessário.

## Funcionalidades

- Página pública `/sobre`, sem autenticação, com apresentação, história, missão, visão, valores e diferenciais publicados.
- Gestão administrativa em `/admin/institutional`: consultar, editar, publicar e ocultar as informações institucionais.
- Gestão da equipa em `/admin/team`: criar, editar, filtrar, activar/desactivar e ordenar membros.
- Conteúdos ocultos/inactivos não aparecem na página pública.
- Validação no servidor, escaping HTML nas views, CSRF em todos os formulários POST e registo das operações no histórico existente.
- Permissões próprias do M03, atribuídas automaticamente aos perfis existentes “Administrador” e “Gestor de Conteúdo” pela migração.

## Instalação / actualização da base de dados

1. Faça uma cópia de segurança da base de dados.
2. Seleccione a base de dados `nteka_prime`.
3. Execute `database/migrations/20261218_module03_institutional.sql`.
4. Para uma instalação nova, pode importar `database/nteka_prime.sql`, que inclui o esquema e as permissões do M03.
5. Confirme em `config/database.php` os dados de ligação já utilizados pelo projecto.

A migração é compatível com as duas variantes de tabelas que acompanham os ficheiros fornecidos: a base sem tabelas institucionais e a base antiga com `company.valores/estado` e `team_members.estado`. Não elimina os registos existentes; converte os estados antigos para os campos usados pelo módulo.

## Acessos

- Público: `/sobre`
- Institucional: `/admin/institutional`
- Editar institucional: `/admin/institutional/edit`
- Equipa: `/admin/team`

As permissões são verificadas pelo Router através do mecanismo `Auth::can()` já existente. O M03 não cria contas, sessões, perfis nem substitui a autenticação do M01/M02.

## Verificações realizadas

- Sintaxe PHP verificada em todos os ficheiros PHP do projecto.
- Rotas e assinaturas dos métodos M03 alinhadas com o Router (os dados POST são lidos nos controllers, não injectados pelo Router).
- Views chamadas pelos controllers confirmadas e criadas nos caminhos correspondentes.

A execução final de integração depende da configuração real do servidor PHP/MySQL e deve ser validada no ambiente de instalação após executar a migração.
