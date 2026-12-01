<?php

namespace App\Http\Middleware;

use App\Exceptions\IdempotencyConflictException;
use App\Models\IdempotencyKey;
use App\Repositories\IdempotencyKeyRepository;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class IdempotencyMiddleware
{
    public function __construct(
        private readonly IdempotencyKeyRepository $repository,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if ($key === null || trim($key) === '') {
            return $next($request);
        }

        $key = trim($key);
        $actorKey = $request->user() !== null
            ? 'user:'.$request->user()->id
            : 'guest';
        $route = $request->method().':'.$request->path();
        $requestHash = hash('sha256', (string) $request->getContent());

        $this->repository->deleteExpired($key, $actorKey, $route);

        $existing = $this->repository->findActive($key, $actorKey, $route);
        if ($existing !== null) {
            return $this->buildExistingResponse($existing, $requestHash);
        }

        try {
            $record = $this->repository->create([
                'idempotency_key' => $key,
                'actor_key' => $actorKey,
                'route' => $route,
                'request_hash' => $requestHash,
                'response_status' => null,
                'response_body' => null,
                'expires_at' => now()->addHours(24),
                'created_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            $concurrent = $this->repository->findActive($key, $actorKey, $route);
            if ($concurrent !== null) {
                return $this->buildExistingResponse($concurrent, $requestHash);
            }

            return response()->json([
                'error' => 'request_in_progress',
                'message' => 'A request with this Idempotency-Key is currently being processed.',
            ], 409);
        }

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            $record->delete();
            throw $exception;
        }

        if ($response->getStatusCode() >= 500) {
            $record->delete();

            return $response;
        }

        $record->update([
            'response_status' => $response->getStatusCode(),
            'response_body' => $response->getContent(),
        ]);

        return $response;
    }

    private function buildExistingResponse(IdempotencyKey $existing, string $requestHash): Response
    {
        if (! hash_equals($existing->request_hash, $requestHash)) {
            throw new IdempotencyConflictException();
        }

        if ($existing->response_status === null) {
            return response()->json([
                'error' => 'request_in_progress',
                'message' => 'A request with this Idempotency-Key is currently being processed.',
            ], 409);
        }

        return response($existing->response_body ?? '', $existing->response_status, [
            'Content-Type' => 'application/json',
            'X-Idempotent-Replay' => 'true',
        ]);
    }
}
