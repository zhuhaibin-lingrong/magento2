<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\ViewModel;

use Lingrong\ConfigurableSwatches\Model\ColorGroupFrontendConfig;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

class ColorGroupUi implements ArgumentInterface
{
    public function __construct(private readonly ColorGroupFrontendConfig $colorGroupFrontendConfig)
    {
    }

    public function getSerializedColorGroupsJson(ProductInterface $product): string
    {
        return $this->colorGroupFrontendConfig->buildJson($product);
    }
}
