<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Traits\HttpResponse;
use Hyperf\Validation\ValidationException;
use Hypervel\Support\Facades\Log;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class ValidateApiToken implements MiddlewareInterface
{
    use HttpResponse;
    public function __construct(protected ContainerInterface $container) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            $secret = config('core_settings.carrier_secret_key');
            $authorizationHeader = $request->getHeaderLine('Authorization');

            $incomingToken = str_ireplace(['Bearer', ' '], '', $authorizationHeader);

            if ($incomingToken !== $secret) {
                return $this->sendJsonError('Unauthorized', 401);
            }
            return $handler->handle($request);
        } catch (ValidationException $validator) {
            return $this->sendValidationJsonError($validator->errors(), 422);
        } catch (\Throwable $th) {
            Log::error("Authontican middleware error:", ['exception' => $th]);
            return $this->sendJsonError('Internal Server Error', 500);
        }
    }
}
