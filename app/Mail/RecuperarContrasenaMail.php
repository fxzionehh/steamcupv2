<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RecuperarContrasenaMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $nombre;
    public string $codigo;
    public string $resetUrl;

    public function __construct(string $nombre, string $codigo, string $resetUrl)
    {
        $this->nombre = $nombre;
        $this->codigo = $codigo;
        $this->resetUrl = $resetUrl;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Recuperación de contraseña - SteamCup Cafetería',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.recuperar-contrasena',
        );
    }
}
