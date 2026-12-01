<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Convite Bloom</title>
</head>
<body style="margin:0;padding:32px 16px;background:#f7f7f7;font-family:Arial,Helvetica,sans-serif;color:#1d1d1d;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:16px;border:1px solid #ececec;">
        <tr>
            <td style="padding:32px;">
                <p style="margin:0 0 24px;font-size:22px;font-weight:bold;color:#1f4647;">Bloom</p>
                <h1 style="margin:0 0 12px;font-size:20px;">Olá, {{ $user->name }}!</h1>
                <p style="margin:0 0 16px;font-size:15px;line-height:1.5;color:#4b4b4d;">
                    {{ $invitedBy->name }} convidou você para acessar o painel de frequência do Bloom
                    como <strong>{{ $user->position->value }}</strong> na unidade de <strong>{{ $user->unit->value }}</strong>.
                </p>
                <p style="margin:0 0 24px;font-size:15px;line-height:1.5;color:#4b4b4d;">
                    Clique no botão abaixo para criar sua senha e ativar seu acesso.
                </p>
                <a href="{{ $url }}" style="display:inline-block;padding:12px 24px;background:#9eea6c;color:#1f4647;text-decoration:none;border-radius:999px;font-size:14px;font-weight:bold;">
                    Criar minha senha
                </a>
                <p style="margin:24px 0 0;font-size:12px;line-height:1.5;color:#6b6b6b;">
                    Se o botão não funcionar, copie e cole este endereço no navegador:<br>
                    <span style="word-break:break-all;">{{ $url }}</span>
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
