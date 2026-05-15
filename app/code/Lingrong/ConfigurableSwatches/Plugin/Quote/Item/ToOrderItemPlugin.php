<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Plugin\Quote\Item;

use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\ToOrderItem;
use Magento\Sales\Api\Data\OrderItemInterface;

class ToOrderItemPlugin
{
    private const ADDITIONAL_OPTIONS_CODE = 'additional_options';

    private Json $json;

    public function __construct(Json $json)
    {
        $this->json = $json;
    }

    /**
     * @param ToOrderItem $subject
     * @param OrderItemInterface $orderItem
     * @param Item $item
     * @param array $data
     * @return OrderItemInterface
     */
    public function afterConvert(ToOrderItem $subject, OrderItemInterface $orderItem, $item, $data = [])
    {
        if (!$item instanceof Item) {
            return $orderItem;
        }

        $option = $item->getOptionByCode(self::ADDITIONAL_OPTIONS_CODE);
        if (!$option || $option->getValue() === '') {
            return $orderItem;
        }

        try {
            $decoded = $this->json->unserialize($option->getValue());
        } catch (\InvalidArgumentException $e) {
            return $orderItem;
        }

        if (!is_array($decoded) || $decoded === []) {
            return $orderItem;
        }

        $productOptions = $orderItem->getProductOptions() ?: [];
        $existing = $productOptions[self::ADDITIONAL_OPTIONS_CODE] ?? [];
        if (!is_array($existing)) {
            $existing = [];
        }

        $productOptions[self::ADDITIONAL_OPTIONS_CODE] = array_values(array_merge($existing, $decoded));
        $orderItem->setProductOptions($productOptions);

        return $orderItem;
    }
}
