# Sistema de Cuotas — Centro de Padres 2027

Aplicación Laravel 12 + Livewire 3 para controlar la cuota anual del Centro de Padres y la compra de libros escolares. La especificación está en `docs/ESPECIFICACION.md` y las decisiones de implementación en `docs/DECISIONES.md`.

> El README completo de instalación y operación se entrega en la fase 6.

## Arranque rápido (desarrollo)

```bash
bash docker/setup.sh          # o: make setup
```

- App: http://localhost:8080
- Mailpit: http://localhost:8025
- Tests: `docker compose exec app ./vendor/bin/pest`
- Primer administrador: `docker compose exec app php artisan cpp:crear-admin`
