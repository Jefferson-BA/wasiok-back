<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Wasiok API · Swagger UI</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.36.0/swagger-ui.css"
            integrity="sha384-z/AtSaOHGn5MJ5auAHXUypohywlIWLBZo1jeGmhdpVIbCnFhxAH92cwdV41oyINc" crossorigin="anonymous">
    </head>
    <body>
        <main id="swagger-ui" data-spec="{{ route('docs.openapi', [], false) }}"></main>
        <script src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.36.0/swagger-ui-bundle.js"
            integrity="sha384-fUpRgC19yPykTqzdrUbdAg8NTiu16NEKf9U12J+IJWCg8/1mEI8f2+PEIz60Wyd+" crossorigin="anonymous"></script>
        <script>
            const container = document.getElementById('swagger-ui');

            if (typeof SwaggerUIBundle === 'function') {
                SwaggerUIBundle({
                    url: container.dataset.spec,
                    dom_id: '#swagger-ui',
                    deepLinking: true,
                    filter: true,
                    docExpansion: 'list',
                    withCredentials: true,
                    validatorUrl: null,
                });
            } else {
                container.textContent = 'No se pudo cargar Swagger UI. Consulta el contrato en /docs/openapi.json.';
            }
        </script>
    </body>
</html>
