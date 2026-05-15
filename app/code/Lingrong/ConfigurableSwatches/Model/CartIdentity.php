<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Model;

use Magento\Framework\DataObject;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Fingerprint for quote line merge: same super_attribute (e.g. color + size) + same custom payload => merge qty.
 */
class CartIdentity
{
    private Json $json;

    public function __construct(Json $json)
    {
        $this->json = $json;
    }

    public function fingerprintFromBuyRequest(DataObject $buyRequest): string
    {
        $super = $buyRequest->getSuperAttribute();
        if (!is_array($super)) {
            $super = [];
        }
        $superNorm = [];
        foreach ($super as $attrId => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $superNorm[(string) $attrId] = (string) $value;
        }
        ksort($superNorm, SORT_STRING);
        $super = $superNorm;

        $isCustom = (string) $buyRequest->getData('lingrong_is_custom') === '1';
        $payloadRaw = (string) $buyRequest->getData('lingrong_custom_payload');
        $terms = (string) $buyRequest->getData('lingrong_custom_terms');

        $payloadNorm = '';
        if ($isCustom && $payloadRaw !== '') {
            try {
                $decoded = $this->json->unserialize($payloadRaw);
                $payloadNorm = is_array($decoded)
                    ? $this->json->serialize($this->ksortRecursive($decoded))
                    : '';
            } catch (\InvalidArgumentException $e) {
                $payloadNorm = '';
            }
        }

        $payload = $this->json->serialize([
            'super_attribute' => $super,
            'lingrong_is_custom' => $isCustom ? 1 : 0,
            'lingrong_custom_payload' => $isCustom ? $payloadNorm : '',
            'lingrong_custom_terms' => $isCustom ? $terms : '',
        ]);

        return hash('sha256', $payload);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function ksortRecursive(array $data): array
    {
        ksort($data);
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->ksortRecursive($value);
            }
        }
        return $data;
    }
}
