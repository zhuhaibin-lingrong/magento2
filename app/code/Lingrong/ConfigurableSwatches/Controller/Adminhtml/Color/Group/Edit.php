<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Controller\Adminhtml\Color\Group;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;

class Edit extends Action
{
    public const ADMIN_RESOURCE = 'Lingrong_ConfigurableSwatches::color_group';

    public function __construct(
        Context $context,
        private readonly PageFactory $resultPageFactory
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $page = $this->resultPageFactory->create();
        $page->setActiveMenu('Lingrong_ConfigurableSwatches::color_group');
        $id = (int)$this->getRequest()->getParam('id');
        $page->getConfig()->getTitle()->prepend($id ? __('Edit Swatch Color Group') : __('New Swatch Color Group'));
        return $page;
    }
}
