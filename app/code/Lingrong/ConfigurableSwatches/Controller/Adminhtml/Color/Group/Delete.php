<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Controller\Adminhtml\Color\Group;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;

class Delete extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Lingrong_ConfigurableSwatches::color_group';

    public function __construct(
        Context $context,
        private readonly \Lingrong\ConfigurableSwatches\Model\ColorGroupFactory $colorGroupFactory,
        private readonly \Lingrong\ConfigurableSwatches\Model\ResourceModel\ColorGroup $resource
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $id = (int)$this->getRequest()->getParam('id');
        if ($id) {
            $model = $this->colorGroupFactory->create();
            $this->resource->load($model, $id);
            if ($model->getId()) {
                try {
                    $this->resource->delete($model);
                    $this->messageManager->addSuccessMessage(__('The color group has been deleted.'));
                } catch (\Throwable $e) {
                    $this->messageManager->addErrorMessage(__('Unable to delete this color group.'));
                }
            }
        }
        return $resultRedirect->setPath('*/*/');
    }
}
