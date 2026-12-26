# Wasiok Backend

Laravel 13, PHP, MySQL y Eloquent. Fortify gestiona las credenciales y Sanctum permite usar sesión y CSRF con el frontend propio.

## Base de datos y datos iniciales

Configura una base MySQL de desarrollo en `.env` y ejecuta `php artisan migrate --seed`. El catálogo se siembra por códigos únicos y preserva las ediciones posteriores. En el entorno `local` se agregan dos usuarios ficticios con contraseñas aleatorias y un anuncio en borrador. Las cuentas que ya existían al migrar reciben el rol `inquilino` y su perfil.

Para crear la cuenta inicial, ejecuta `php artisan wasiok:superadmin` en una terminal interactiva y verifica el correo de la cuenta mediante el flujo de Fortify. El comando solicita la contraseña en una entrada oculta y registra el aprovisionamiento en auditoría.

## Relaciones principales

| Área | Modelo de datos |
|---|---|
| Acceso | `roles` → `users` → `owner_profiles` o `tenant_profiles`. `permission_user` asigna permisos a cuentas y el perfil de inquilino vincula su confirmación universitaria con `university_domains`. |
| Alquiler | `owner_profiles` → `properties` → `rooms` → `listings`. Un cuarto mantiene su anuncio al cambiar de estado. Las fotos y servicios se relacionan con el anuncio. |
| Documentos | `owner_documents` versiona el DNI por propietario y `property_documents` versiona el recibo por inmueble. Cada envío tiene su estado, revisión y revocación. |
| Pagos | `plans` → `purchases` → `payments` y `owner_benefits`. Cada compra conserva el precio unitario en céntimos de PEN y los términos contratados. Un destacado enlaza un beneficio con un anuncio. Un sello permanente puede representarse con un beneficio sin fecha de vencimiento. |
| Actividad | `favorites`, `reports`, `whatsapp_clicks`, `notifications` y `audit_logs` registran interacciones y acciones administrativas. |

Los atributos de dirección exacta, WhatsApp y ruta documental se excluyen de la serialización de sus modelos. Los archivos de revisión deben guardarse en almacenamiento privado. El catálogo público deberá definir su propia lista de campos.

## API y frontend

La [guía de integración](docs/api.md) explica la autenticación, los flujos y las tareas programadas. El [contrato OpenAPI](docs/openapi.json) documenta los endpoints, permisos, formularios y respuestas de /api/v1. El adaptador de cobro funciona en modo de prueba local.

El [informe de arquitectura](docs/arquitectura-backend.md) muestra dónde viven las rutas, las validaciones y los servicios y cómo se conectan.
