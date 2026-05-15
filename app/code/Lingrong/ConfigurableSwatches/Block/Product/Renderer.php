<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Block\Product;

use Magento\Swatches\Block\Product\Renderer\Configurable;

class Renderer extends Configurable
{
    private const CUSTOM_TEMPLATE = 'Lingrong_ConfigurableSwatches::product/renderer.phtml';

    public function getCacheKeyInfo()
    {
        return array_merge(parent::getCacheKeyInfo(), ['lingrong_configurable_swatches']);
    }

    protected function getRendererTemplate()
    {
        return self::CUSTOM_TEMPLATE;
    }
}
