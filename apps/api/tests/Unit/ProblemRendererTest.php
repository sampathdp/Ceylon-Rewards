<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Shared\Http\Problems\ProblemRenderer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class ProblemRendererTest extends TestCase
{
    private function render(\Throwable $e): array
    {
        $response = ProblemRenderer::render($e, Request::create('/api/v1/x'));

        return [$response->getStatusCode(), json_decode((string) $response->getContent(), true)];
    }

    public function test_unexpected_exception_never_leaks_message(): void
    {
        [$status, $body] = $this->render(new RuntimeException('SQLSTATE secret detail'));

        $this->assertSame(500, $status);
        $this->assertSame('server_error', $body['code']);
        $this->assertStringNotContainsString('secret', json_encode($body));
    }

    public function test_auth_exceptions_map_to_401_and_403(): void
    {
        $this->assertSame(401, $this->render(new AuthenticationException)[0]);
        $this->assertSame(403, $this->render(new AuthorizationException)[0]);
    }

    public function test_validation_errors_are_included(): void
    {
        $e = ValidationException::withMessages(['email' => ['The email field is required.']]);

        [$status, $body] = $this->render($e);

        $this->assertSame(422, $status);
        $this->assertSame(['email' => ['The email field is required.']], $body['errors']);
    }
}
