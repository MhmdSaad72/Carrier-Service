<?php

declare(strict_types=1);

namespace App\Traits;

use Hyperf\Paginator\LengthAwarePaginator;
use Hyperf\Paginator\Paginator;
use Psr\Http\Message\ResponseInterface;

trait HttpResponse
{
    /**
     * @param  array $data
     * @return array
     */
    public function sendSuccess(array $data): array
    {
        return array_merge(['success' => true], $data);
    }

    /**
     * @param  string $data
     * @return array
     */
    public function sendError(string $message): array
    {
        return ['success' => false, 'errors' => ['message' => [$message]]];
    }
    /**
     * @param  array $data
     * @return array
     */
    public function sendValidationError($data): array
    {
        return ['success' => false, 'errors' => $data];
    }

    /**
     * @param  array $data
     * @param  int $statusCode
     * @return ResponseInterface
     */
    public function sendJsonSuccess(array $data, int $statusCode = 200): ResponseInterface
    {
        return response()->json(array_merge(['success' => true], $data), $statusCode);
    }

    /**
     * @param  string $data
     * @param  int $statusCode
     * @return ResponseInterface
     */
    public function sendJsonError(string $message, int $statusCode = 200, array $options = []): ResponseInterface
    {
        return response()->json(['success' => false, 'errors' => ['message' => [$message]] + $options], $statusCode);
    }

    /**
     * @param  $data
     * @param  int $statusCode
     * @return ResponseInterface
     */
    public function sendValidationJsonError($data, int $statusCode = 200): ResponseInterface
    {
        return response()->json(['success' => false, 'errors' => $data], $statusCode);
    }

    /**
     * @param  object $items
     * @param  int $perPage
     * @return LengthAwarePaginator
     */
    public function createPaginatedItems($items, $perPage): LengthAwarePaginator
    {
        $currentPage = Paginator::resolveCurrentPage('page');
        $currentItems = $items->slice(($currentPage - 1) * $perPage, $perPage)->values();
        return new LengthAwarePaginator($currentItems, $items->count(), $perPage);
    }
}
