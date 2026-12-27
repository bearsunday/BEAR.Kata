<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Event\Entity\Availability;
use Override;

final readonly class AppResponse implements AppResponseInterface
{
    private const int CONFLICT = 409;
    private const int GONE = 410;

    #[Override]
    public function badRequest(ResourceObject $ro, string $message): ResourceObject
    {
        return $this->refuse($ro, Code::BAD_REQUEST, $message);
    }

    #[Override]
    public function eventNotFound(ResourceObject $ro): ResourceObject
    {
        return $this->refuse($ro, Code::NOT_FOUND, 'そのイベントは見つかりません');
    }

    #[Override]
    public function notAccepting(ResourceObject $ro, Availability $availability): ResourceObject
    {
        return $this->refuse($ro, self::CONFLICT, "このイベントは申込を受け付けていません（{$availability->inWords()}）");
    }

    #[Override]
    public function wrongState(ResourceObject $ro, string $reason): ResourceObject
    {
        return $this->refuse($ro, self::CONFLICT, "このイベントは、今の状態ではできません（{$reason}）");
    }

    #[Override]
    public function conflict(ResourceObject $ro, string $message): ResourceObject
    {
        return $this->refuse($ro, self::CONFLICT, $message);
    }

    #[Override]
    public function linkInvalid(ResourceObject $ro): ResourceObject
    {
        return $this->refuse($ro, Code::NOT_FOUND, 'このリンクは使えません');
    }

    #[Override]
    public function linkExpired(ResourceObject $ro): ResourceObject
    {
        return $this->refuse($ro, self::GONE, 'イベントが始まったため、このリンクは使えません');
    }

    #[Override]
    public function applicationCancelled(ResourceObject $ro): ResourceObject
    {
        return $this->refuse($ro, self::GONE, 'この申込は取り消されています');
    }

    #[Override]
    public function seeOther(ResourceObject $ro, string $location): ResourceObject
    {
        $ro->code = Code::SEE_OTHER;
        $ro->headers[ResponseHeader::LOCATION] = $location;
        $ro->body = [];

        return $ro;
    }

    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    private function refuse(ResourceObject $ro, int $code, string $message): ResourceObject
    {
        $ro->code = $code;
        $ro->body = ['message' => $message];

        return $ro;
    }
}
