<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Module;

use BEAR\Defer\ConnectionCloserInterface;
use BEAR\Defer\DeferTransfer;
use BEAR\Defer\SapiConnectionCloser;
use BEAR\Package\Provide\Transfer\CliResponder;
use BEAR\Resource\TransferInterface as ResourceTransferInterface;
use BEAR\Sunday\Annotation\DefaultSchemeHost;
use BEAR\Sunday\Extension\Transfer\TransferInterface;
use MyVendor\SalesImport\Provide\Transfer\CommandResponder;
use Override;
use Ray\Di\AbstractModule;

/**
 * The batch context of bin/command.php (`command-cli-api-app`): `/run-imports` means `command://self/run-imports`,
 * and what a command defers runs after its response is written.
 */
final class CommandModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind()->annotatedWith(DefaultSchemeHost::class)->toInstance('command://self');
        $this->bind(ResourceTransferInterface::class)->annotatedWith('inner')->to(CliResponder::class);
        $this->bind(ConnectionCloserInterface::class)->to(SapiConnectionCloser::class);
        $this->bind(DeferTransfer::class);
        $this->bind(TransferInterface::class)->to(CommandResponder::class);
    }
}
