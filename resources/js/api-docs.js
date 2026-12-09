import SwaggerUI from 'swagger-ui-dist/swagger-ui-es-bundle.js';
import 'swagger-ui-dist/swagger-ui.css';

// Loaded only on the API documentation page (resources/views/admin/api-docs.blade.php).
const container = document.getElementById('swagger-ui');

if (container) {
    SwaggerUI({
        domNode: container,
        url: container.dataset.specUrl,
        deepLinking: true,
        // Keep the bearer token entered under "Authorize" when the page is reloaded.
        persistAuthorization: true,
        docExpansion: 'list',
        defaultModelsExpandDepth: 0,
    });
}
