<?php

namespace App\Http\Controllers;

use App\Mail\RecuperarContrasenaMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ForgotPasswordController extends Controller
{
    private const CACHE_PREFIX = 'password_reset_code:';
    private const EXPIRATION_MINUTES = 15;
    private const ROLES_PERMITIDOS = ['administrador', 'barista'];

    public function create()
    {
        return Inertia::render('ForgotPassword', [
            'canalesConfigurados' => [
                'correo' => true,
                'whatsapp' => $this->whatsappConfigurado(),
                'sms' => $this->smsConfigurado(),
            ],
        ]);
    }

    public function sendCode(Request $request)
    {
        $canal = $request->input('canal', 'correo');

        $rules = [
            'email' => ['required', 'email'],
            'canal' => ['nullable', 'in:correo,whatsapp,sms'],
        ];

        $messages = [
            'email.required' => 'Ingresa el correo electrónico de tu cuenta.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'telefono.required' => 'Ingresa el teléfono al cual necesitas que llegue el código.',
            'telefono.regex' => 'Ingresa un número de teléfono válido (ej: +56912345678).',
        ];

        if ($canal !== 'correo') {
            $rules['telefono'] = ['required', 'string', 'regex:/^\+?[0-9\s\-]{8,20}$/'];
        }

        $validated = $request->validate($rules, $messages);

        $emailInput = strtolower(trim($validated['email']));
        $telefonoInput = $canal === 'correo'
            ? null
            : preg_replace('/[^0-9+]/', '', (string) $validated['telefono']);

        $rateKey = 'forgot-password:' . $request->ip() . ':' . $emailInput;

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $segundos = RateLimiter::availableIn($rateKey);

            return back()->withErrors([
                'email' => "Demasiados intentos. Espera {$segundos} segundos e inténtalo nuevamente.",
            ]);
        }

        RateLimiter::hit($rateKey, 300);

        $user = User::with('role')->whereRaw('LOWER(email) = ?', [$emailInput])->first();

        if (!$user || !$this->esRolPermitido($user)) {
            return back()->withErrors([
                'email' => 'No se encontró una cuenta de administrador o barista asociada a ese correo.',
            ]);
        }

        $emailCuenta = strtolower(trim($user->email));
        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $token = Str::random(64);
        $resetUrl = url('/reset-password/' . $token . '?email=' . urlencode($user->email));
        $telefonoDestino = $telefonoInput;

        if ($canal === 'whatsapp') {
            if (!$this->whatsappConfigurado()) {
                return back()->withErrors([
                    'canal' => 'WhatsApp no está configurado en .env (define WHATSAPP_CALLMEBOT_APIKEY o WHATSAPP_WEBHOOK_URL). Puedes usar Correo electrónico.',
                ]);
            }

            try {
                $this->enviarWhatsApp($telefonoDestino, $codigo, $resetUrl);
            } catch (\Throwable $e) {
                return back()->withErrors([
                    'canal' => 'No se pudo enviar el mensaje por WhatsApp: ' . $e->getMessage(),
                ]);
            }
        } elseif ($canal === 'sms') {
            if (!$this->smsConfigurado()) {
                return back()->withErrors([
                    'canal' => 'SMS no está configurado en .env (define TWILIO_SID, TWILIO_TOKEN y TWILIO_FROM). Puedes usar Correo electrónico.',
                ]);
            }

            try {
                $this->enviarSms($telefonoDestino, $codigo);
            } catch (\Throwable $e) {
                return back()->withErrors([
                    'canal' => 'No se pudo enviar el SMS: ' . $e->getMessage(),
                ]);
            }
        } else {
            try {
                Mail::to($user->email)->send(new RecuperarContrasenaMail($user->name, $codigo, $resetUrl));
            } catch (\Throwable $e) {
                return back()->withErrors([
                    'email' => 'No se pudo enviar el correo de recuperación. Verifica la configuración de correo del dominio',
                ]);
            }
        }

        $this->guardarTokenRecuperacion($emailCuenta, $codigo, $token, $telefonoDestino);

        $mensajeExito = match ($canal) {
            'whatsapp' => "Enviamos el código de recuperación por WhatsApp al número {$telefonoDestino}.",
            'sms' => "Enviamos el código de recuperación por SMS al número {$telefonoDestino}.",
            default => "Enviamos el código y enlace de recuperación al correo {$user->email}.",
        };

        return back()->with('success', $mensajeExito);
    }

    public function showReset(Request $request, string $token)
    {
        return Inertia::render('ResetPassword', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'telefono' => ['nullable', 'string'],
            'codigo' => ['nullable', 'string'],
            'token' => ['nullable', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'password.required' => 'Ingresa la nueva contraseña.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $emailInput = strtolower(trim($validated['email']));
        $telefonoInput = preg_replace('/[^0-9+]/', '', (string) ($validated['telefono'] ?? ''));
        $codigo = trim((string) ($validated['codigo'] ?? ''));
        $token = trim((string) ($validated['token'] ?? ''));

        if ($codigo === '' && $token === '') {
            return back()->withErrors([
                'codigo' => 'Debes ingresar el código de verificación o usar el enlace enviado.',
            ]);
        }

        $user = User::with('role')->whereRaw('LOWER(email) = ?', [$emailInput])->first();

        if (!$user || !$this->esRolPermitido($user)) {
            return back()->withErrors([
                'email' => 'No se encontró una cuenta de administrador o barista asociada a ese correo.',
            ]);
        }

        $emailCuenta = strtolower(trim($user->email));
        $cacheKey = self::CACHE_PREFIX . $emailCuenta;
        $registro = Cache::get($cacheKey);
        $valido = false;

        if ($registro) {
            if (($registro['intentos'] ?? 0) >= 5) {
                Cache::forget($cacheKey);

                return back()->withErrors([
                    'codigo' => 'Se superó el máximo de intentos. Solicita un nuevo código.',
                ]);
            }

            $telefonoCoincide = empty($registro['telefono'])
                || $telefonoInput === ''
                || $registro['telefono'] === $telefonoInput;

            if ($telefonoCoincide) {
                if ($codigo !== '' && $this->verificarHash($codigo, $registro['codigo'])) {
                    $valido = true;
                } elseif ($token !== '' && $this->verificarHash($token, $registro['token'])) {
                    $valido = true;
                }
            }

            if (!$valido) {
                $registro['intentos'] = ($registro['intentos'] ?? 0) + 1;
                Cache::put($cacheKey, $registro, now()->addMinutes(self::EXPIRATION_MINUTES));
            }
        } elseif ($token !== '') {
            try {
                $row = DB::table('password_reset_tokens')->where('email', $emailCuenta)->first();

                if ($row && $this->verificarHash($token, $row->token)) {
                    $createdAt = \Illuminate\Support\Carbon::parse($row->created_at);
                    if ($createdAt->diffInMinutes(now()) <= self::EXPIRATION_MINUTES) {
                        $valido = true;
                    }
                }
            } catch (\Throwable) {
            }
        }

        if (!$valido) {
            $campoError = $codigo !== '' ? 'codigo' : 'token';

            return back()->withErrors([
                $campoError => 'El código o enlace de recuperación es inválido o ha expirado.',
            ]);
        }

        $user->password = Hash::make($validated['password']);
        $user->save();

        Cache::forget($cacheKey);

        try {
            DB::table('password_reset_tokens')->where('email', $emailCuenta)->delete();
        } catch (\Throwable) {
        }

        return redirect('/')->with('success', 'Contraseña actualizada correctamente. Ya puedes iniciar sesión.');
    }

    private function guardarTokenRecuperacion(string $email, string $codigo, string $token, ?string $telefono = null): void
    {
        $hashedCodigo = $this->generarHashRapido($codigo);
        $hashedToken = $this->generarHashRapido($token);

        Cache::put(
            self::CACHE_PREFIX . $email,
            [
                'codigo' => $hashedCodigo,
                'token' => $hashedToken,
                'telefono' => $telefono,
                'intentos' => 0,
            ],
            now()->addMinutes(self::EXPIRATION_MINUTES)
        );

        try {
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                [
                    'token' => $hashedToken,
                    'created_at' => now(),
                ]
            );
        } catch (\Throwable) {
        }
    }

    private function generarHashRapido(string $valor): string
    {
        return hash_hmac('sha256', $valor, (string) config('app.key'));
    }

    private function verificarHash(string $valor, string $hashGuardado): bool
    {
        if (str_starts_with($hashGuardado, '$2y$') || str_starts_with($hashGuardado, '$2a$')) {
            return Hash::check($valor, $hashGuardado);
        }

        return hash_equals($hashGuardado, $this->generarHashRapido($valor));
    }

    private function whatsappConfigurado(): bool
    {
        return !empty(config('services.whatsapp.webhook_url'))
            || !empty(config('services.whatsapp.apikey'));
    }

    private function smsConfigurado(): bool
    {
        return !empty(config('services.twilio.sid'))
            && !empty(config('services.twilio.token'))
            && !empty(config('services.twilio.from'));
    }

    private function esRolPermitido(User $user): bool
    {
        return in_array(strtolower($user->role?->nombre ?? ''), self::ROLES_PERMITIDOS, true);
    }

    private function enviarWhatsApp(string $telefono, string $codigo, string $resetUrl): void
    {
        $mensaje = "SteamCup Cafetería - Tu código de recuperación de contraseña es: {$codigo}. Válido por 15 minutos. Enlace: {$resetUrl}";
        $webhookUrl = config('services.whatsapp.webhook_url');

        if (!empty($webhookUrl)) {
            $response = Http::connectTimeout(5)->timeout(8)->post($webhookUrl, [
                'phone' => $telefono,
                'message' => $mensaje,
                'codigo' => $codigo,
                'reset_url' => $resetUrl,
            ]);

            if ($response->failed()) {
                throw new \RuntimeException('Error al comunicarse con el webhook de WhatsApp.');
            }

            return;
        }

        $apikey = trim((string) config('services.whatsapp.apikey'));
        $telefonoSoloDigitos = preg_replace('/[^0-9]/', '', $telefono);

        $response = Http::connectTimeout(5)->timeout(8)->get('https://api.callmebot.com/whatsapp.php', [
            'phone' => $telefonoSoloDigitos,
            'text' => $mensaje,
            'apikey' => $apikey,
        ]);

        if ($response->failed()) {
            throw new \RuntimeException('Error al enviar mensaje por CallMeBot WhatsApp.');
        }

        $body = strtolower($response->body());
        if (
            str_contains($body, 'apikey is invalid')
            || str_contains($body, 'not authorized')
            || str_contains($body, 'phone number')
            || (str_contains($body, 'error') && !str_contains($body, 'message queued'))
        ) {
            throw new \RuntimeException('CallMeBot rechazó el envío. Verifica que el teléfono (con código de país, ej: +569...) y tu WHATSAPP_CALLMEBOT_APIKEY sean correctos.');
        }
    }

    private function enviarSms(string $telefono, string $codigo): void
    {
        $sid = config('services.twilio.sid');
        $token = config('services.twilio.token');
        $from = config('services.twilio.from');

        $response = Http::connectTimeout(5)->timeout(8)
            ->withBasicAuth($sid, $token)
            ->asForm()
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'From' => $from,
                'To' => $telefono,
                'Body' => "SteamCup Cafeteria - Codigo de recuperacion de contraseña: {$codigo} (valido 15 min).",
            ]);

        if ($response->failed()) {
            throw new \RuntimeException('Error al enviar SMS con Twilio.');
        }
    }
}
