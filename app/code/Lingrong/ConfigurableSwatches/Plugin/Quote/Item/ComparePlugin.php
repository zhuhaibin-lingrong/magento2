<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Plugin\Quote\Item;

use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\Compare;

/**
 * Core Compare returns true when SKUs match without checking all options.
 * Require matching lingrong_identity when present so same variant + different custom size splits lines.
 */
class ComparePlugin
{
    private const OPTION_CODE = 'lingrong_identity';

    public function aroundCompare(Compare $subject, callable $proceed, Item $target, Item $compared): bool
    {
        $base = $proceed($target, $compared);
        if (!$base) {
            return false;
        }

        $idTarget = $this->readIdentity($target);
        $idCompared = $this->readIdentity($compared);
        if ($idTarget === null && $idCompared === null) {
            return true;
        }

        return (string) $idTarget === (string) $idCompared;
    }

    private function readIdentity(Item $item): ?string
    {
        $opt = $item->getOptionByCode(self::OPTION_CODE);
        if (!$opt) {
            return null;
        }
        $value = (string) $opt->getValue();

        return $value !== '' ? $value : null;
    }
}
