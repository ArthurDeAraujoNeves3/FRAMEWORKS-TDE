<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminInvite extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public User $invitedBy) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Convite para o painel de frequência do Bloom');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.invite',
            with: [
                'url' => self::acceptUrl((string) $this->user->invite_token),
            ],
        );
    }

    public static function acceptUrl(string $token): string
    {
        $frontend = config('bloom.frontend_urls')[0] ?? config('app.url');

        return rtrim((string) $frontend, '/').'/convite/'.$token;
    }
}
