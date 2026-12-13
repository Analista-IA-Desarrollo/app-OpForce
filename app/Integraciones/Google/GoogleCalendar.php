<?php

namespace App\Integraciones\Google;

use App\Modulos\Correo\Backend\Modelos\CorreoAsistente;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Google Calendar (calendario principal) en nombre de UNA persona, con su propio permiso.
 * Solo lee su agenda y crea los eventos que ella confirma desde el asistente.
 */
class GoogleCalendar
{
    const API = 'https://www.googleapis.com/calendar/v3/calendars/primary';

    const ZONA = 'America/Bogota';

    public function __construct(protected CorreoAsistente $asistente) {}

    protected function http()
    {
        return Http::withToken(GoogleOAuth::tokenAcceso($this->asistente))->acceptJson()->timeout(25);
    }

    protected function ok(Response $r, string $que): array
    {
        if ($r->status() === 401) {
            throw new GoogleException('Google rechazó el acceso a tu calendario. Vuelve a conectar tu cuenta.', 401);
        }
        if ($r->status() === 403) {
            $msg = (string) $r->json('error.message');
            if (str_contains($msg, 'has not been used') || str_contains($msg, 'disabled')) {
                throw new GoogleException('La Google Calendar API no está habilitada en el proyecto de Google Cloud. Pídele al administrador que la habilite.');
            }
            throw new GoogleException('Falta el permiso de Google Calendar. Pulsa «Conectar Google Calendar» y acéptalo.', 403);
        }
        if (! $r->successful()) {
            throw new GoogleException("Google Calendar no pudo $que: ".($r->json('error.message') ?? $r->status()));
        }

        return $r->json() ?? [];
    }

    /** Eventos entre dos fechas, ya normalizados (hora local de Colombia). */
    public function eventos(CarbonInterface $desde, CarbonInterface $hasta, int $max = 250): array
    {
        $j = $this->ok($this->http()->get(self::API.'/events', [
            'timeMin' => $desde->copy()->utc()->toIso8601ZuluString(),
            'timeMax' => $hasta->copy()->utc()->toIso8601ZuluString(),
            'singleEvents' => 'true', 'orderBy' => 'startTime', 'maxResults' => min(2500, $max),
            'timeZone' => self::ZONA,
        ]), 'leer tu agenda');

        $out = [];
        foreach ($j['items'] ?? [] as $e) {
            if (($e['status'] ?? '') === 'cancelled') {
                continue;
            }
            // Si la persona rechazó la invitación, no se muestra.
            $yo = collect($e['attendees'] ?? [])->firstWhere('self', true);
            if (($yo['responseStatus'] ?? '') === 'declined') {
                continue;
            }
            $todoElDia = isset($e['start']['date']);
            $ini = $todoElDia ? Carbon::parse($e['start']['date'], self::ZONA) : Carbon::parse($e['start']['dateTime'] ?? 'now')->setTimezone(self::ZONA);
            $fin = $todoElDia ? Carbon::parse($e['end']['date'] ?? $e['start']['date'], self::ZONA)->subDay() : Carbon::parse($e['end']['dateTime'] ?? $e['start']['dateTime'])->setTimezone(self::ZONA);
            $out[] = [
                'id' => $e['id'],
                'titulo' => Str::limit((string) ($e['summary'] ?? '(Sin título)'), 200),
                'fecha' => $ini->toDateString(),
                'fechaFin' => $fin->toDateString(),
                'hora' => $todoElDia ? null : $ini->format('H:i'),
                'horaFin' => $todoElDia ? null : $fin->format('H:i'),
                'inicio' => $todoElDia ? $ini->toDateString() : $ini->toIso8601String(),
                'todoElDia' => $todoElDia,
                'lugar' => Str::limit((string) ($e['location'] ?? ''), 200),
                'enlace' => $e['htmlLink'] ?? null,
                'reunion' => $e['hangoutLink'] ?? (collect($e['conferenceData']['entryPoints'] ?? [])->firstWhere('entryPointType', 'video')['uri'] ?? null),
                'asistentes' => count($e['attendees'] ?? []),
                'creadoPorAsistente' => (bool) ($e['extendedProperties']['private']['ecogestion'] ?? false),
            ];
        }

        return $out;
    }

    /** Crea un evento (con hora = 30 min por defecto; sin hora = todo el día). */
    public function crear(string $titulo, string $descripcion, string $fecha, ?string $hora = null, int $minutos = 30): array
    {
        $cuerpo = [
            'summary' => Str::limit($titulo, 250, ''),
            'description' => Str::limit($descripcion, 6000, ''),
            'extendedProperties' => ['private' => ['ecogestion' => '1']],
            'reminders' => ['useDefault' => true],
        ];
        if ($hora) {
            $ini = Carbon::parse("$fecha $hora", self::ZONA);
            $cuerpo['start'] = ['dateTime' => $ini->toIso8601String(), 'timeZone' => self::ZONA];
            $cuerpo['end'] = ['dateTime' => $ini->copy()->addMinutes(max(5, min(600, $minutos)))->toIso8601String(), 'timeZone' => self::ZONA];
        } else {
            $cuerpo['start'] = ['date' => Carbon::parse($fecha)->toDateString()];
            $cuerpo['end'] = ['date' => Carbon::parse($fecha)->addDay()->toDateString()];
        }
        $e = $this->ok($this->http()->post(self::API.'/events', $cuerpo), 'crear el evento');

        return ['id' => $e['id'] ?? null, 'enlace' => $e['htmlLink'] ?? null];
    }
}
