<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Model\ResourceModel\ColorGroup;

use Lingrong\ConfigurableSwatches\Model\ColorGroup;
use Lingrong\ConfigurableSwatches\Model\ResourceModel\ColorGroup as ColorGroupResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(ColorGroup::class, ColorGroupResource::class);
    }
}
