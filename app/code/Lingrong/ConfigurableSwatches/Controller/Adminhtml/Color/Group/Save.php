<?php
declare(strict_types=1);

namespace Lingrong\ConfigurableSwatches\Controller\Adminhtml\Color\Group;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;

class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Lingrong_ConfigurableSwatches::color_group';

    public function __construct(
        Context $context,
        private readonly \Lingrong\ConfigurableSwatches\Model\ColorGroupFactory $colorGroupFactory,
        private readonly \Lingrong\ConfigurableSwatches\Model\ResourceModel\ColorGroup $resource
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $data = $this->getRequest()->getPostValue();
        if (!$data) {
            return $resultRedirect->setPath('*/*/');
        }
        $id = isset($data['group_id']) ? (int)$data['group_id'] : 0;
        try {
            $this->validate($data);
            $model = $this->colorGroupFactory->create();
            if ($id) {
                $this->resource->load($model, $id);
                if (!$model->getId()) {
                    throw new LocalizedException(__('This color group no longer exists.'));
                }
            }
            $model->setData('attribute_code', trim((string)$data['attribute_code']));
            $model->setData('group_code', trim((string)$data['group_code']));
            $model->setData('label', trim((string)$data['label']));
            $model->setData('sort_order', (int)($data['sort_order'] ?? 0));
            $rep = trim((string)($data['representative_option_id'] ?? ''));
            $model->setData('representative_option_id', $rep === '' ? null : (int)$rep);
            $model->setData('option_ids', $this->normalizeOptionIds((string)($data['option_ids'] ?? '')));
            $this->resource->save($model);
            $this->messageManager->addSuccessMessage(__('The color group has been saved.'));
            if ($this->getRequest()->getParam('back')) {
                return $resultRedirect->setPath('*/*/edit', ['id' => $model->getId()]);
            }
            return $resultRedirect->setPath('*/*/');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('Something went wrong while saving the color group.'));
        }
        return $resultRedirect->setPath('*/*/edit', ['id' => $id]);
    }

    private function validate(array $data): void
    {
        $code = trim((string)($data['group_code'] ?? ''));
        if ($code === '' || !preg_match('/^[a-z0-9_]+$/', $code)) {
            throw new LocalizedException(
                __('Group Code must be lowercase letters, numbers and underscores only (e.g. pink_group).')
            );
        }
        $attr = trim((string)($data['attribute_code'] ?? ''));
        if ($attr === '') {
            throw new LocalizedException(__('Attribute Code is required.'));
        }
        if (trim((string)($data['label'] ?? '')) === '') {
            throw new LocalizedException(__('Group Label is required.'));
        }
        $normalized = $this->normalizeOptionIds((string)($data['option_ids'] ?? ''));
        if ($normalized === '[]') {
            throw new LocalizedException(__('Please enter at least one color option ID.'));
        }
    }

    private function normalizeOptionIds(string $input): string
    {
        $input = trim($input);
        if ($input === '') {
            return '[]';
        }
        $decoded = json_decode($input, true);
        if (is_array($decoded)) {
            $ids = array_map('intval', $decoded);
        } else {
            $parts = preg_split('/[\s,]+/', $input, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $ids = array_map('intval', $parts);
        }
        $ids = array_values(array_unique(array_filter($ids, static fn (int $v): bool => $v > 0)));
        return (string)json_encode($ids, JSON_THROW_ON_ERROR);
    }
}
