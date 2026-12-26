# Wasiok Backend · Cambios y arquitectura

Wasiok implementa un **monolito modular ligero con capas**. Una aplicación Laravel atiende la API JSON y usa MySQL mediante Eloquent. Las rutas, los controladores y las validaciones se agrupan por función. El proyecto React consume la API descrita en el [contrato OpenAPI](openapi.json).

Una petición entra por `routes/api.php`. El middleware comprueba la sesión y los permisos generales, un Form Request valida la entrada y una Policy comprueba el acceso al recurso cuando corresponde. El controlador llama al servicio si hay una regla de negocio y devuelve la respuesta mediante un API Resource cuando necesita transformar un modelo.

```text
React → rutas /api/v1 → middleware → Form Request / Policy → controlador
                                                            ↓
                                                 servicio → Eloquent → MySQL
                                                            ↓
                                                     API Resource → JSON
```

## Rutas y controladores

`routes/api.php` conserva el prefijo `/api/v1` y carga los archivos de `routes/v1/`. Esos archivos conservan los nombres de ruta, métodos HTTP y controles de autenticación y permisos que usa el frontend.

| Archivo en `routes/v1/` | Controladores en `app/Http/Controllers/Api/` | Responsabilidad |
|---|---|---|
| `auth.php` | `Accounts/AccountController.php`, `PasswordRecoveryController.php`, `UniversityVerificationController.php` | Consulta la cuenta, solicita el restablecimiento de contraseña y confirma el correo universitario. El acceso y el registro reutilizan Fortify y Sanctum. |
| `administration.php` | `Accounts/AdministratorController.php`, `AccountSuspensionController.php`, `UniversityDomainController.php` | Gestiona administradores e invitaciones, suspende cuentas y mantiene los dominios universitarios permitidos. |
| `catalog.php` | `Listings/CatalogController.php`, `ListingPhotoController.php`, `Billing/PlanController.php` | Expone el catálogo público, los filtros, las fotos visibles y los planes disponibles. |
| `listings.php` | `Listings/OwnerListingController.php`, `ListingPublicationController.php`, `ListingRetentionController.php`, `ListingModerationController.php`, `ListingPhotoController.php`, `OwnerContactController.php` | Gestiona borradores, cambios de estado, prioridades de retención, moderación, fotos y el WhatsApp del propietario. |
| `tenant.php` | `Listings/FavoriteController.php`, `ListingContactController.php` | Guarda favoritos y registra un intento de contacto antes de entregar el enlace de WhatsApp. |
| `properties.php` | `Properties/PropertyController.php`, `RoomController.php` | Gestiona inmuebles y registra sus cuartos. `PropertyPolicy` limita las operaciones al propietario. |
| `documents.php` | `Documents/DocumentController.php`, `DocumentDownloadController.php`, `DocumentReviewController.php` | Separa envíos de documentos, descargas privadas y revisiones administrativas. |
| `billing.php` | `Billing/PlanController.php`, `PurchaseController.php`, `BenefitController.php`, `FeaturedListingController.php` | Gestiona planes, compras, pagos de prueba, cupos y destacados. `PurchasePolicy` comprueba a quién pertenece la compra. |
| `reports.php` | `Reports/ReportController.php`, `ReportModerationController.php` | Separa la recepción y consulta de reportes propios de la revisión administrativa. |
| `notifications.php` | `Notifications/NotificationController.php` | Lista solo las notificaciones del usuario, cuenta las pendientes y marca su lectura. |

Los archivos sin prefijo de carpeta dentro de una celda están en la misma carpeta que el primer controlador de esa fila.

## Servicios y archivos existentes

| Carpeta | Archivos y conexión |
|---|---|
| `app/Services/Accounts/` | `UniversityVerification.php` comprueba el dominio permitido y coordina el enlace firmado que envía `VerifyUniversityEmail.php`. |
| `app/Services/Documents/` | `DocumentSubmission.php` guarda archivos en el disco privado y registra su versión. `DocumentReview.php` decide la revisión, pausa anuncios si se revoca un documento y delega el aviso. |
| `app/Services/Listings/` | `ListingCatalog.php` consulta los anuncios visibles. `ListingEditor.php` guarda borradores y servicios. `ListingPublication.php` controla los cambios de estado y consulta `PublicationQuota.php` para verificar el cupo. `ListingMaintenance.php` procesa avisos y vencimientos. `ListingContact.php` comprueba la disponibilidad y registra el clic. |
| `app/Services/Billing/` | `Checkout.php` guarda el precio y los términos de la compra. `PaymentSettlement.php` confirma el pago y concede beneficios en una transacción. `FeaturedPlacement.php` asigna el beneficio de destacado a un anuncio activo. |
| `app/Services/Payments/` | `PaymentGateway.php`, `PaymentConfirmation.php` y `LocalPaymentGateway.php` conectan la confirmación de pagos con el adaptador de prueba existente. |
| `app/Models/` | Se mantienen los modelos Eloquent y sus relaciones. `Listing.php` centraliza la consulta de anuncios por propietario. `AuditLog.php` centraliza el registro que comparten las revisiones, descargas, moderación y aprovisionamiento. |
| `app/Jobs/` y `app/Notifications/` | `MaintainListings.php` llama a `ListingMaintenance.php` desde la cola. `WasiokEvent.php` convierte los eventos del negocio en avisos de aplicación y correo. `routes/console.php` conserva la programación del trabajo. |

Las validaciones de `app/Http/Requests/Api/` ahora tienen subcarpetas por función:

- `Accounts/PasswordRecoveryRequest.php`, `UniversityEmailRequest.php` y los formularios de administradores validan la cuenta y su acceso.
- `Billing/CheckoutRequest.php`, `FeaturedRequest.php` y `PlanUpdateRequest.php` validan compras, destacados y planes.
- `Documents/DocumentUploadRequest.php` y `DocumentReviewRequest.php` validan archivos, decisiones y motivos.
- `Listings/ListingSearchRequest.php`, `ListingWriteRequest.php`, `ListingPhotoRequest.php`, `RetentionRequest.php`, `ModerationRequest.php` y `ContactSettingsRequest.php` validan búsquedas y acciones sobre anuncios.
- `Properties/PropertyRequest.php` y `RoomRequest.php` validan inmuebles y cuartos.
- `Reports/ReportRequest.php` y `ReportReviewRequest.php` validan reportes y su resolución.
- `Notifications/NotificationQueryRequest.php` valida el filtro de lectura y la paginación.

`app/Http/Resources/` mantiene las respuestas públicas y privadas de anuncios, documentos, inmuebles, compras, administradores, reportes y notificaciones. Las autorizaciones existentes siguen en `app/Policies/`, el middleware en `app/Http/Middleware/` y los permisos administrativos en `AppServiceProvider.php`.

## Qué se reorganizó

- Se dividieron los controladores generales `AccountController`, `AdministrationController` y `CommerceController` en archivos de alcance más pequeño. También se separaron contacto, publicación, retención, descargas y revisión de sus controladores originales.
- Se sustituyeron los servicios generales `Documents` y `ListingLifecycle` por servicios que atienden cada operación. La creación de compras, la confirmación de pagos y la asignación de destacados tienen servicios distintos.
- El esquema y las migraciones se conservan. Las **68 operaciones de `/api/v1`** mantienen los métodos, URL y permisos anteriores. La [guía para React](api.md) y el [contrato OpenAPI](openapi.json) siguen describiendo los mismos endpoints.
- `composer ci:check` pasó sin errores de formato ni de análisis estático. PHPUnit ejecutó **52 pruebas con 195 aserciones**.
