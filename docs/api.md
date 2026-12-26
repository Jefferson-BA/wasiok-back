# API de Wasiok para el frontend

El contrato completo está en [OpenAPI 3.1](openapi.json). Puedes importarlo en Swagger Editor o Postman. Las rutas de aplicación comienzan en /api/v1 y la ruta de cookies de Sanctum es /sanctum/csrf-cookie.

Con Laravel en ejecución y `APP_ENV=local`, abre [Swagger UI](http://127.0.0.1:8000/docs) para explorar y probar los endpoints. La interfaz lee el contrato desde `/docs/openapi.json` y descarga sus recursos desde jsDelivr.

Para probar rutas con sesión, usa en Swagger el mismo nombre de host que usaste al iniciar sesión en Wasiok y selecciona el servidor de mismo origen (`/`). Para las escrituras, ejecuta primero `GET /sanctum/csrf-cookie` y usa el valor decodificado de la cookie `XSRF-TOKEN` en el campo `X-XSRF-TOKEN`.

## Conexión local y sesión

Levanta Laravel con composer run dev en wasiokBackend. Para trabajar desde Vite, agrega al proxy existente las rutas /sanctum y /email/verify, además de /api. Apúntalas a http://127.0.0.1:8000 y conserva el host original cuando reenvíes un enlace firmado. Usa un solo host de navegador durante el flujo, por ejemplo http://localhost:5173. Los valores de desarrollo están en SANCTUM_STATEFUL_DOMAINS.

1. Llama a `GET /sanctum/csrf-cookie` con credentials: 'include'.
2. Para cada POST, PUT, PATCH o DELETE envía Accept: application/json y X-XSRF-TOKEN con el valor decodificado de la cookie XSRF-TOKEN. Incluye las cookies. Para JSON usa Content-Type: application/json. Con FormData deja que el navegador genere el encabezado multipart.
3. Llama a `POST /api/v1/auth/login` con email y password. Si two_factor llega en true, envía code o recovery_code a /api/v1/auth/two-factor-challenge.
4. Consulta `GET /api/v1/auth/me` para obtener el rol, permisos, estado del correo principal y subtipo universitario. El registro acepta role igual a propietario o inquilino.
5. Si llega 419, vuelve a obtener la cookie antes de reintentar. Si llega 401, solicita inicio de sesión. En respuestas 204 no intentes leer JSON.

Para recuperar la contraseña, llama a `POST /api/v1/auth/forgot-password`. El correo lleva a /reset-password/{token}?email=…; al implementar la pantalla de React, úsalo para enviar token, email, password y password_confirmation a `POST /api/v1/auth/reset-password`. Fortify conserva su enlace firmado de correo principal en /email/verify/{id}/{hash}. La confirmación universitaria tiene su propia ruta firmada en /api/v1 y debe abrirse con la sesión del inquilino que solicitó el enlace.

## Rutas por flujo

Todas las rutas de la tabla son relativas a /api/v1.

| Flujo | Rutas principales |
|---|---|
| Catálogo público | `GET /listings`, `GET /listings/{listing}`, `GET /services`, `GET /plans`. Filtra por q, city, district, min_rent_cents, max_rent_cents y services[]. |
| Favoritos y contacto | `GET /favorites`, PUT o `DELETE /favorites/{listing}`, `POST /listings/{listing}/contact`. Ambos subtipos de inquilino pueden contactar. Abre la URL devuelta tras el clic explícito; cada POST exitoso cuenta como un intento. |
| Inmuebles y documentación | /owner/properties, `POST /owner/properties/{property}/rooms` y GET o `POST /owner/identity-documents` o /owner/properties/{property}/documents. Envía el archivo en file y, para recibos, kind igual a electricity o water. |
| Anuncios | /owner/listings y las acciones publish, renew, pause y rent. Para fotos usa /owner/listings/{listing}/photos. Un anuncio de borrador o pausado conserva su registro. |
| Monetización | `POST /owner/checkout`, `GET /owner/purchases/{purchase}`, `POST /owner/purchases/{purchase}/confirm-test`, `GET /owner/benefits`, `PUT /owner/featured` y `PUT /owner/listings/retention`. |
| Reportes y moderación | `POST /listings/{listing}/reports`, `GET /reports` y las rutas /admin/reports, /admin/documents, moderación y suspensión. La autorización del administrador depende del permiso asignado. |
| Notificaciones | `GET /notifications`, `GET /notifications/unread-count`, `PATCH /notifications/{notification}/read` y `PATCH /notifications/read-all`. |

Las colecciones paginadas contienen data, links y meta. Cada objeto individual se devuelve en data, salvo las respuestas de autenticación de Fortify. Los errores de validación usan message y errors; los errores de negocio usan message y code.

En la cola de verificación, `GET /api/v1/admin/documents/identity` devuelve los DNI pendientes y `GET /api/v1/admin/documents/property` devuelve los recibos pendientes. Cada documento incluye `owner: { id, name }`. El `id` corresponde a la cuenta en `users` en las dos rutas. El panel agrupa por ese valor y ordena a los propietarios por la fecha `created_at` de su último envío pendiente. Ambas rutas requieren la autorización `documents.review`.

El superadmin puede listar y crear administradores en /admin/users, enviarles el enlace de configuración en /admin/users/{user}/invite y editar los dominios permitidos en /admin/university-domains/{domain}. El administrador invitado configura su propia contraseña con el flujo de recuperación y luego verifica su correo principal.

Para **Gestión de usuarios**, usa `GET /api/v1/admin/users?scope=all` con `search`, `role`, `page` y `per_page` opcionales. El directorio incluye los cuatro roles. La consulta sin `scope` sigue sirviendo para listar administradores.

El switch usa `PATCH /api/v1/admin/users/{user}/role`. Envía `{"is_admin":true}` para asignar acceso o `{"is_admin":false}` para retirarlo. Cada fila del directorio incluye `previous_role_code`. Si la cuenta es administradora y ese valor está vacío, el superadmin debe elegir `fallback_role` entre `inquilino` y `propietario`. El servidor devuelve la fila actualizada en `data`, limpia los permisos administrativos al retirar el acceso y responde `403 SUPERADMIN_ROLE_PROTECTED` si se intenta modificar a un superadmin.

~~~json
{
  "code": "PUBLICATION_LIMIT_REACHED",
  "message": "Alcanzaste el cupo de publicaciones activas."
}
~~~

Si publicas por encima del cupo, conserva el borrador y ofrece la ampliación antes del checkout. Si faltan documentos, muestra el mensaje de DOCUMENTS_REQUIRED. El equipo de moderación puede levantar una pausa con `DELETE /admin/listings/{listing}/moderate`. La publicación vuelve a depender de la confirmación del propietario y los controles de cupo y documentos. El catálogo aplica primero los filtros y después prioriza destacados vigentes. Etiqueta featured: true como «Destacado» y usa verified: true para el sello.

## Checkout y automatización

Envía al checkout plan_code, quantity e idempotency_key, un UUID generado por el frontend. Conserva ese UUID en los reintentos de la misma compra. El servidor calcula amount_cents en PEN y devuelve contracted_terms para que los muestres antes de confirmar. No envíes montos ni datos de tarjeta.

En local puedes configurar WASIOK_PAYMENT_DRIVER=local para activar confirm-test. Este endpoint valida la sesión y que la compra pertenezca al usuario. Una repetición devuelve el mismo pago confirmado. Los cobros reales permanecen deshabilitados y un entorno distinto de local o testing rechaza confirm-test.

Ejecuta php artisan queue:work y php artisan schedule:work en terminales separadas cuando quieras procesar avisos y vencimientos localmente. El trabajo de mantenimiento registra avisos de vigencia, vence anuncios y pausa los excedentes cuando cae el cupo. La selección de retención prioriza los anuncios elegidos; para completar los lugares restantes conserva los más antiguos. Activa un transporte de correo real cuando corresponda, porque el mailer log local escribe en disco.

Los recibos y el DNI se descargan únicamente en /documents/{scope}/{id}/download, con sesión y autorización. Las descargas administrativas quedan en auditoría. La API admite documentos de hasta 8 MB y fotos de hasta 6 MB. Para alcanzar esos límites, el servidor PHP debe permitir ese tamaño de carga más el margen del formulario multipart.
