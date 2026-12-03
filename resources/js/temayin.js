// Asistente Temayin: preguntas frecuentes precargadas (sin servidor). Compatible con el build CSP de Alpine:
// la vista solo referencia nombres y los textos viajan en `data-*` (JSON plano), nunca como expresiones.
// Solo enlaces https (la respuesta del servidor es dato no confiable: nunca javascript: ni otros esquemas).
function enlaceSeguro(url) {
    return typeof url === 'string' && /^https:\/\//i.test(url) ? url : '';
}

function crearEnlace(url, texto, clases) {
    const a = document.createElement('a');
    a.href = url;
    a.target = '_blank';
    a.rel = 'noopener noreferrer';
    a.className = clases;
    a.textContent = texto;
    return a;
}

export function registerTemayin(Alpine) {
    Alpine.data('temayin', () => ({
        open: false,
        activeId: '',
        faqs: {},
        // Conversación con Temayin IA (solo si el servidor la ofrece en data-chat-url). Vive en el navegador: no se guarda.
        chatUrl: '',
        configurarUrl: '',
        mensajes: [],
        pregunta: '',
        cargando: false,

        init() {
            this.chatUrl = this.$el.dataset.chatUrl ?? '';
            this.configurarUrl = this.$el.dataset.configurarUrl ?? '';

            try {
                this.bubbleDismissed = window.sessionStorage.getItem('temayin-bubble-dismissed') === '1';
            } catch {
                this.bubbleDismissed = false;
            }

            try {
                this.faqs = JSON.parse(this.$el.dataset.faqs ?? '{}');
            } catch {
                this.faqs = {};
            }
        },

        get hasActive() {
            return this.activeId !== '' && this.activeId in this.faqs;
        },

        get hasNoActive() {
            return !this.hasActive && this.mensajes.length === 0;
        },

        get hasChat() {
            return this.chatUrl !== '';
        },

        get hasMensajes() {
            return this.mensajes.length > 0;
        },

        nuevaConversacion() {
            this.limpiarMensajes();
            this.$nextTick(() => this.$refs.panel.focus());
        },

        agregar(rol, texto, extra = {}) {
            this.mensajes.push({ rol, texto });

            const caja = this.$refs.mensajes;
            if (caja) {
                const bloque = document.createElement('div');
                bloque.className = 'space-y-1';

                const p = document.createElement('p');
                p.className = rol === 'user'
                    ? 'ml-auto max-w-[90%] rounded-lg bg-brand-green px-3 py-2 text-white'
                    : 'max-w-[95%] whitespace-pre-line rounded-lg bg-brand-mist px-3 py-2 text-gray-800';
                p.textContent = texto;
                bloque.appendChild(p);

                for (const f of extra.fuentes ?? []) {
                    if (typeof f?.titulo !== 'string') continue;
                    const fila = document.createElement('p');
                    fila.className = 'px-1 text-xs text-gray-600';
                    fila.append('Fuente: ');
                    const url = enlaceSeguro(f.url);
                    if (url) {
                        fila.appendChild(crearEnlace(url, f.titulo, 'font-semibold text-brand-teal hover:underline'));
                    } else {
                        fila.append(f.titulo);
                    }
                    bloque.appendChild(fila);
                }

                const configurar = enlaceSeguro(extra.configurar);
                if (configurar) {
                    bloque.appendChild(crearEnlace(configurar, 'Configurar mi IA →', 'inline-flex min-h-[44px] items-center gap-1 font-semibold text-brand-teal hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-teal'));
                }

                caja.appendChild(bloque);
            }

            this.$nextTick(() => {
                const lista = this.$refs.lista;
                if (lista) lista.scrollTop = lista.scrollHeight;
            });
        },

        limpiarMensajes() {
            this.mensajes = [];
            this.$refs.mensajes?.replaceChildren();
        },

        async enviar() {
            const texto = this.pregunta.trim();
            if (texto === '' || this.cargando || !this.hasChat) return;

            // Historial previo (solo texto de la conversación en pantalla); el servidor lo recorta y lo valida.
            const historial = this.mensajes
                .filter((m) => m.rol === 'user' || m.rol === 'assistant')
                .slice(-6)
                .map((m) => ({ role: m.rol, content: m.texto }));

            this.agregar('user', texto);
            this.pregunta = '';
            this.cargando = true;

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
                const r = await fetch(this.chatUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ pregunta: texto, historial }),
                });
                const d = await r.json().catch(() => ({}));

                if (r.ok && typeof d.respuesta === 'string') {
                    this.agregar('assistant', d.respuesta || 'No recibí respuesta del proveedor.', { fuentes: Array.isArray(d.fuentes) ? d.fuentes : [] });
                } else {
                    // Sin clave, sin cuenta, tope diario o Temayin caído: se explica y quedan las preguntas frecuentes.
                    const sinClave = d.codigo === 'sin_clave' || d.codigo === 'sin_cuenta' || d.codigo === 'clave_invalida';
                    this.agregar('error', d.mensaje || 'No se pudo responder. Intenta de nuevo.', { configurar: sinClave ? (d.configurar ?? this.configurarUrl) : '' });
                }
            } catch {
                this.agregar('error', 'No se pudo conectar. Revisa tu conexión o usa las preguntas frecuentes.');
            } finally {
                this.cargando = false;
            }
        },

        get activeQuestion() {
            return this.hasActive ? this.faqs[this.activeId].q : '';
        },

        get activeAnswer() {
            return this.hasActive ? this.faqs[this.activeId].a : '';
        },

        // Burbuja "recuerda crear un ticket a Soporte": visible mientras el panel está cerrado, hasta que se descarta
        // (se recuerda en la sesión del navegador; si sessionStorage no está disponible, solo dura en esta página).
        bubbleDismissed: false,

        get showBubble() {
            return !this.open && !this.bubbleDismissed;
        },

        dismissBubble() {
            this.bubbleDismissed = true;

            try {
                window.sessionStorage.setItem('temayin-bubble-dismissed', '1');
            } catch {
                // Almacenamiento bloqueado: basta con ocultarla en esta página.
            }
        },

        get toggleExpanded() {
            return this.open ? 'true' : 'false';
        },

        toggle() {
            if (this.open) {
                this.close();
                return;
            }

            this.open = true;
            this.$nextTick(() => this.$refs.panel.focus());
        },

        close() {
            if (!this.open) {
                return;
            }

            this.open = false;
            this.activeId = '';
            // La conversación no se guarda: al cerrar el panel se descarta.
            this.limpiarMensajes();
            this.$nextTick(() => this.$refs.toggle.focus());
        },

        ask(event) {
            this.activeId = event.currentTarget.dataset.id ?? '';
            this.$nextTick(() => this.$refs.panel.focus());
        },

        back() {
            this.activeId = '';
            this.$nextTick(() => this.$refs.panel.focus());
        },
    }));
}
