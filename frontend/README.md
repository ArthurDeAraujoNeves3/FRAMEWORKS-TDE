# Bloom Frequência — Frontend

SPA em **Vue 3 + Vite + TypeScript**, com **Tailwind CSS 4** e **Phosphor Icons**.

> **Versão de demonstração (GitHub Pages).** O frontend não se conecta ao backend: o cliente `api` (axios) usa um
> adapter próprio (`src/mock/adapter.ts`) que responde às mesmas rotas da API Laravel, no mesmo formato, com dados
> mockados gerados no navegador e salvos no `localStorage`. Não há tela de login: o painel entra direto com o acesso
> da coordenação geral. O botão **Restaurar dados iniciais**, no menu lateral, apaga o que foi feito e recomeça.

```bash
npm install
npm run dev            # http://localhost:5173
npm run build          # checagem de tipos + build em dist/
```

## Estrutura

```
src/
├── assets/            logo do Bloom (SVG)
├── components/
│   ├── ui/            botões, inputs, modal, gaveta, tabelas, badges...
│   ├── attendance/    modal de presença e gaveta de relatórios
│   ├── families/      cadastro de família, membro e QR code
│   └── admins/        convite/edição de administrador
├── composables/       lista paginada de famílias, link público
├── layouts/           painel (menu + banner) e tela do convite
├── lib/               cliente da API, sessão, formatação, toasts
├── mock/              "backend" da demonstração: dados, regras, alertas e relatórios (PDF/CSV)
├── views/             uma tela por rota
├── router.ts          rotas (com #) e entrada automática no painel
└── style.css          tema (cores e fontes do Figma)
```

| Rota | Tela | Acesso |
|---|---|---|
| `/convite/:token` | Criar senha a partir do convite | público |
| `/familia/:token` | Portal da família (link/QR code) | público |
| `/frequencia` | Presenças, cards e relatórios | logado |
| `/familias` | Cadastro de famílias e membros | logado |
| `/administradores` | Administradores | logado |
