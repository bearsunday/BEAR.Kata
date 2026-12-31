<?php

declare(strict_types=1);

namespace MyVendor\Library;

use BEAR\Resource\ResourceObject;
use BEAR\Sunday\Extension\Application\AppInterface;
use BEAR\Sunday\Extension\Router\NullMatch;
use BEAR\Sunday\Extension\Router\RouterInterface;
use Closure;
use MyVendor\Library\Module\App;
use MyVendor\Library\Service\Auth\RequestScheme;
use MyVendor\Library\Service\Auth\SessionCookie;
use Ray\Di\InjectorInterface;
use Throwable;

use function assert;
use function getenv;

/**
 * @psalm-import-type Globals from RouterInterface
 * @psalm-import-type Server from RouterInterface
 */
final class Bootstrap
{
    /**
     * @param Globals $globals
     * @param Server  $server
     *
     * @return 0|1
     */
    public function __invoke(string $context, array $globals, array $server): int
    {
        return $this->run(static fn (): InjectorInterface => Injector::getInstance($context), $globals, $server);
    }

    /**
     * Runs the request on the injector of $newInjector, which a test entry changes (tests/Http/index.php, tests/Http/html-index.php).
     *
     * @param Closure(): InjectorInterface $newInjector
     * @param Globals                      $globals
     * @param Server                       $server
     *
     * @return 0|1
     */
    public function run(Closure $newInjector, array $globals, array $server): int
    {
        // Before the injector is made: making the app already reads the session, for the name in the page header.
        (new SessionCookie(new RequestScheme()))->configure($server, (string) getenv('LIBRARY_ALLOWED_ORIGIN') ?: null);
        $app = $newInjector()->getInstance(AppInterface::class);
        assert($app instanceof App);
        if ($app->httpCache->isNotModified($server)) {
            $app->httpCache->transfer();

            return 0;
        }

        $request = new NullMatch();
        try {
            $request = $app->router->match($globals, $server);
            $response = $app->resource->{$request->method}->uri($request->path)($request->query);
            assert($response instanceof ResourceObject);
            $response->transfer($app->responder, $server);

            return 0;
        } catch (Throwable $e) {
            unset($request->query['password']); // the error log and the error page name the request with its query
            $app->throwableHandler->handle($e, $request)->transfer();

            return 1;
        }
    }
}
