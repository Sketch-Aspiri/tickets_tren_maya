<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsActivityScenario;
use Tests\DatabaseTestCase;

/** Widget de Temayin con Temayin IA: llamada firmada servidor a servidor, errores que vuelven a las preguntas frecuentes. */
class TemayinChatTest extends DatabaseTestCase
{
    use BuildsActivityScenario;

    private const SECRETO = 'secreto-tickets-a-temayin-de-prueba-0123456789ab';

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildScenario();
        config(['ecosistema.temayin.secreto' => self::SECRETO, 'ecosistema.temayin.puente_url' => 'https://temayin.test', 'ecosistema.temayin.url' => 'https://temayin.test']);
        $this->empA1->forceFill(['portal_user_id' => (string) Str::uuid()])->save();
    }

    public function test_el_widget_muestra_el_campo_solo_con_el_puente_configurado(): void
    {
        $this->signIn($this->empA1)->get('/dashboard')->assertOk()
            ->assertSee('data-chat-url="'.route('temayin.chat').'"', false)->assertSee('temayin-pregunta', false);

        config(['ecosistema.temayin.secreto' => null]);
        $this->get('/dashboard')->assertOk()->assertDontSee('data-chat-url', false)->assertDontSee('temayin-pregunta', false);
    }

    public function test_la_pregunta_viaja_firmada_con_el_id_del_portal_y_devuelve_respuesta_y_fuentes(): void
    {
        Http::fake(['temayin.test/interno/chat' => Http::response([
            'respuesta' => 'Así se hace', 'fuentes' => [['titulo' => 'Actividades', 'enlace' => '/tutoriales/tickets-actividades'], ['titulo' => 'Malo', 'enlace' => 'https://evil.test/x']],
        ])]);

        $r = $this->signIn($this->empA1)->postJson(route('temayin.chat'), ['pregunta' => '¿Cómo creo una actividad?', 'historial' => [['role' => 'user', 'content' => 'hola']]])->assertOk();

        $r->assertJsonPath('respuesta', 'Así se hace')->assertJsonPath('fuentes.0.titulo', 'Actividades')->assertJsonPath('fuentes.1.url', null);
        $this->assertStringEndsWith('/tutoriales/tickets-actividades', $r->json('fuentes.0.url'));

        Http::assertSent(function (Request $q): bool {
            $esperada = hash_hmac('sha256', implode("\n", [
                'POST', '/interno/chat', '', 'tickets', $q->header('X-Puente-Fecha')[0], $q->header('X-Puente-Nonce')[0], hash('sha256', $q->body()),
            ]), self::SECRETO);

            return $q->header('X-Puente-Sistema')[0] === 'tickets' && hash_equals($esperada, $q->header('X-Puente-Firma')[0])
                && $q['portal_user_id'] === $this->empA1->fresh()->portal_user_id && $q['pregunta'] === '¿Cómo creo una actividad?';
        });
    }

    public function test_errores_de_temayin_se_traducen_y_ofrecen_configurar(): void
    {
        Http::fake(['temayin.test/*' => Http::sequence()
            ->push(['codigo' => 'sin_clave', 'mensaje' => 'x'], 409)
            ->push(['codigo' => 'limite_diario', 'mensaje' => 'Llegaste al límite de preguntas de hoy.'], 429)]);
        $this->signIn($this->empA1);

        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(409)->assertJsonPath('codigo', 'sin_clave')
            ->assertJsonPath('configurar', 'https://temayin.test/mi-ia');
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(429)->assertJsonPath('codigo', 'limite_diario');
    }

    public function test_temayin_caido_o_respuesta_rara_vuelve_a_las_preguntas_frecuentes(): void
    {
        Http::fake(['temayin.test/*' => Http::sequence()
            ->push('<html>boom detalle interno</html>', 500)
            ->pushFailedConnection('caído')]);
        $this->signIn($this->empA1);

        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(503)->assertJsonPath('codigo', 'no_disponible')->assertDontSee('boom');
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(503);
    }

    public function test_invitado_cuenta_sin_portal_validacion_y_sin_secreto(): void
    {
        Http::fake();
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertUnauthorized();

        $this->signIn($this->empA2);
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(404)->assertJsonPath('codigo', 'sin_cuenta');
        Http::assertNothingSent();

        $this->signIn($this->empA1);
        $this->postJson(route('temayin.chat'), ['pregunta' => ''])->assertStatus(422);
        $this->postJson(route('temayin.chat'), ['pregunta' => str_repeat('a', 1600)])->assertStatus(422);

        config(['ecosistema.temayin.secreto' => null]);
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(503)->assertJsonPath('codigo', 'no_disponible');
    }

    public function test_limite_por_minuto(): void
    {
        config(['ecosistema.temayin.limite_por_minuto' => 2]);
        Http::fake(['temayin.test/*' => Http::response(['respuesta' => 'ok', 'fuentes' => []])]);
        $this->signIn($this->empA1);

        $this->postJson(route('temayin.chat'), ['pregunta' => 'a'])->assertOk();
        $this->postJson(route('temayin.chat'), ['pregunta' => 'b'])->assertOk();
        $this->postJson(route('temayin.chat'), ['pregunta' => 'c'])->assertStatus(429);
    }
}
