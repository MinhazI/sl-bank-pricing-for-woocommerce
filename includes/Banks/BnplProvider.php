<?php

/**
 * Buy-now-pay-later provider value object.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Banks;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Represents a Sri Lankan BNPL provider (Koko, Mintpay, Genie, ...).
 *
 * This plugin does not process payments or integrate with any provider's
 * checkout API — it only displays an informational badge, the same way it
 * displays bank pricing. Actual checkout integration would need each
 * provider's own WooCommerce payment gateway plugin.
 */
class BnplProvider
{
    private string $id;
    private string $defaultLabel;

    public function __construct(string $id, string $defaultLabel)
    {
        $this->id = $id;
        $this->defaultLabel = $defaultLabel;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function defaultLabel(): string
    {
        return $this->defaultLabel;
    }
}
