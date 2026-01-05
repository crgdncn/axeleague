<?php

declare(strict_types=1);

namespace App\Controller\Api;

use Cake\Controller\Controller;
use Cake\Core\Configure;
use Cake\Datasource\Paging\PaginatedInterface;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Response;
use Cake\Log\Log;

abstract class ApiController extends Controller
{
    /**
     * API version for metadata
     */
    protected const API_VERSION = '1.0';

    /**
     * Pagination configuration
     */
    protected array $paginate = [
        'limit' => 25,
        'maxLimit' => 100,
    ];

    /**
     * Create a JSON response with OpenAPI-compliant structure
     *
     * @param mixed $data Response data (will be wrapped in 'data' key)
     * @param int $status HTTP status code
     * @param array $meta Additional metadata to include
     * @return Response
     */
    protected function jsonResponse(
        array $data,
        int $status = 200,
        array $meta = [],
    ): Response {
        // avoid data.data in responses
        if ($data['data'] ?? null) {
            $data = $data['data'];
        }

        $response = [
            'data' => $data,
            'meta' => collection([
                'timestamp' => date('c'),
                'version' => self::API_VERSION,
            ])->merge($meta)->toArray(),
        ];

        try {
            $json = json_encode($response, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return $this->exceptionResponse($e, $response);
        }

        return $this->setResponse($this->getResponse()
            ->withStatus($status)
            ->withType('application/json')
            ->withCharset('UTF-8')
            ->withStringBody($json))
            ->getResponse();
    }

    /**
     * Create a paginated JSON response with OpenAPI-compliant structure
     *
     * @param PaginatedInterface $paginated Paginated result set
     * @param string $dataKey Key to use for the data in the response (e.g., 'leagues', 'matches')
     * @param int $status HTTP status code
     * @param array $meta Additional metadata to include
     * @return Response
     */
    protected function paginatedResponse(
        $paginated,
        string $dataKey,
        int $status = 200,
        array $meta = [],
    ): Response {
        $pagination = [
            'count' => $paginated->totalCount(),
            'current_page' => $paginated->currentPage(),
            'per_page' => $paginated->perPage(),
            'page_count' => $paginated->pageCount(),
            'has_next_page' => $paginated->hasNextPage(),
            'has_prev_page' => $paginated->hasPrevPage(),
        ];

        // Build pagination links
        $baseUrl = $this->request->getUri()->getPath();
        $queryParams = $this->request->getQueryParams();
        $currentPage = $paginated->currentPage();
        $pageCount = $paginated->pageCount();

        $links = [
            'self' => $this->buildPaginationUrl($baseUrl, $queryParams, $currentPage),
            'first' => $this->buildPaginationUrl($baseUrl, $queryParams, 1),
            'last' => $this->buildPaginationUrl($baseUrl, $queryParams, $pageCount),
            'prev' => $paginated->hasPrevPage() ? $this->buildPaginationUrl($baseUrl, $queryParams, $currentPage - 1) : null,
            'next' => $paginated->hasNextPage() ? $this->buildPaginationUrl($baseUrl, $queryParams, $currentPage + 1) : null,
        ];

        $response = [
            'data' => [$dataKey => $paginated->items()],
            'meta' => collection([
                'timestamp' => date('c'),
                'version' => self::API_VERSION,
                'pagination' => $pagination,
            ])->merge($meta)->toArray(),
            'links' => $links,
        ];

        try {
            $json = json_encode($response, JSON_THROW_ON_ERROR);

            return $this->setResponse($this->getResponse()
                ->withStatus($status)
                ->withType('application/json')
                ->withCharset('UTF-8')
                ->withStringBody($json))
                ->getResponse();
        } catch (\JsonException $e) {
            return $this->exceptionResponse($e, $response);
        }
    }

    /**
     * Create an error response with OpenAPI-compliant structure
     *
     * @param string $message Error message
     * @param int $status HTTP status code
     * @param string|null $code Error code (defaults to HTTP status text)
     * @param array $details Additional error details
     * @return Response
     */
    protected function errorResponse(
        string $message,
        int $status = 422,
        ?string $code = null,
        array $details = [],
    ): Response {
        $errorCode = $code ?? $this->getErrorCodeFromStatus($status);

        $response = [
            'error' => [
                'id' => uniqid('err_', true),
                'code' => $errorCode,
                'message' => $message,
                'status' => $status,
            ],
            'meta' => [
                'timestamp' => date('c'),
                'version' => self::API_VERSION,
            ],
        ];

        if (! empty($details)) {
            $response['error']['details'] = $details;
        }

        try {
            $json = json_encode($response, JSON_THROW_ON_ERROR);

            if (Configure::read('app.log_errors')) {
                Log::error('runtime error', $response);
            }

            return $this->setResponse($this->getResponse()
                ->withStatus($status)
                ->withType('application/json')
                ->withCharset('UTF-8')
                ->withStringBody($json))
                ->getResponse();

        } catch (\JsonException $e) {
            return $this->exceptionResponse($e, $response);
        }
    }

    private function exceptionResponse(
        \Exception|\Error $e,
        array $context,
        int $status = 500,
    ): Response {
        $errorCode = $this->getErrorCodeFromStatus($status);

        $response = [
            'error' => [
                'id' => uniqid('err_', true),
                'code' => $errorCode,
                'message' => 'Internal Error',
                'status' => $status,
            ],
            'meta' => [
                'timestamp' => date('c'),
                'version' => self::API_VERSION,
            ],
        ];

        $json = json_encode($response);

        // Log details of error
        $response['details'] = $context;
        $response['stack_trace'] = $e->getTrace();
        Log::error($e->getMessage(), $response);

        return $this->setResponse($this->getResponse()
            ->withStatus($status)
            ->withType('application/json')
            ->withCharset('UTF-8')
            ->withStringBody($json))
            ->getResponse();
    }

    /**
     * Build pagination URL with query parameters
     *
     * @param string $baseUrl Base URL path
     * @param array $queryParams Existing query parameters
     * @param int $page Page number
     * @return string
     */
    private function buildPaginationUrl(string $baseUrl, array $queryParams, int $page): string
    {
        $params = collection($queryParams)->merge(['page' => $page])->toArray();
        $queryString = http_build_query($params);

        return $baseUrl . ($queryString ? '?' . $queryString : '');
    }

    /**
     * Get error code from HTTP status
     *
     * @param int $status HTTP status code
     * @return string
     */
    private function getErrorCodeFromStatus(int $status): string
    {
        return match ($status) {
            400 => 'BAD_REQUEST',
            401 => 'UNAUTHORIZED',
            403 => 'FORBIDDEN',
            404 => 'NOT_FOUND',
            409 => 'CONFLICT',
            422 => 'UNPROCESSABLE_ENTITY',
            429 => 'TOO_MANY_REQUESTS',
            500 => 'INTERNAL_SERVER_ERROR',
            503 => 'SERVICE_UNAVAILABLE',
            default => 'ERROR',
        };
    }

    protected function requireAdmin(): void
    {
        $user = $this->request->getAttribute('identity');
        if (! $user || $user->role !== 'admin') {
            throw new ForbiddenException('Admin access required');
        }
    }

    protected function requireLeagueRunner(): void
    {
        $user = $this->request->getAttribute('identity');
        if (! $user || ($user->role !== 'admin' && $user->role !== 'league_runner')) {
            throw new ForbiddenException('League runner or admin access required');
        }
    }

    protected function getCurrentUser(): \stdClass
    {
        return $this->request->getAttribute('identity');
    }
}
