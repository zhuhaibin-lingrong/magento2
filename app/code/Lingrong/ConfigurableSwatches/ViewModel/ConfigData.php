<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\ViewModel;

use Lingrong\ConfigurableSwatches\Model\Config;
use Magento\Framework\View\Element\Block\ArgumentInterface;

class ConfigData implements ArgumentInterface
{
    public function __construct(private readonly Config $config)
    {
    }

    public function getCustomSizeLabel(): string
    {
        return $this->config->getCustomSizeLabel();
    }
}
