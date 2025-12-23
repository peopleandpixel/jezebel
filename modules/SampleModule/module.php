<?php

namespace Jezebel\Modules\SampleModule;

use Jezebel\Infrastructure\Module\ModuleInterface;
use Slim\App;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class SampleModule implements ModuleInterface
{
    public function getName(): string
    {
        return 'SampleModule';
    }

    public function getDefinitions(): array
    {
        return [
            'sample_service' => function () {
                return "Sample Service Active";
            }
        ];
    }

    public function registerRoutes(App $app): void
    {
        $app->get('/sample', function (Request $request, Response $response) {
            $response->getBody()->write('Sample Module Route');
            return $response;
        });
    }

    public function boot(ContainerInterface $container): void
    {
        // Log something or initialize
    }
}

return new SampleModule();
