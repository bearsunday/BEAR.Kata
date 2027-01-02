<?php

declare(strict_types=1);

namespace MyVendor\Event\Provider;

use League\CommonMark\CommonMarkConverter;
use League\CommonMark\Util\HtmlFilter;
use Override;
use Ray\Di\ProviderInterface;

/**
 * Not toInstance(): the converter holds closures, which the compiled container of `prod` cannot store.
 *
 * @implements ProviderInterface<CommonMarkConverter>
 */
final class CommonMarkConverterProvider implements ProviderInterface
{
    #[Override]
    public function get(): CommonMarkConverter
    {
        return new CommonMarkConverter([
            'html_input' => HtmlFilter::ESCAPE,
            'allow_unsafe_links' => false,
        ]);
    }
}
