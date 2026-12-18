<?php

declare(strict_types=1);

namespace MyVendor\Approval\Provide\Error;

use BEAR\Resource\RenderInterface;
use BEAR\Resource\ResourceObject;
use Override;
use Qiq\Template;
use Ray\Di\Di\Named;

use function assert;
use function is_array;
use function is_string;

/** Renders the error view with the status and, for a rejected input, one sentence per problem. */
final class ApprovalErrorPageRenderer implements RenderInterface
{
    private const int BAD_REQUEST = 400;

    public function __construct(
        private readonly Template $template,
        #[Named('qiq_error_view_name')]
        private readonly string|null $errorViewName,
        private readonly ValidationSentences $sentences,
    ) {
    }

    #[Override]
    public function render(ResourceObject $ro): string
    {
        assert(is_array($ro->body));
        $status = $ro->body['status'];
        $error = $ro->body['e'];
        assert(is_array($status) && is_array($error));
        $message = $error['message'];
        assert(is_string($message));
        $problems = $status['code'] === self::BAD_REQUEST ? $this->sentences->fromMessage($message) : [];

        $template = clone $this->template;
        $template->setView($this->errorViewName);
        $template->setData($status + ['problems' => $problems]);
        $ro->view = $template();

        return $ro->view;
    }
}
