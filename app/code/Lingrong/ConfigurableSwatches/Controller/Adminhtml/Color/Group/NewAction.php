<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Controller\Adminhtml\Color\Group;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\ForwardFactory;

class NewAction extends Action
{
    public const ADMIN_RESOURCE = 'Lingrong_ConfigurableSwatches::color_group';

    public function __construct(
        Context $context,
        private readonly ForwardFactory $forwardFactory
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        return $this->forwardFactory->create()->forward('edit');
    }
}
