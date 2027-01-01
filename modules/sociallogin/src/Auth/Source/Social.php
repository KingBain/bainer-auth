<?php
declare(strict_types=1);

namespace SimpleSAML\Module\sociallogin\Auth\Source;

use SimpleSAML\Module\authoauth2\Auth\Source\OAuth2;

final class Social extends OAuth2
{
    // Keep provider subjects distinct. Never join accounts by email or forward profile data.
    protected function convertResourceOwnerAttributes(array $resourceOwnerAttributes, string $prefix): array
    {
        $sub = $resourceOwnerAttributes['sub'] ?? null;
        $provider = $this->getAuthId();
        if (!is_string($sub) || $sub === '' || !in_array($provider, ['google','microsoft','apple'], true)) {
            throw new \RuntimeException('Missing identity subject or unknown provider.');
        }
        return ['uid' => [$provider . ':' . $sub]];
    }
}
