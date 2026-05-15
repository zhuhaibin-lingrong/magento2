<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Plugin\Catalog\Product\Type;

use Lingrong\ConfigurableSwatches\Model\CartIdentity;
use Magento\Catalog\Model\Product;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;

class ConfigurablePreparePlugin
{
    private CartIdentity $cartIdentity;

    public function __construct(CartIdentity $cartIdentity)
    {
        $this->cartIdentity = $cartIdentity;
    }

    /**
     * @param Configurable $subject
     * @param array|int|string|\Magento\Framework\Phrase $result
     * @param \Magento\Framework\DataObject $buyRequest
     * @param Product $product
     * @param string|null $processMode
     * @return array|int|string|\Magento\Framework\Phrase
     */
    public function afterPrepareForCartAdvanced(
        Configurable $subject,
        $result,
        \Magento\Framework\DataObject $buyRequest,
        Product $product,
        $processMode = null
    ) {
        if (!is_array($result)) {
            return $result;
        }
        foreach ($result as $candidate) {
            if (!$candidate instanceof Product) {
                continue;
            }
            if ($candidate->getTypeId() !== Configurable::TYPE_CODE) {
                continue;
            }
            if ($candidate->getParentProductId()) {
                continue;
            }
            $candidate->addCustomOption(
                'lingrong_identity',
                $this->cartIdentity->fingerprintFromBuyRequest($buyRequest)
            );
            break;
        }
        return $result;
    }
}
