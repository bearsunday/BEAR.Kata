<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class ApproveConfirm extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/approve-confirm{?requestId,submittedAt}')]
    public function onGet(string $requestId, string $submittedAt): static
    {
        return $this;
    }
}
