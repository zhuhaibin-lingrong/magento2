<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Model;

use Lingrong\ConfigurableSwatches\Model\ResourceModel\ColorGroup\CollectionFactory;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;

class ColorGroupFrontendConfig
{
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly Config $moduleConfig,
        private readonly Configurable $configurableType
    ) {
    }

    public function buildJson(ProductInterface $product): string
    {
        if ($product->getTypeId() !== Configurable::TYPE_CODE) {
            return $this->encode(false, [], '');
        }
        $attributeCode = $this->moduleConfig->getColorAttributeCode((int)$product->getStoreId());
        if ($attributeCode === '' || !$this->productUsesConfigurableAttribute($product, $attributeCode)) {
            return $this->encode(false, [], $attributeCode);
        }
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('attribute_code', $attributeCode)->setOrder('sort_order', 'ASC');
        $groups = [];
        foreach ($collection as $row) {
            $raw = (string)$row->getData('option_ids');
            $ids = json_decode($raw, true);
            if (!is_array($ids)) {
                $ids = [];
            }
            $groups[] = [
                'id' => (int)$row->getId(),
                'code' => (string)$row->getData('group_code'),
                'label' => (string)$row->getData('label'),
                'sortOrder' => (int)$row->getData('sort_order'),
                'representativeOptionId' => $row->getData('representative_option_id') !== null
                    ? (int)$row->getData('representative_option_id') : null,
                'optionIds' => array_values(array_unique(array_map('intval', $ids))),
            ];
        }
        return $this->encode($groups !== [], $groups, $attributeCode);
    }

    private function encode(bool $enabled, array $groups, string $attributeCode): string
    {
        return (string)json_encode(
            [
                'enabled' => $enabled,
                'groups' => $groups,
                'attributeCode' => $attributeCode,
            ],
            JSON_THROW_ON_ERROR
        );
    }

    private function productUsesConfigurableAttribute(ProductInterface $product, string $attributeCode): bool
    {
        foreach ($this->configurableType->getConfigurableAttributes($product) as $attr) {
            if ($attr->getProductAttribute() && $attr->getProductAttribute()->getAttributeCode() === $attributeCode) {
                return true;
            }
        }
        return false;
    }
}
