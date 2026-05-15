<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Controller\Adminhtml\Color\Group;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;

class Index extends Action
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
        $page->getConfig()->getTitle()->prepend(__('Swatch Color Groups'));
        return $page;
    }
}
