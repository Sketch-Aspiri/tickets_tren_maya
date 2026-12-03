<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\TemayinQuestionRequest;
use App\Services\Ecosystem\TemayinClient;
use Illuminate\Http\JsonResponse;

/**
 * Puente del widget de Temayin hacia Temayin IA. El navegador solo habla con este servidor (CSP connect-src 'self').
 * Solo se devuelve lo que el widget necesita; el texto de la respuesta es dato no confiable (el widget lo pinta como texto).
 */
class TemayinChatController extends Controller
{
    private const MESSAGES = [
        'no_disponible' => 'Temayin IA no está disponible en este momento. Mientras tanto, usa las preguntas frecuentes.',
        'sin_clave' => 'Aún no configuras tu clave de IA. Agrégala en Temayin IA para poder preguntar.',
        'sin_cuenta' => 'Tu cuenta aún no tiene acceso a Temayin IA. Pídelo desde el portal.',
    ];

    public function __invoke(TemayinQuestionRequest $request, TemayinClient $temayin): JsonResponse
    {
        $r = $temayin->ask($request->user(), (string) $request->validated('pregunta'), (array) $request->validated('historial', []));
        $data = $r['data'];

        if ($r['status'] === 200 && is_string($data['respuesta'] ?? null)) {
            return response()->json(['respuesta' => $data['respuesta'], 'fuentes' => $this->sources((array) ($data['fuentes'] ?? []))]);
        }

        // 0 (sin respuesta), 401/500 o cualquier error inesperado: el widget vuelve a las preguntas frecuentes.
        $code = is_string($data['codigo'] ?? null) && in_array($r['status'], [404, 409, 422, 429], true) ? $data['codigo'] : 'no_disponible';
        $message = self::MESSAGES[$code] ?? (is_string($data['mensaje'] ?? null) ? mb_substr($data['mensaje'], 0, 300) : self::MESSAGES['no_disponible']);
        $status = in_array($r['status'], [409, 422, 429], true) ? $r['status'] : ($code === 'sin_cuenta' ? 404 : 503);

        return response()->json(['codigo' => $code, 'mensaje' => $message, 'configurar' => config('ecosistema.temayin.url').'/mi-ia'], $status);
    }

    /**
     * Solo título y un enlace a los tutoriales del portal (nunca una URL arbitraria de la respuesta).
     *
     * @param  array<int, mixed>  $sources
     * @return list<array{titulo: string, url: ?string}>
     */
    private function sources(array $sources): array
    {
        $out = [];
        foreach (array_slice($sources, 0, 3) as $s) {
            if (! is_array($s) || ! is_string($s['titulo'] ?? null)) {
                continue;
            }
            $link = $s['enlace'] ?? null;
            $url = is_string($link) && preg_match('#^/tutoriales/[a-z0-9-]+$#', $link)
                ? rtrim((string) config('ecosistema.portal_inicio'), '/').$link : null;
            $out[] = ['titulo' => mb_substr($s['titulo'], 0, 120), 'url' => $url];
        }

        return $out;
    }
}
