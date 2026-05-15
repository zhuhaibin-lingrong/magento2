<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class ColorGroup extends AbstractDb
{
    public const TABLE_NAME = 'lingrong_cs_color_group';

    protected function _construct(): void
    {
        $this->_init(self::TABLE_NAME, 'group_id');
    }
}
