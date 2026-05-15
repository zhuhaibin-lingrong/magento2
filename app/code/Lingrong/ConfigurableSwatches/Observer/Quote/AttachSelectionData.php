<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Observer\Quote;

use Magento\ConfigurableProduct\Model\Product\Type\Configurable as ConfigurableType;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Model\Quote\Item;

class AttachSelectionData implements ObserverInterface
{
    private const OPTION_ADDITIONAL = 'additional_options';

    private const LCS_FLAG = 'lcs';

    /** @var string[] */
    private const REQUIRED_MEASURES = ['bust', 'waist', 'hips', 'hollow_to_floor', 'height'];

    private Json $json;

    public function __construct(Json $json)
    {
        $this->json = $json;
    }

    public function execute(Observer $observer): void
    {
        $items = $observer->getData('items');
        if (!is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if (!$item instanceof Item) {
                continue;
            }
            if ($item->getParentItem()) {
                continue;
            }
            if ($item->getProductType() !== ConfigurableType::TYPE_CODE) {
                continue;
            }
            $this->syncAdditionalOptions($item);
        }
    }

    private function syncAdditionalOptions(Item $item): void
    {
        $buyRequest = $item->getBuyRequest();
        $isCustom = (string) $buyRequest->getData('lingrong_is_custom') === '1';

        if (!$isCustom) {
            $this->writeAdditionalOptions($item, []);
            return;
        }

        $terms = (string) $buyRequest->getData('lingrong_custom_terms');
        if ($terms !== '1') {
            throw new LocalizedException(__('Please confirm custom size terms.'));
        }

        $payloadRaw = (string) $buyRequest->getData('lingrong_custom_payload');
        if ($payloadRaw === '') {
            throw new LocalizedException(__('Please complete required measurements.'));
        }

        try {
            $payload = $this->json->unserialize($payloadRaw);
        } catch (\InvalidArgumentException $e) {
            throw new LocalizedException(__('Invalid custom size data.'), $e);
        }

        if (!is_array($payload)) {
            throw new LocalizedException(__('Invalid custom size data.'));
        }

        foreach (self::REQUIRED_MEASURES as $key) {
            if (empty($payload[$key])) {
                throw new LocalizedException(__('Please complete required measurements.'));
            }
        }

        $this->writeAdditionalOptions($item, $this->buildDisplayRows($payload));
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<int, array<string, mixed>>
     */
    private function buildDisplayRows(array $payload): array
    {
        $unit = isset($payload['unit']) ? (string) $payload['unit'] : 'inch';
        $lines = [];
        foreach (self::REQUIRED_MEASURES as $key) {
            $lines[] = $this->measureLabel($key) . ': ' . (string) $payload[$key] . ' ' . $unit;
        }
        if (!empty($payload['extra_length'])) {
            $lines[] = (string) __('Extra Length') . ': ' . (string) $payload['extra_length'] . ' ' . $unit;
        }

        return [
            [
                'label' => (string) __('Custom Size'),
                'value' => (string) __('Yes (non-returnable per confirmed terms)'),
                self::LCS_FLAG => 1,
            ],
            [
                'label' => (string) __('Measurements'),
                'value' => implode("\n", $lines),
                self::LCS_FLAG => 1,
            ],
        ];
    }

    private function measureLabel(string $key): string
    {
        $map = [
            'bust' => __('Bust'),
            'waist' => __('Waist'),
            'hips' => __('Hips'),
            'hollow_to_floor' => __('Hollow to Floor'),
            'height' => __('Height (Bare Foot)'),
        ];

        return (string) ($map[$key] ?? __($key));
    }

    /**
     * @param array<int, array<string, mixed>> $lcsRows
     */
    private function writeAdditionalOptions(Item $item, array $lcsRows): void
    {
        $merged = [];
        $existingOption = $item->getOptionByCode(self::OPTION_ADDITIONAL);

        if ($existingOption && $existingOption->getValue() !== '') {
            try {
                $decoded = $this->json->unserialize($existingOption->getValue());
            } catch (\InvalidArgumentException $e) {
                $decoded = [];
            }
            if (is_array($decoded)) {
                foreach ($decoded as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    if (!empty($row[self::LCS_FLAG])) {
                        continue;
                    }
                    $merged[] = $row;
                }
            }
        }

        foreach ($lcsRows as $row) {
            $merged[] = $row;
        }

        if ($merged === []) {
            $item->removeOption(self::OPTION_ADDITIONAL);
            return;
        }

        $serialized = $this->json->serialize($merged);
        $existing = $item->getOptionByCode(self::OPTION_ADDITIONAL);
        if ($existing) {
            $existing->setValue($serialized);
            return;
        }

        $item->addOption(
            [
                'product_id' => (int) $item->getProductId(),
                'code' => self::OPTION_ADDITIONAL,
                'value' => $serialized,
            ]
        );
    }
}
