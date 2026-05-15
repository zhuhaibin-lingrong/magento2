<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Block\Adminhtml\ColorGroup\Edit;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

class DeleteButton extends GenericButton implements ButtonProviderInterface
{
    public function getButtonData(): array
    {
        $id = $this->getId();
        if (!$id) {
            return [];
        }
        return [
            'label' => __('Delete'),
            'class' => 'delete',
            'on_click' => 'deleteConfirm(\'' . __('Are you sure you want to delete this color group?') .
                '\', \'' . $this->getUrl('*/*/delete', ['id' => $id]) . '\', {data: {}})',
            'sort_order' => 20,
        ];
    }
}
