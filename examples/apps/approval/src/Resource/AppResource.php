<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Entity\RequestStatus;

/** The base of the app resources: the refusals and the redirect they share. */
abstract class AppResource extends ResourceObject
{
    protected const int CONFLICT = 409;

    private const string NOT_FOUND = 'その稟議は見つかりません';

    protected function notFound(): static
    {
        $this->code = Code::NOT_FOUND;
        $this->body = ['message' => self::NOT_FOUND];

        return $this;
    }

    /** @param string $cannot The refused action, e.g. 直せません */
    protected function conflict(RequestStatus $status, string $cannot): static
    {
        $this->code = self::CONFLICT;
        $this->body = ['message' => "この稟議は、今の状態ではできません（{$status->inWords()}なので{$cannot}）"];

        return $this;
    }

    protected function resubmitted(): static
    {
        $this->code = self::CONFLICT;
        $this->body = ['message' => 'この稟議は出し直されました。開き直して確かめてください'];

        return $this;
    }

    protected function seeOther(string $location): static
    {
        $this->code = Code::SEE_OTHER;
        $this->headers['Location'] = $location;
        $this->body = [];

        return $this;
    }

    protected function requestLocation(string $requestId): string
    {
        return '/request?requestId=' . $requestId;
    }
}
