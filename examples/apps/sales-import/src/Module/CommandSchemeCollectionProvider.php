<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Module;

use BEAR\Resource\Annotation\AppName;
use BEAR\Resource\AppAdapter;
use BEAR\Resource\Module\SchemeCollectionProvider;
use BEAR\Resource\SchemeCollection;
use Override;
use Ray\Di\InjectorInterface;
use Ray\Di\ProviderInterface;

/**
 * `app://self`, `page://self` and `command://self`: the last one reaches src/Resource/Command.
 *
 * @implements ProviderInterface<SchemeCollection>
 */
final readonly class CommandSchemeCollectionProvider implements ProviderInterface
{
    public function __construct(
        #[AppName]
        private string $appName,
        private InjectorInterface $injector,
    ) {
    }

    #[Override]
    public function get(): SchemeCollection
    {
        $schemeCollection = (new SchemeCollectionProvider($this->appName, $this->injector))->get();
        $schemeCollection->scheme('command')->host('self')->toAdapter(new AppAdapter($this->injector, $this->appName));

        return $schemeCollection;
    }
}
