# Tickets y Actividades — Tren Maya

Sistema de tickets, actividades, correo entrante y seguimiento de la Zona
Oriente. Forma parte del Sistema de Gestión Territorial junto con el Portal y el
Dashboard.

## Documentación

| Tema | Archivo |
|---|---|
| Producto, reglas y decisiones (guía principal) | [`CLAUDE.md`](CLAUDE.md) |
| Manual de usuario | [`docs/MANUAL_USUARIO.md`](docs/MANUAL_USUARIO.md) |
| Integración entre los tres sistemas | [`docs/ECOSISTEMA.md`](docs/ECOSISTEMA.md) |
| Herramientas de IA para desarrollar | [`docs/AI_TOOLS.md`](docs/AI_TOOLS.md) |
| Multi-coordinación: diseño y despliegue | [`docs/PLAN_MULTI_COORDINACION.md`](docs/PLAN_MULTI_COORDINACION.md), [`docs/DESPLIEGUE_MULTI_COORDINACION.md`](docs/DESPLIEGUE_MULTI_COORDINACION.md) |

## Arranque local

Requiere PHP 8.3+, Composer, Node y MySQL 8.

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm run build && php artisan serve
php artisan test
```

> Repositorio público: no subas datos personales, archivos reales ni secretos.
