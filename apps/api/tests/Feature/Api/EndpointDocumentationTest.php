<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * docs/api/ENDPOINTS.md must list exactly the routes the application serves under /api/v1.
 * This is how the documentation stays synchronized with the implementation.
 */
class EndpointDocumentationTest extends TestCase
{
    /** @return list<string> "METHOD /api/v1/path" */
    private function documented(): array
    {
        $doc = (string) file_get_contents(base_path('../../docs/api/ENDPOINTS.md'));
        preg_match_all('/^\| (GET|POST|PUT|PATCH|DELETE) \| `(\/api\/v1\/[^`]+)` \|/m', $doc, $m, PREG_SET_ORDER);

        $rows = array_map(static fn (array $x): string => $x[1].' '.$x[2], $m);
        sort($rows);

        return $rows;
    }

    /** @return list<string> */
    private function implemented(): array
    {
        $rows = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            /** @var LaravelRoute $route */
            if (! str_starts_with($route->uri(), 'api/v1/')) {
                continue;
            }
            foreach (array_diff($route->methods(), ['HEAD', 'OPTIONS']) as $method) {
                $rows[] = $method.' /'.$route->uri();
            }
        }
        sort($rows);

        return $rows;
    }

    public function test_every_route_is_documented_and_every_documented_route_exists(): void
    {
        $documented = $this->documented();
        $implemented = $this->implemented();

        $this->assertNotEmpty($documented, 'could not read the endpoint table');
        $this->assertSame([], array_values(array_diff($implemented, $documented)), 'routes missing from docs/api/ENDPOINTS.md');
        $this->assertSame([], array_values(array_diff($documented, $implemented)), 'documented routes that do not exist');
        $this->assertSame($documented, array_values(array_unique($documented)), 'a route is documented twice');
    }

    public function test_every_admin_route_names_its_required_ability_in_the_docs(): void
    {
        $doc = (string) file_get_contents(base_path('../../docs/api/ENDPOINTS.md'));

        foreach (Route::getRoutes()->getRoutes() as $route) {
            /** @var LaravelRoute $route */
            foreach ($route->gatherMiddleware() as $middleware) {
                if (is_string($middleware) && str_starts_with($middleware, 'can:')) {
                    $this->assertStringContainsString('`'.substr($middleware, 4).'`', $doc, $route->uri().' requires '.$middleware);
                }
            }
        }
    }
}
