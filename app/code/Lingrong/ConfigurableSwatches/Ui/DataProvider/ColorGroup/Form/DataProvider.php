<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Ui\DataProvider\ColorGroup\Form;

use Lingrong\ConfigurableSwatches\Model\ColorGroupFactory;
use Lingrong\ConfigurableSwatches\Model\ResourceModel\ColorGroup as ColorGroupResource;
use Lingrong\ConfigurableSwatches\Model\ResourceModel\ColorGroup\CollectionFactory;
use Magento\Framework\Api\Filter;
use Magento\Framework\App\RequestInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;

class DataProvider extends AbstractDataProvider
{
    private ?array $loadedData = null;

    public function __construct(
        $name,
        $primaryFieldName,
        $requestFieldName,
        CollectionFactory $collectionFactory,
        private readonly RequestInterface $request,
        private readonly ColorGroupFactory $colorGroupFactory,
        private readonly ColorGroupResource $resource,
        array $meta = [],
        array $data = []
    ) {
        $this->collection = $collectionFactory->create();
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }

    /**
     * Skip filters for "new entity" — Form::getDataSourceData() always calls addFilter(primaryField, $id)
     * before getData(); applying group_id = NULL on the collection breaks SQL and is unnecessary for this form.
     */
    public function addFilter(Filter $filter): void
    {
        $value = $filter->getValue();
        if ($value === null || $value === '' || $value === false) {
            return;
        }
        if ($filter->getField() === $this->getPrimaryFieldName() && (int)$value <= 0) {
            return;
        }
        parent::addFilter($filter);
    }

    public function getData(): array
    {
        if ($this->loadedData !== null) {
            return $this->loadedData;
        }

        $rawId = $this->request->getParam($this->requestFieldName);
        $id = ($rawId !== null && $rawId !== '') ? (int)$rawId : 0;
        if ($id > 0) {
            $model = $this->colorGroupFactory->create();
            $this->resource->load($model, $id);
            if ($model->getId()) {
                $row = $model->getData();
                $decoded = json_decode((string)($row['option_ids'] ?? ''), true);
                if (is_array($decoded)) {
                    $row['option_ids'] = implode(',', $decoded);
                }
                $this->loadedData = [
                    (string)$model->getId() => $row,
                ];
                return $this->loadedData;
            }
        }

        // Form::getDataSourceData() uses isset($data[$id]) where $id is the raw request param (null, '', '0', etc.).
        // A single '' key fails for id=0 and for invalid numeric ids — empty dataSource and endless spinner.
        $defaults = $this->getDefaultFormData();
        $formLookupId = $this->request->getParam($this->requestFieldName, null);
        $key = $this->resolveFormDataArrayKey($formLookupId);
        $this->loadedData = [$key => $defaults];

        return $this->loadedData;
    }

    /**
     * Key must match \Magento\Ui\Component\Form::getDataSourceData() lookup on the request id param.
     *
     * @return string|int|float
     */
    private function resolveFormDataArrayKey(mixed $formLookupId): string|int|float
    {
        if ($formLookupId === null || $formLookupId === false) {
            return '';
        }

        return $formLookupId;
    }

    /**
     * @return array<string, mixed>
     */
    private function getDefaultFormData(): array
    {
        return [
            'group_id' => '',
            'attribute_code' => 'color',
            'group_code' => '',
            'label' => '',
            'sort_order' => 0,
            'representative_option_id' => '',
            'option_ids' => '',
        ];
    }
}
