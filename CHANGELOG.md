# Changelog

Formato baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/) e versionamento [SemVer](https://semver.org/lang/pt-BR/).

## [0.1.0] - 2026-11-23

Primeira versão do **Bloom** (Rede de Apoio à Família).

### Adicionado
- **Início**: indicadores e gráficos de frequência (presenças e assiduidade por mês, situação das famílias, cidades, faixas etárias, dias da semana e famílias que pedem atenção), com filtros de período, cidade e situação, visão em tabela e comparação com o período anterior.
- **Notificações**: alertas automáticos de membro com faltas seguidas, família em risco de evasão ou inativa, convite pendente e convite aceito; leitura por usuário e resolução automática.
- **Histórico de alterações** (coordenação geral): presenças, famílias e contas, com o que mudou e quem fez.
- **Frequência e Famílias**: resumo visual de quem esteve no último encontro.
- **Convites por e-mail** para novos administradores; em desenvolvimento o link aparece no terminal da API e no Mailpit.
- Painel administrativo, portal da família (link/QR code sem senha) e relatórios em PDF/CSV.

### Alterado
- Nova identidade visual: nome Bloom, logo, cores (primária `#9eea6c`, secundária `#1f4647`) e banner.

### Segurança
- Envio de convite transacional: se o e-mail falhar, nada é salvo e a API responde 503.
- Link de convite só é exibido no terminal em ambiente local.
