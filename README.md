# Projeto Frequência — Bloom

Sistema de controle de frequência das famílias atendidas pelo **Bloom** (Rede de Apoio à Família), em Barbalha, Crato, Orós e Quitaiús.

- **Painel administrativo**: registro de presença por família, cadastro de famílias e membros, relatórios em PDF/Excel e gestão de administradores por convite.
- **Portal da família**: cada família tem um link (e QR code) para acompanhar a própria frequência, sem senha.

## Estrutura (monorepo)

| Pasta | Stack | Descrição |
|---|---|---|
| [`backend/`](backend) | Laravel 13 · PHP 8.4 · MySQL · Sanctum | API REST (JSON) |
| [`frontend/`](frontend) | Vue 3 · Vite · TypeScript · Tailwind CSS 4 · Phosphor Icons | SPA do painel e do portal — **versão de demonstração com dados mockados**, sem conexão com o backend |

## Rodando localmente

Pré-requisitos: PHP 8.4+ (extensões `pdo_mysql`, `intl`, `zip`, `gd`), Composer, Node 22.18+ e um MySQL (XAMPP, Laragon ou Docker).

```bash
# 1. API
cd backend
cp .env.example .env              # ajuste DB_DATABASE / DB_USERNAME / DB_PASSWORD
composer install
php artisan key:generate
php artisan migrate --seed        # cria o admin e, em APP_ENV=local, dados de demonstração
php artisan serve                 # http://localhost:8000

# 2. Frontend (não depende da API: usa dados mockados no navegador)
cd frontend
npm install
npm run dev                       # http://localhost:5173
```

Login inicial: `admin@bloom.org.br` / `password` (mude com `ADMIN_EMAIL` e `ADMIN_PASSWORD` no `.env`).

### E-mails de convite em desenvolvimento

Os convites de administrador são enviados por e-mail com o link de aceite. Para ver esses e-mails localmente sem mandar nada para a internet, use o [Mailpit](https://mailpit.axllent.org):

```bash
docker run -d --name bloom-mailpit -p 1025:1025 -p 8025:8025 axllent/mailpit:v1.27
```

No `backend/.env`: `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`. A caixa de entrada fica em http://localhost:8025.

> Sem MySQL à mão? Para testar rápido, use SQLite: `DB_CONNECTION=sqlite` e `DB_DATABASE=database/database.sqlite` (crie o arquivo vazio).

### Testes e qualidade

```bash
cd backend && vendor/bin/pest && vendor/bin/pint --test && vendor/bin/phpstan analyse
cd frontend && npm run build      # inclui a checagem de tipos (vue-tsc)
```

O GitHub Actions roda tudo isso em cada push para `main`/`develop` e em pull requests.

## Deploy gratuito

| Parte | Serviço | Plano |
|---|---|---|
| Banco MySQL | [Aiven](https://aiven.io) | Free (1 GB) |
| API Laravel | [Render](https://render.com) (Docker) | Free — hiberna após 15 min sem uso; o 1º acesso demora ~1 min |
| Frontend Vue (demonstração) | [GitHub Pages](https://pages.github.com) | Grátis |

### 1. Banco (Aiven)
1. Crie um serviço **MySQL** no plano Free.
2. Anote host, porta, usuário, senha e banco (`defaultdb`) e baixe o **CA certificate**.

### 2. API (Render)
1. **New → Blueprint** e aponte para este repositório (o `render.yaml` já configura a pasta `backend/` e o Docker).
2. Preencha as variáveis:
   - `APP_KEY`: gere com `php artisan key:generate --show`
   - `APP_URL`: a URL da Render (ex.: `https://bloom-frequencia-api.onrender.com`)
   - `FRONTEND_URL`: a URL da Vercel (ex.: `https://bloom-frequencia.vercel.app`)
   - `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`: dados da Aiven
   - `MYSQL_CA_CERT`: cole o **conteúdo** do certificado da Aiven
   - `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`: primeiro acesso da coordenação (**troque a senha!**)
   - `MAIL_*`: SMTP para os convites (ex.: Gmail com senha de app, ou Brevo). Sem SMTP, use `MAIL_MAILER=log`.
3. A cada deploy o container roda as migrations e garante o admin inicial.

### 3. Frontend (GitHub Pages)
O frontend publicado é uma **versão de demonstração**: não chama a API, todas as respostas são simuladas no navegador
(`frontend/src/mock/`) e o que for cadastrado fica salvo no `localStorage` de quem está usando.

1. Em **Settings → Pages → Build and deployment**, escolha **Source = GitHub Actions**.
2. Faça push na `main` (ou rode o workflow **pages** manualmente em **Actions**). O workflow `.github/workflows/pages.yml`
   gera o build e publica em `https://<organização>.github.io/<repositório>/`.
3. As rotas usam `#` (ex.: `.../#/familias`), então não é preciso nenhum redirecionamento extra no Pages.

## Fluxo de trabalho

- **Git Flow**: `main` (produção) · `develop` (integração) · `feature/*`, `fix/*`, `chore/*`, `release/*`, `hotfix/*`.
- **Conventional Commits**: `feat(api): ...`, `fix(web): ...`, `docs: ...`, `chore(repo): ...`, `test(api): ...`.
  Escopos: `api` (backend), `web` (frontend), `repo` (raiz).

## API — principais rotas

| Método | Rota | Descrição |
|---|---|---|
| POST | `/api/login` · `/api/logout` · GET `/api/me` | Autenticação (token Bearer) |
| GET | `/api/dashboard` | Cards da tela de Frequência |
| GET | `/api/insights?from=AAAA-MM&to=AAAA-MM&city=&status=` | Indicadores e gráficos da tela Início (padrão: últimos 12 meses; até 36 meses) |
| GET/POST/PUT/DELETE | `/api/families` | Famílias com responsável e membros |
| POST | `/api/families/{id}/reactivate` | Reativa família inativa |
| GET/POST | `/api/families/{id}/attendance` | Presença por data |
| GET | `/api/reports?type=&from=&to=&format=pdf\|csv` | Relatórios |
| GET/POST/PUT | `/api/admins` (+ `resend-invite`, `deactivate`, `activate`) | Administradores |
| GET/POST | `/api/invites/{token}` | Aceite de convite (público) |
| GET | `/api/public/families/{token}?month=YYYY-MM` | Portal da família (público) |
| GET | `/api/notifications?status=open\|unread\|resolved\|all&type=` | Notificações (faltas seguidas, risco de evasão, convites) |
| GET | `/api/notifications/unread-count` | Contador de não lidas |
| POST | `/api/notifications/{id}/read` · `/api/notifications/read-all` | Marcar como lida |
| GET | `/api/activity-logs?search=&type=&action=` | Histórico de alterações (coordenação geral) |
