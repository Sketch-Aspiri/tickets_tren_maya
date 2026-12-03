@php
    $user = auth()->user();
    $audiences = array_filter([
        'all' => true,
        'manage' => $user?->can('viewAny', \App\Models\Activity::class),
        'admin' => $user?->can('viewAny', \App\Models\User::class),
    ]);
    $faqs = collect(__('assistant.faqs'))
        ->filter(fn ($faq) => isset($audiences[$faq['audience']]))
        ->map(fn ($faq) => ['q' => $faq['q'], 'a' => $faq['a']]);
    $offset = request()->routeIs('chat.*') ? 'bottom-24 sm:bottom-4' : 'bottom-4';
    // El campo de texto solo aparece si el puente con Temayin IA está configurado (si no, solo preguntas frecuentes).
    $chat = $user && app(\App\Services\Ecosystem\TemayinClient::class)->active();
@endphp

@if ($user && $faqs->isNotEmpty())
    <div x-data="temayin" data-faqs="{{ $faqs->toJson() }}" @if ($chat) data-chat-url="{{ route('temayin.chat') }}" data-configurar-url="{{ config('ecosistema.temayin.url') }}/mi-ia" @endif class="fixed right-4 z-50 {{ $offset }}">
        <section x-ref="panel" x-show="open" x-cloak tabindex="-1" id="temayin-panel" role="dialog" aria-label="{{ __('assistant.name') }}"
                 x-on:keydown.escape.window="close"
                 class="mb-3 flex max-h-[70vh] w-[calc(100vw-2rem)] max-w-sm flex-col overflow-hidden rounded-xl border border-brand-green/10 bg-white shadow-xl focus:outline-none">
            <header class="flex items-center gap-3 bg-brand-green px-4 py-3 text-white">
                <img src="{{ asset('temayin-soporte.jpg') }}" alt="" width="40" height="40" class="h-10 w-10 shrink-0 rounded-full bg-white object-cover">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold">{{ __('assistant.name') }}</p>
                    <p class="text-xs text-white/80">{{ __('assistant.subtitle') }}</p>
                </div>
                <button type="button" x-on:click="close" aria-label="{{ __('assistant.close') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-md hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <x-icon name="close" class="h-5 w-5" />
                </button>
            </header>

            <div x-ref="lista" class="space-y-3 overflow-y-auto p-4 text-sm" aria-live="polite">
                <p class="rounded-lg bg-brand-mist px-3 py-2 text-gray-800">{{ __('assistant.greeting') }}</p>

                <div x-show="hasNoActive">
                    <h2 class="mb-2 text-[0.6875rem] font-semibold uppercase tracking-wide text-gray-500">{{ __('assistant.choose') }}</h2>
                    <ul class="space-y-2">
                        @foreach ($faqs as $id => $faq)
                            <li>
                                <button type="button" data-id="{{ $id }}" x-on:click="ask" class="w-full rounded-lg border border-brand-teal/30 px-3 py-2 text-left text-brand-green hover:bg-brand-mist focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-teal">{{ $faq['q'] }}</button>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <template x-for="m in mensajes">
                    <div class="space-y-1">
                        <p x-bind:class="m.clase" x-text="m.texto"></p>
                        <template x-for="f in m.fuentes">
                            <p class="px-1 text-xs text-gray-600">
                                {{ __('assistant.chat.source') }}
                                <a x-show="f.url" x-bind:href="f.url" target="_blank" rel="noopener" class="font-semibold text-brand-teal hover:underline" x-text="f.titulo"></a>
                                <span x-show="!f.url" x-text="f.titulo"></span>
                            </p>
                        </template>
                        <a x-show="m.configurar" x-bind:href="m.configurar" target="_blank" rel="noopener" class="inline-flex min-h-[44px] items-center gap-1 font-semibold text-brand-teal hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-teal">
                            {{ __('assistant.chat.configure') }} <span aria-hidden="true">→</span>
                        </a>
                    </div>
                </template>
                <p x-show="cargando" x-cloak class="max-w-[95%] rounded-lg bg-brand-mist px-3 py-2 text-gray-700" role="status">{{ __('assistant.chat.typing') }}</p>
                <button x-show="hasMensajes" x-cloak type="button" x-on:click="nuevaConversacion" class="flex items-center gap-1 rounded-md text-sm font-semibold text-brand-teal hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-teal">
                    {{ __('assistant.chat.faqs') }}
                </button>

                <div x-show="hasActive" x-cloak class="space-y-3">
                    <p class="ml-auto max-w-[90%] rounded-lg bg-brand-green px-3 py-2 text-white" x-text="activeQuestion"></p>
                    <p class="max-w-[95%] whitespace-pre-line rounded-lg bg-brand-mist px-3 py-2 text-gray-800" x-text="activeAnswer"></p>
                    <button type="button" x-on:click="back" class="inline-flex items-center gap-1 rounded-md text-sm font-semibold text-brand-teal hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-teal">
                        <x-icon name="arrow-uturn-left" class="h-4 w-4" />
                        {{ __('assistant.back') }}
                    </button>
                </div>
            </div>

            @if ($chat)
                <form x-on:submit.prevent="enviar" class="border-t border-brand-green/10 p-3">
                    <label for="temayin-pregunta" class="sr-only">{{ __('assistant.chat.label') }}</label>
                    <div class="flex items-end gap-2">
                        <textarea id="temayin-pregunta" x-model="pregunta" rows="2" maxlength="1500" placeholder="{{ __('assistant.chat.placeholder') }}"
                                  class="min-h-[44px] w-full flex-1 rounded-lg border-gray-500 text-sm shadow-sm focus:border-brand-teal focus:ring-2 focus:ring-brand-teal"></textarea>
                        <button type="submit" x-bind:disabled="cargando" class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-brand-green px-4 text-sm font-semibold text-white hover:bg-brand-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-teal focus-visible:ring-offset-2 disabled:opacity-50">{{ __('assistant.chat.send') }}</button>
                    </div>
                    <p class="mt-1 text-xs text-gray-600">{{ __('assistant.chat.privacy') }}</p>
                </form>
            @endif
        </section>

        {{-- Burbuja flotante: recuerda abrir un ticket a Soporte del sistema. Se cierra y no vuelve en la sesión. --}}
        @php $support = \App\Support\SupportDesk::coordination(); @endphp
        <div x-show="showBubble" x-cloak class="mb-2 flex justify-end">
            <div role="note" class="relative max-w-[16rem] rounded-xl border border-brand-teal/30 bg-white py-2 pe-8 ps-3 text-sm text-gray-800 shadow-lg">
                <p>{{ __('assistant.bubble.text') }}</p>
                <a href="{{ $support ? route('tickets.create', ['coordination_id' => $support->id]) : route('tickets.create') }}" class="mt-1 inline-flex min-h-[44px] items-center font-semibold text-brand-teal hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-teal">{{ __('assistant.bubble.action') }}</a>
                <button type="button" x-on:click="dismissBubble" aria-label="{{ __('assistant.bubble.dismiss') }}" class="absolute end-1 top-1 inline-flex h-8 w-8 items-center justify-center rounded-md text-gray-500 hover:bg-brand-mist focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-teal">
                    <x-icon name="close" class="h-4 w-4" />
                </button>
                <span class="absolute -bottom-1.5 end-6 h-3 w-3 rotate-45 border-b border-e border-brand-teal/30 bg-white" aria-hidden="true"></span>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="button" x-ref="toggle" x-on:click="toggle" x-bind:aria-expanded="toggleExpanded" aria-controls="temayin-panel" aria-label="{{ __('assistant.open') }}"
                    class="h-14 w-14 overflow-hidden rounded-full border-2 border-white bg-white shadow-lg transition hover:scale-105 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-teal focus-visible:ring-offset-2 motion-reduce:transition-none">
                <img src="{{ asset('temayin-soporte.jpg') }}" alt="{{ __('assistant.avatar_alt') }}" width="56" height="56" class="h-full w-full object-cover">
            </button>
        </div>
    </div>
@endif
