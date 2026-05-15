<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Plugin\Quote;

use Magento\Quote\Model\Quote\Item;

/**
 * additional_options is stored on the quote item after add (for cart display) but never exists on the
 * in-memory product candidate used in representProduct(). That asymmetry made identical lines fail to merge.
 */
class ItemCompareOptionsPlugin
{
    private const STRIP_CODES = [
        'additional_options',
    ];

    /**
     * @param Item $subject
     * @param callable $proceed
     * @param array<string, \Magento\Quote\Model\Quote\Item\Option> $options1
     * @param array<string, \Magento\Quote\Model\Quote\Item\Option> $options2
     */
    public function aroundCompareOptions(Item $subject, callable $proceed, $options1, $options2): bool
    {
        if (!is_array($options1) || !is_array($options2)) {
            return $proceed($options1, $options2);
        }

        return $proceed($this->stripCodes($options1), $this->stripCodes($options2));
    }

    /**
     * @param array<string, \Magento\Quote\Model\Quote\Item\Option> $options
     * @return array<string, \Magento\Quote\Model\Quote\Item\Option>
     */
    private function stripCodes(array $options): array
    {
        foreach (self::STRIP_CODES as $code) {
            unset($options[$code]);
        }
        return $options;
    }
}
