<?php

namespace App\Auth;

use DateTimeImmutable;
use Laravel\Passport\Bridge\AccessToken;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Encoding\ChainedFormatter;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;

/**
 * Passport 13 only: keep the integer date claims used by the legacy login.
 */
class AccessTokenComDatasInteiras extends AccessToken
{
    private $signingKey;

    public function setPrivateKey($privateKey): void
    {
        parent::setPrivateKey($privateKey);
        $this->signingKey = $privateKey;
    }

    public function toString(): string
    {
        $configuration = Configuration::forAsymmetricSigner(
            new Sha256(),
            InMemory::plainText($this->signingKey->getKeyContents(), $this->signingKey->getPassPhrase() ?? ''),
            InMemory::plainText('empty', 'empty')
        );

        return $configuration->builder(ChainedFormatter::withUnixTimestampDates())
            ->permittedFor($this->getClient()->getIdentifier())
            ->identifiedBy($this->getIdentifier())
            ->issuedAt(new DateTimeImmutable())
            ->canOnlyBeUsedAfter(new DateTimeImmutable())
            ->expiresAt($this->getExpiryDateTime())
            ->relatedTo($this->getUserIdentifier() ?? $this->getClient()->getIdentifier())
            ->withClaim('scopes', $this->getScopes())
            ->getToken($configuration->signer(), $configuration->signingKey())
            ->toString();
    }
}