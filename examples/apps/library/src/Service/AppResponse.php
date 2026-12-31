<?php

declare(strict_types=1);

namespace MyVendor\Library\Service;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Override;

final readonly class AppResponse implements AppResponseInterface
{
    private const int CONFLICT = 409;

    #[Override]
    public function bookNotFound(ResourceObject $ro): ResourceObject
    {
        return $this->refuse($ro, Code::NOT_FOUND, 'その本は見つかりません');
    }

    #[Override]
    public function memberNotFound(ResourceObject $ro): ResourceObject
    {
        return $this->refuse($ro, Code::NOT_FOUND, 'その利用者は見つかりません');
    }

    #[Override]
    public function loanNotFound(ResourceObject $ro): ResourceObject
    {
        return $this->refuse($ro, Code::NOT_FOUND, 'その貸出は見つかりません');
    }

    #[Override]
    public function conflict(ResourceObject $ro, string $message): ResourceObject
    {
        return $this->refuse($ro, self::CONFLICT, $message);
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
