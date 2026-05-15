<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Block\Adminhtml\ColorGroup\Edit;

use Magento\Backend\Block\Widget\Context;
use Magento\Framework\App\RequestInterface;

class GenericButton
{
    public function __construct(
        protected Context $context,
        protected RequestInterface $request
    ) {
    }

    public function getId(): ?int
    {
        $v = $this->request->getParam('id');
        return $v ? (int)$v : null;
    }

    public function getUrl(string $route = '', array $params = []): string
    {
        return $this->context->getUrlBuilder()->getUrl($route, $params);
    }
}
