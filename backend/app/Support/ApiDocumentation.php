<?php

namespace App\Support;

use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\SecurityRequirement;
use Dedoc\Scramble\Support\RouteInfo;

class ApiDocumentation
{
    /**
     * Adds what Scramble cannot read from route middleware.
     */
    public static function describeSecurity(Operation $operation, RouteInfo $routeInfo): void
    {
        $middleware = $routeInfo->route->gatherMiddleware();

        if (! in_array('auth:sanctum', $middleware)) {
            return;
        }

        $operation->addSecurity(new SecurityRequirement(['session' => []]));

        $documented = array_map(fn ($response) => $response instanceof Response ? (int) $response->code : 0, $operation->responses);

        if (! in_array(403, $documented)) {
            $operation->addResponse(Response::make(403)->setDescription('Missing permission or deactivated account.'));
        }

        if (array_intersect($routeInfo->route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            $operation->addResponse(Response::make(419)->setDescription('Missing or expired CSRF token.'));
        }
    }
}
