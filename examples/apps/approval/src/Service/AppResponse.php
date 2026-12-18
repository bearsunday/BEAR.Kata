<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Approval\Entity\RequestStatus;

final readonly class AppResponse implements AppResponseInterface
{
    private const int CONFLICT = 409;
    private const string NOT_FOUND = 'その稟議は見つかりません';

    public function notFound(ResourceObject $ro): ResourceObject
    {
        $ro->code = Code::NOT_FOUND;
        $ro->body = ['message' => self::NOT_FOUND];

        return $ro;
    }

    public function conflict(ResourceObject $ro, RequestStatus $status, string $cannot): ResourceObject
    {
        $ro->code = self::CONFLICT;
        $ro->body = ['message' => "この稟議は、今の状態ではできません（{$status->inWords()}なので{$cannot}）"];

        return $ro;
    }

    public function resubmitted(ResourceObject $ro): ResourceObject
    {
        $ro->code = self::CONFLICT;
        $ro->body = ['message' => 'この稟議は出し直されました。開き直して確かめてください'];

        return $ro;
    }

    public function seeOther(ResourceObject $ro, string $location): ResourceObject
    {
        $ro->code = Code::SEE_OTHER;
        $ro->headers[ResponseHeader::LOCATION] = $location;
        $ro->body = [];

        return $ro;
    }

    public function requestLocation(string $requestId): string
    {
        return '/request?requestId=' . $requestId;
    }
}
