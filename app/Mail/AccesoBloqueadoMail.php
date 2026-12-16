<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso al superadministrador cuando una cuenta se bloquea por intentos fallidos (HU USR-001).
 */
class AccesoBloqueadoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $correoIntentado,
        public ?string $nombreUsuario,
        public string $ip,
        public int $intentos,
        public int $minutosBloqueo,
        public string $fechaHora,
    ) {}

    public function build()
    {
        return $this->subject('Acceso bloqueado por intentos fallidos · ' . config('app.name'))
                    ->view('emails.acceso-bloqueado');
    }
}
