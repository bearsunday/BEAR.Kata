<?php

declare(strict_types=1);

namespace MyVendor\Event;

use BEAR\Resource\ResourceObject;
use BEAR\Sunday\Extension\Application\AppInterface;
use BEAR\Sunday\Extension\Router\NullMatch;
use BEAR\Sunday\Extension\Router\RouterInterface;
use MyVendor\Event\Module\App;
use MyVendor\Event\Service\Auth\SessionCookie;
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
        // Before the injector: it asks who is signed in, which starts the session.
        (new SessionCookie())->configure((string) getenv('EVENT_ALLOWED_ORIGIN'));

        return $this->run(Injector::getInstance($context), $globals, $server);
    }

    /**
     * Runs the request on an injector a test entry has changed (tests/Http/html-index.php).
     *
     * @param Globals $globals
     * @param Server  $server
     *
     * @return 0|1
     */
    public function run(InjectorInterface $injector, array $globals, array $server): int
    {
        $app = $injector->getInstance(AppInterface::class);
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
            $app->throwableHandler->handle($e, $request)->transfer();

            return 1;
        }
    }
}
