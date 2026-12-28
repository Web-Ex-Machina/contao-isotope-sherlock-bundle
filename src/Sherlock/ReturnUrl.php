<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle\Sherlock;

final class ReturnUrl
{
    /**
     * Isotope's error URL only differs from the success URL by its transaction_state.
     */
    public static function failed(string $successUrl): string
    {
        $parts = parse_url($successUrl);
        parse_str($parts['query'] ?? '', $query);
        $query['transaction_state'] = 'failed';

        return strtok($successUrl, '?#').'?'.http_build_query($query).(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }
}
