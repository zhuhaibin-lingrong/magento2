<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Model;

use Lingrong\ConfigurableSwatches\Model\ResourceModel\ColorGroup as ColorGroupResource;
use Magento\Framework\Model\AbstractModel;

class ColorGroup extends AbstractModel
{
    protected function _construct(): void
    {
        $this->_init(ColorGroupResource::class);
    }
}
