<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Mail\AccesoBloqueadoMail;
use App\Models\LogAuditoria;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /** Intentos fallidos permitidos antes de bloquear el acceso (HU USR-001). */
    public const MAX_INTENTOS = 3;

    /** Duración del bloqueo temporal, en segundos. */
    public const SEGUNDOS_BLOQUEO = 300;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            $this->registrarIntentoFallido();

            $restantes = self::MAX_INTENTOS - RateLimiter::attempts($this->throttleKey());
            if ($restantes <= 0) {
                $this->ensureIsNotRateLimited();
            }

            throw ValidationException::withMessages([
                'email' => trans('auth.failed') . ' ' . ($restantes === 1
                    ? 'Te queda 1 intento antes de que el acceso se bloquee.'
                    : "Te quedan {$restantes} intentos antes de que el acceso se bloquee."),
            ]);
        }

        $user = Auth::user();
        if ($user) {
            $proveedorInactivo = false;
            if ($user->role_id === 3 && $user->proveedor_id) {
                $proveedorInactivo = !\App\Models\Proveedor::where('id', $user->proveedor_id)->where('estado', true)->exists();
            }

            if (! $user->activo || $proveedorInactivo) {
                Auth::guard('web')->logout();
                $this->registrarIntentoFallido();

                throw ValidationException::withMessages([
                    'email' => 'Tu cuenta aún no está activa. El administrador debe activar tu cuenta para que puedas acceder.',
                ]);
            }
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_INTENTOS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());
        $minutos = max(1, (int) ceil($seconds / 60));

        throw ValidationException::withMessages([
            'email' => 'Por seguridad bloqueamos el acceso después de ' . self::MAX_INTENTOS . ' intentos fallidos. '
                . 'Podrás intentarlo de nuevo en ' . ($minutos === 1 ? '1 minuto' : "{$minutos} minutos")
                . '. Si olvidaste tu contraseña, usa la opción para recuperarla.',
        ]);
    }

    /**
     * Cuenta un intento fallido. Al llegar al máximo, el acceso queda bloqueado
     * y se avisa a los superadministradores (por correo y en la auditoría).
     */
    private function registrarIntentoFallido(): void
    {
        $key = $this->throttleKey();
        RateLimiter::hit($key, self::SEGUNDOS_BLOQUEO);

        if (RateLimiter::attempts($key) !== self::MAX_INTENTOS) {
            return;
        }

        $correo  = Str::lower((string) $this->string('email'));
        $usuario = User::where('email', $correo)->first();
        $minutos = (int) ceil(self::SEGUNDOS_BLOQUEO / 60);

        try {
            LogAuditoria::create([
                'idUsuario'            => $usuario?->id,
                'modulo'               => 'Autenticación',
                'accion'               => 'Bloqueo de acceso',
                'descripcionOperacion' => 'Acceso bloqueado ' . $minutos . ' minutos por ' . self::MAX_INTENTOS
                    . " intentos fallidos con el correo {$correo} desde la IP {$this->ip()}.",
                'estado'               => 'fallido',
            ] + LogAuditoria::camposFecha());
        } catch (\Throwable $e) {
            report($e);
        }

        // Aviso por correo a los administradores, si están encendidas las alertas críticas
        if (! \App\Models\ConfiguracionSistema::activo('notif_correo')
            || ! \App\Models\ConfiguracionSistema::activo('notif_alertas_criticas')) {
            return;
        }

        $admins = User::where('role_id', 1)->where('activo', true)->whereNotNull('email')->get();
        foreach ($admins as $admin) {
            try {
                Mail::to($admin->email)->send(new AccesoBloqueadoMail(
                    $correo,
                    $usuario?->name,
                    (string) $this->ip(),
                    self::MAX_INTENTOS,
                    $minutos,
                    now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY, h:mm a'),
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
