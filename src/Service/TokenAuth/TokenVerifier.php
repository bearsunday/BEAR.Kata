<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\TokenAuth;

use BEAR\Kata\Exception\InvalidTokenException;
use Lcobucci\JWT\Encoding\CannotDecodeContent;
use Lcobucci\JWT\JwtFacade;
use Lcobucci\JWT\Token\InvalidTokenStructure;
use Lcobucci\JWT\Token\RegisteredClaims;
use Lcobucci\JWT\Token\UnsupportedHeaderFound;
use Lcobucci\JWT\Validation\Constraint\IssuedBy;
use Lcobucci\JWT\Validation\Constraint\PermittedFor;
use Lcobucci\JWT\Validation\RequiredConstraintsViolated;
use Lcobucci\JWT\Validation\SignedWith;
use Lcobucci\JWT\Validation\ValidAt;
use Psr\Log\LoggerInterface;
use SensitiveParameter;

use function is_string;

final readonly class TokenVerifier
{
    public function __construct(
        private JwtFacade $jwt,
        private SignedWith $signedWith,
        private ValidAt $validAt,
        private IssuedBy $issuedBy,
        private PermittedFor $permittedFor,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * The subject of a valid token.
     *
     * An unusable public key is not caught: that is a server error, not a bad token.
     *
     * @return non-empty-string
     */
    public function subject(
        #[SensitiveParameter]
        string $token,
    ): string {
        if ($token === '') {
            throw $this->refuse('empty');
        }

        try {
            $subject = $this->jwt
                ->parse($token, $this->signedWith, $this->validAt, $this->issuedBy, $this->permittedFor)
                ->claims()
                ->get(RegisteredClaims::SUBJECT);
        } catch (RequiredConstraintsViolated $e) {
            throw $this->refuse($e->getMessage());
        } catch (CannotDecodeContent | InvalidTokenStructure | UnsupportedHeaderFound) {
            // These messages can quote the token.
            throw $this->refuse('malformed');
        }

        if (! is_string($subject) || $subject === '') {
            throw $this->refuse('no subject');
        }

        return $subject;
    }

    private function refuse(string $reason): InvalidTokenException
    {
        $this->logger->info('Access token refused: ' . $reason);

        return new InvalidTokenException();
    }
}
