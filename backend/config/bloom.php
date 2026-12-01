<?php

return [

    /*
    | Endereço do frontend (Vue). Usado no CORS e nos links enviados por e-mail.
    | Aceita vários endereços separados por vírgula; o primeiro é o principal.
    */
    'frontend_urls' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('FRONTEND_URL', 'http://localhost:5173')),
    ))),

    /*
    | Primeiro administrador (coordenação geral) criado pelo seeder.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Coordenação Bloom'),
        'email' => env('ADMIN_EMAIL', 'admin@bloom.org.br'),
        'password' => env('ADMIN_PASSWORD', 'password'),
    ],

    /*
    | Regras de status das famílias (em dias sem presença).
    */
    'risk_after_days' => 60,
    'inactive_after_days' => 180,

    /*
    | Notificações (alertas gerados automaticamente).
    | - absence_streak: faltas seguidas de um membro que geram alerta.
    | - invite_pending_days: dias de convite sem resposta até avisar a coordenação.
    | - scan_every_minutes: intervalo mínimo entre verificações automáticas.
    */
    'alerts' => [
        'absence_streak' => (int) env('ALERT_ABSENCE_STREAK', 3),
        'invite_pending_days' => (int) env('ALERT_INVITE_PENDING_DAYS', 7),
        'scan_every_minutes' => 5,
    ],

];
