<?php

/**
 * Bank value object.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Banks;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Represents a single Sri Lankan bank the plugin knows about.
 */
class Bank
{
    private string $id;
    private string $label;
    private ?string $bundledImageFile;

    /**
     * @param string      $id               Stable slug, e.g. "bank-of-ceylon".
     * @param string      $label            Display name.
     * @param string|null $bundledImageFile Filename under assets/images/banks/, if any.
     */
    public function __construct(string $id, string $label, ?string $bundledImageFile = null)
    {
        $this->id = $id;
        $this->label = $label;
        $this->bundledImageFile = $bundledImageFile;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function label(): string
    {
        return $this->label;
    }

    /**
     * Initials used for the fallback badge when no logo image is available.
     */
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->label));
        $initials = '';

        foreach ((array) $words as $word) {
            $initials .= mb_substr($word, 0, 1);
        }

        return mb_strtoupper(mb_substr($initials, 0, 3));
    }

    /**
     * Resolve the logo URL for this bank: an admin-uploaded custom logo
     * takes priority, then a bundled photo, then null (fallback badge).
     *
     * @param array<string, string> $customLogos Bank id => attachment URL map from settings.
     */
    public function logoUrl(array $customLogos, string $pluginUrl): ?string
    {
        if (! empty($customLogos[$this->id])) {
            return $customLogos[$this->id];
        }

        if ($this->bundledImageFile) {
            return $pluginUrl . 'assets/images/banks/' . $this->bundledImageFile;
        }

        return null;
    }
}
