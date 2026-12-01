# Bloom Frequência — API

API REST em **Laravel 13** (PHP 8.4) com **MySQL** e autenticação por token (**Sanctum**).

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

## Organização

| Pasta | Conteúdo |
|---|---|
| `app/Enums` | Cidades, funções, parentescos, escolaridade e status |
| `app/Models` | `User` (administrador), `Family`, `Member`, `Attendance` |
| `app/Actions` | `SaveFamily` (família + membros) e `RecordAttendance` (presença) |
| `app/Http/Controllers/Api` | Endpoints da API |
| `app/Reports` | Relatórios em PDF (dompdf) e CSV |
| `app/Support/AttendanceStats.php` | Consultas agregadas de presença |
| `database/seeders/DemoSeeder.php` | Dados de demonstração (só em `APP_ENV=local`) |

## Regras de negócio

- **Status da família** é calculado pelos dias sem atividade (última presença, reativação ou cadastro): até 59 dias = ativa, 60 a 179 = risco de evasão, 180 ou mais = inativa. Os limites ficam em `config/bloom.php`.
- **Presença**: um registro por família e data; marcar de novo a mesma data corrige o registro. Só membros que "participam das atividades" entram na contagem.
- **Administradores**: só a coordenação geral convida, edita, desativa e reativa. O convite chega por e-mail com um link para criar a senha.

## Qualidade

```bash
vendor/bin/pest        # testes
vendor/bin/pint        # formatação
vendor/bin/phpstan analyse --memory-limit=1G
```
