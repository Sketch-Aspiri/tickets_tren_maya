<?php

declare(strict_types=1);

namespace App\Services\Ecosystem;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cliente de Temayin IA. Pregunta de servidor a servidor, firmado con el secreto propio de Tickets; Temayin usa la clave
 * de IA que la propia persona guardó allá. Nunca registra la pregunta, la respuesta ni secretos.
 */
final class TemayinClient
{
    public function __construct(private readonly BridgeSignature $signature) {}

    public function active(): bool
    {
        return $this->signature->temayinConfigured();
    }

    /**
     * @param  list<array{role: string, content: string}>  $history
     * @return array{status: int, data: array<string, mixed>}  status 0 = Temayin no respondió.
     */
    public function ask(User $user, string $question, array $history = []): array
    {
        if (! $this->active()) {
            return ['status' => 0, 'data' => []];
        }

        if (blank($user->portal_user_id)) {
            return ['status' => 404, 'data' => ['codigo' => 'sin_cuenta']];
        }

        try {
            $json = json_encode(['portal_user_id' => $user->portal_user_id, 'pregunta' => $question, 'historial' => $history], JSON_THROW_ON_ERROR);

            $response = Http::acceptJson()
                ->timeout((int) config('ecosistema.temayin.timeout', 70))
                ->connectTimeout(5)
                ->withoutRedirecting()
                ->withHeaders($this->signature->temayinHeaders('POST', '/interno/chat', $json))
                ->withBody($json, 'application/json')
                ->post(config('ecosistema.temayin.puente_url').'/interno/chat');
        } catch (Throwable $e) {
            Log::warning('Temayin IA no disponible.', ['error' => $e::class]);

            return ['status' => 0, 'data' => []];
        }

        return ['status' => $response->status(), 'data' => is_array($response->json()) ? $response->json() : []];
    }
}
