<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const XML_CUSTOM_SIZE_LABEL = 'lingrong_configurable_swatches/general/custom_size_label';
    private const XML_COLOR_ATTRIBUTE_CODE = 'lingrong_configurable_swatches/general/color_attribute_code';

    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    public function getColorAttributeCode(?int $storeId = null): string
    {
        $value = (string)$this->scopeConfig->getValue(
            self::XML_COLOR_ATTRIBUTE_CODE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== '' ? $value : 'color';
    }

    public function getCustomSizeLabel(?int $storeId = null): string
    {
        $value = (string)$this->scopeConfig->getValue(
            self::XML_CUSTOM_SIZE_LABEL,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value !== '' ? $value : 'Custom Size';
    }
}
