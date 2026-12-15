# ProjetoFinal-Gestor-de-Tarefas
# Projeto 4 — Gestor de Tarefas Partilhado

## Descrição
Aplicação web que permite a equipas, famílias ou turmas criar e partilhar listas de tarefas, atribuir responsáveis, definir prazos e acompanhar o estado de cada tarefa.

Cada membro pode receber notificações por email sobre novas tarefas e receber resumos diários das tarefas pendentes.

## Funcionalidades principais
- Criação e gestão de grupos.
- Convites de membros através de email.
- Convites com token único e validade de 7 dias.
- Registo de novos utilizadores através do convite.
- Gestão de membros pelo dono do grupo.
- Criação, edição e conclusão de tarefas.
- Atribuição de tarefas a responsáveis.
- Definição de prazos e estados das tarefas.
- Envio de notificações por email.
- Resumo diário automático às 8h através de cron.
- Identificação de tarefas em atraso.

## Notificações
Cada utilizador pode escolher uma das seguintes preferências:
- **Imediatas:** recebe um email quando lhe é atribuída uma tarefa.
- **Resumo diário:** recebe apenas o resumo diário.
- **Nenhuma:** não recebe notificações por email.

Os resumos diários incluem tarefas que vencem nesse dia e tarefas em atraso. Utilizadores sem tarefas pendentes não recebem email.

## Funcionalidades extra
- Centro de notificações no site.
- Notificações lidas e por ler.
- Contador de notificações no menu.
- Comentários nas tarefas.
- Notificações de novos comentários aos participantes.
- Tarefas recorrentes semanais e mensais.
- Histórico de alterações das tarefas.

## Tecnologias utilizadas
- HTML
- CSS
- JavaScript
- PHP
- MySQL

## Objetivo
Desenvolver uma aplicação que facilite a organização e gestão de tarefas partilhadas, permitindo uma melhor distribuição de responsabilidades, acompanhamento de prazos e comunicação entre os membros de cada grupo.
