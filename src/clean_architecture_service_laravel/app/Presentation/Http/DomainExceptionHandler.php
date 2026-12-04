<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Domain\Shared\DomainException;
use App\Domain\Task\Exceptions\InvalidTaskTitle;
use App\Domain\Task\Exceptions\TaskAlreadyCompleted;
use App\Domain\Task\Exceptions\TaskNotFound;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Maps domain exceptions to HTTP responses for API requests.
 * Registered in bootstrap/app.php; the domain itself knows nothing about HTTP.
 */
final class DomainExceptionHandler
{
    /**
     * @var array<class-string<DomainException>, int>
     */
    private const STATUS = [
        TaskNotFound::class => Response::HTTP_NOT_FOUND,
        TaskAlreadyCompleted::class => Response::HTTP_CONFLICT,
        InvalidTaskTitle::class => Response::HTTP_UNPROCESSABLE_ENTITY,
    ];

    public function __invoke(DomainException $exception, Request $request): ?JsonResponse
    {
        if (! $request->expectsJson() && ! $request->is('api/*')) {
            return null;
        }

        return new JsonResponse(
            ['message' => $exception->getMessage()],
            self::STATUS[$exception::class] ?? Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }
}
