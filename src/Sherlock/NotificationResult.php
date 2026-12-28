<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle\Sherlock;

enum NotificationResult
{
    /** Sealed response, payment accepted by the bank */
    case Accepted;

    /** Sealed response, payment refused or cancelled */
    case Refused;

    /** Missing data, bad seal, unknown transaction or tampered amount */
    case Invalid;
}
