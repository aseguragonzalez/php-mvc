<?php

declare(strict_types=1);

namespace Tests\Unit\PhpMvc;

use PhpMvc\Files\DefaultFileManager;
use PhpMvc\Files\FileManager;
use PhpMvc\HtmlViewEngineSettings;
use PhpMvc\LanguageSettings;
use PhpMvc\Middlewares\ErrorHandling;
use PhpMvc\Middlewares\Localization;
use PhpMvc\MutableContainerInterface;
use PhpMvc\MvcWebApp;
use PhpMvc\Requests\RequestContext;
use PhpMvc\Requests\RequestHandler;
use PhpMvc\Routes\Router;
use PhpMvc\UiAssetsSettings;
use PhpMvc\Views\HtmlViewEngine;
use PhpMvc\Views\ViewEngine;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Tests\Support\Psr7\TestPsr17Factory;

/**
 * @internal
 *
 * @coversNothing
 */
final class MvcWebAppTest extends TestCase
{
    public function testHandleReturnsPipelineResponse(): void
    {
        $factory = new TestPsr17Factory();
        $expectedResponse = $factory->createResponse(200);
        $request = $factory->createServerRequest('GET', '/');

        $passThrough = $this->createStub(MiddlewareInterface::class);
        $passThrough->method('process')->willReturnCallback(
            static fn (ServerRequestInterface $req, RequestHandlerInterface $next) => $next->handle($req)
        );

        $handlerStub = $this->createStub(RequestHandlerInterface::class);
        $handlerStub->method('handle')->willReturn($expectedResponse);

        $container = $this->buildContainer([
            ResponseFactoryInterface::class => $factory,
            DefaultFileManager::class => $this->createStub(FileManager::class),
            LanguageSettings::class => new LanguageSettings('/'),
            HtmlViewEngine::class => $this->createStub(ViewEngine::class),
            RequestHandler::class => $handlerStub,
            Localization::class => $passThrough,
            ErrorHandling::class => $passThrough,
        ]);

        $app = new class($container, '/') extends MvcWebApp {
            public function __construct(MutableContainerInterface $container, string $basePath)
            {
                parent::__construct($container, $basePath);
            }

            protected function router(): Router
            {
                return new Router();
            }
        };

        $result = $app->handle($request);

        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertSame(200, $result->getStatusCode());
    }

    public function testHandleAttachesRequestContextToRequest(): void
    {
        $factory = new TestPsr17Factory();
        $request = $factory->createServerRequest('GET', '/');

        /** @var null|ServerRequestInterface $capturedRequest */
        $capturedRequest = null;
        $passThrough = $this->createStub(MiddlewareInterface::class);
        $passThrough->method('process')->willReturnCallback(
            static fn (ServerRequestInterface $req, RequestHandlerInterface $next) => $next->handle($req)
        );

        $handlerStub = $this->createStub(RequestHandlerInterface::class);
        $handlerStub->method('handle')->willReturnCallback(
            static function (ServerRequestInterface $req) use ($factory, &$capturedRequest) {
                $capturedRequest = $req;

                return $factory->createResponse(200);
            }
        );

        $container = $this->buildContainer([
            ResponseFactoryInterface::class => $factory,
            DefaultFileManager::class => $this->createStub(FileManager::class),
            LanguageSettings::class => new LanguageSettings('/'),
            HtmlViewEngine::class => $this->createStub(ViewEngine::class),
            RequestHandler::class => $handlerStub,
            Localization::class => $passThrough,
            ErrorHandling::class => $passThrough,
        ]);

        $app = new class($container, '/') extends MvcWebApp {
            public function __construct(MutableContainerInterface $container, string $basePath)
            {
                parent::__construct($container, $basePath);
            }

            protected function router(): Router
            {
                return new Router();
            }
        };

        $app->handle($request);

        $this->assertNotNull($capturedRequest);
        $this->assertNotNull($capturedRequest->getAttribute(RequestContext::class));
    }

    public function testHandleSetsAnAnonymousIdentityWhenAuthenticationIsDisabled(): void
    {
        $factory = new TestPsr17Factory();

        /** @var null|ServerRequestInterface $capturedRequest */
        $capturedRequest = null;
        $handlerStub = $this->createStub(RequestHandlerInterface::class);
        $handlerStub->method('handle')->willReturnCallback(
            static function (ServerRequestInterface $req) use ($factory, &$capturedRequest) {
                $capturedRequest = $req;

                return $factory->createResponse(200);
            }
        );

        $app = $this->buildApp($this->buildContainer($this->baseServices($factory, $handlerStub)));
        $app->handle($factory->createServerRequest('GET', '/'));

        $this->assertNotNull($capturedRequest);
        $context = $capturedRequest->getAttribute(RequestContext::class);
        $this->assertInstanceOf(RequestContext::class, $context);
        $this->assertFalse($context->getIdentity()->isAuthenticated());
        $this->assertSame('anonymous', $context->getIdentity()->username());
        $this->assertSame([], $context->getIdentity()->getRoles());
    }

    public function testHandlePassesRegisteredUiAssetsSettingsToTheViewEngine(): void
    {
        $factory = new TestPsr17Factory();
        $handlerStub = $this->createStub(RequestHandlerInterface::class);
        $handlerStub->method('handle')->willReturn($factory->createResponse(200));
        $uiAssets = new UiAssetsSettings('/assets/scripts', 'main.min.js', '/assets/styles', 'main.min.css');
        $services = $this->baseServices($factory, $handlerStub);
        $services[UiAssetsSettings::class] = $uiAssets;
        $services[HtmlViewEngineSettings::class] = new HtmlViewEngineSettings(basePath: '/');
        $container = $this->buildContainer($services);

        $this->buildApp($container)->handle($factory->createServerRequest('GET', '/'));

        $viewEngine = $container->get(ViewEngine::class);
        $this->assertInstanceOf(HtmlViewEngine::class, $viewEngine);
        $this->assertSame($uiAssets, new \ReflectionProperty($viewEngine, 'uiAssetsSettings')->getValue($viewEngine));
    }

    public function testHandleResolvesTheViewEngineFromTheContainerWhenUiAssetsSettingsCannotBeResolved(): void
    {
        $factory = new TestPsr17Factory();
        $handlerStub = $this->createStub(RequestHandlerInterface::class);
        $handlerStub->method('handle')->willReturn($factory->createResponse(200));
        $viewEngine = $this->createStub(ViewEngine::class);
        $services = $this->baseServices($factory, $handlerStub);
        $services[HtmlViewEngine::class] = $viewEngine;
        $inner = $this->buildContainer($services);
        // An autowiring container reports has() = true for UiAssetsSettings but cannot build it.
        $container = new class($inner) implements MutableContainerInterface {
            public function __construct(private readonly MutableContainerInterface $inner) {}

            public function get(string $id): mixed
            {
                if (UiAssetsSettings::class === $id) {
                    throw new class('cannot autowire') extends \RuntimeException implements ContainerExceptionInterface {};
                }

                return $this->inner->get($id);
            }

            public function has(string $id): bool
            {
                return UiAssetsSettings::class === $id || $this->inner->has($id);
            }

            public function set(string $id, mixed $value): void
            {
                $this->inner->set($id, $value);
            }
        };

        $this->buildApp($container)->handle($factory->createServerRequest('GET', '/'));

        $this->assertSame($viewEngine, $container->get(ViewEngine::class));
    }

    /**
     * @return array<string, mixed>
     */
    private function baseServices(TestPsr17Factory $factory, RequestHandlerInterface $handler): array
    {
        $passThrough = $this->createStub(MiddlewareInterface::class);
        $passThrough->method('process')->willReturnCallback(
            static fn (ServerRequestInterface $req, RequestHandlerInterface $next) => $next->handle($req)
        );

        return [
            ResponseFactoryInterface::class => $factory,
            DefaultFileManager::class => $this->createStub(FileManager::class),
            LanguageSettings::class => new LanguageSettings('/'),
            HtmlViewEngine::class => $this->createStub(ViewEngine::class),
            RequestHandler::class => $handler,
            Localization::class => $passThrough,
            ErrorHandling::class => $passThrough,
        ];
    }

    private function buildApp(MutableContainerInterface $container): MvcWebApp
    {
        return new class($container, '/') extends MvcWebApp {
            public function __construct(MutableContainerInterface $container, string $basePath)
            {
                parent::__construct($container, $basePath);
            }

            protected function router(): Router
            {
                return new Router();
            }
        };
    }

    /**
     * @param array<string, mixed> $services
     */
    private function buildContainer(array $services): MutableContainerInterface
    {
        return new class($services) implements MutableContainerInterface {
            /** @var array<string, mixed> */
            private array $registry;

            /** @param array<string, mixed> $initial */
            public function __construct(array $initial)
            {
                $this->registry = $initial;
            }

            public function get(string $id): mixed
            {
                return $this->registry[$id] ?? throw new \RuntimeException("Not registered: {$id}");
            }

            public function has(string $id): bool
            {
                return isset($this->registry[$id]);
            }

            public function set(string $id, mixed $value): void
            {
                $this->registry[$id] = $value;
            }
        };
    }
}
