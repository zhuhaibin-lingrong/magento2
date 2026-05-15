<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\ViewModel;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Cart configure: restore lingrong_* from quote item buy request into the widget.
 */
class QuoteItemCustomSizeRestore implements ArgumentInterface
{
    private RequestInterface $request;

    private CheckoutSession $checkoutSession;

    private Json $json;

    public function __construct(
        RequestInterface $request,
        CheckoutSession $checkoutSession,
        Json $json
    ) {
        $this->request = $request;
        $this->checkoutSession = $checkoutSession;
        $this->json = $json;
    }

    public function getSerializedRestoreData(): string
    {
        $itemId = (int) $this->request->getParam('id');
        if ($itemId <= 0) {
            return '{}';
        }

        $item = $this->checkoutSession->getQuote()->getItemById($itemId);
        if (!$item) {
            return '{}';
        }

        $buyRequest = $item->getBuyRequest();
        $payload = [
            'is_custom' => (string) $buyRequest->getData('lingrong_is_custom'),
            'terms' => (string) $buyRequest->getData('lingrong_custom_terms'),
            'payload' => $buyRequest->getData('lingrong_custom_payload'),
        ];

        return $this->json->serialize($payload);
    }
}
