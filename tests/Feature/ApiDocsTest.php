<?php

use App\Models\User;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

const API_DOCS_SPEC_URL = '/admin/api-docs/openapi.json';

/**
 * Path templates are compared without parameter names ({datatype} and {id} are
 * the same shape) and without the server prefix Scramble puts in "servers".
 */
function normalizeApiPath(string $path): string
{
    $path = preg_replace('#^/?(api/)?#', '', $path);

    return '/'.preg_replace('/\{[^}]+\}/', '{}', $path);
}

describe('api documentation page', function () {
    it('requires a signed in user', function () {
        $this->get(route('api-docs.index'))->assertRedirect(route('login'));
    });

    it('shows Swagger UI pointing at the generated document', function () {
        $this->actingAs(adminUser())
            ->get(route('api-docs.index'))
            ->assertOk()
            ->assertViewIs('admin.api-docs')
            ->assertSee('id="swagger-ui"', false)
            ->assertSee('data-spec-url="'.url(API_DOCS_SPEC_URL).'"', false)
            ->assertSee(route('api-tokens.index'), false);
    });

    it('links to the page from the administration menu', function () {
        $this->actingAs(adminUser())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('api-docs.index'), false);
    });

    it('does not show the administration link to guests', function () {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee(route('api-docs.index'), false);
    });
});

describe('openapi document', function () {
    it('is not available to guests', function () {
        $this->getJson(API_DOCS_SPEC_URL)->assertForbidden();
    });

    it('is generated for signed in users', function () {
        $this->actingAs(User::factory()->create())
            ->getJson(API_DOCS_SPEC_URL)
            ->assertOk()
            ->assertJsonStructure(['openapi', 'info', 'paths', 'components']);
    });

    it('describes the bearer token the api requires', function () {
        $schemes = $this->actingAs(User::factory()->create())
            ->getJson(API_DOCS_SPEC_URL)
            ->json('components.securitySchemes', []);

        expect(collect($schemes)->contains(
            fn (array $scheme) => ($scheme['type'] ?? null) === 'http' && ($scheme['scheme'] ?? null) === 'bearer'
        ))->toBeTrue();
    });

    it('documents every api v1 route, so new endpoints cannot be forgotten', function () {
        $paths = $this->actingAs(User::factory()->create())
            ->getJson(API_DOCS_SPEC_URL)
            ->json('paths');

        $documented = collect($paths)->mapWithKeys(
            fn (array $operations, string $path) => [normalizeApiPath($path) => array_keys($operations)]
        );

        $expected = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route) => str_starts_with($route->uri(), 'api/v1'))
            ->flatMap(fn (RoutingRoute $route) => collect($route->methods())
                ->reject(fn (string $method) => $method === 'HEAD')
                ->map(fn (string $method) => strtoupper($method).' '.normalizeApiPath($route->uri())));

        expect($expected)->not->toBeEmpty();

        $missing = $expected->reject(function (string $endpoint) use ($documented) {
            [$method, $path] = explode(' ', $endpoint, 2);

            return in_array(strtolower($method), $documented->get($path, []), true);
        });

        expect($missing->values()->all())->toBe([]);
    });

    it('does not expose the built-in Scramble viewer next to Swagger UI', function () {
        $this->actingAs(User::factory()->create())
            ->get('/docs/api')
            ->assertNotFound();
    });
});
