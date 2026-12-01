<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsBlockMetaData\Model;

use Magento\Cms\Model\Block;
use Magento\Cms\Model\BlockFactory;
use Magento\Cms\Model\ResourceModel\Block as BlockResource;
use Magento\Framework\View\Page\Config;

/**
 * Sets the meta title, meta keywords and meta description of the page from a CMS block.
 */
class BlockMetaData
{
    /**
     * @param BlockFactory $blockFactory
     * @param BlockResource $blockResource
     * @param Config $pageConfig
     */
    public function __construct(
        protected BlockFactory $blockFactory,
        protected BlockResource $blockResource,
        protected Config $pageConfig
    ) {
    }

    /**
     * Applies the meta data of the CMS block to the page, if the block is active in the store.
     *
     * Empty fields are left out.
     *
     * @param string $blockId ID or identifier, like in the widget
     * @param int $storeId
     *
     * @return void
     */
    public function apply(string $blockId, int $storeId): void
    {
        $block = $this->loadBlock($blockId, $storeId);

        if ($block === null) {
            return;
        }

        $title = $this->getValue($block, 'meta_title');

        if ($title !== '') {
            $this->pageConfig->getTitle()->set($title);
        }

        $keywords = $this->getValue($block, 'meta_keywords');

        if ($keywords !== '') {
            $this->pageConfig->setKeywords($keywords);
        }

        $description = $this->getValue($block, 'meta_description');

        if ($description !== '') {
            $this->pageConfig->setDescription($description);
        }
    }

    /**
     * Loads the block like the widget does: by ID or identifier, only if it is active and assigned to the store.
     *
     * @param string $blockId
     * @param int $storeId
     *
     * @return Block|null
     */
    private function loadBlock(string $blockId, int $storeId): ?Block
    {
        $block = $this->blockFactory->create();

        // the resource model loads only blocks of this store view and of all store views
        $block->setData('store_id', $storeId);

        $this->blockResource->load($block, $blockId);

        return $block->getId() && $block->isActive() ? $block : null;
    }

    /**
     * Returns the trimmed value of the field.
     *
     * @param Block $block
     * @param string $field
     *
     * @return string
     */
    private function getValue(Block $block, string $field): string
    {
        $value = $block->getData($field);

        return is_string($value) ? trim($value) : '';
    }
}
