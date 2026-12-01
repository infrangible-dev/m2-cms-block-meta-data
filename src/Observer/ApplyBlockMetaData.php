<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsBlockMetaData\Observer;

use FeWeDev\Base\Variables;
use Infrangible\CmsBlockMetaData\Model\BlockMetaData;
use Infrangible\CmsBlockMetaData\Model\WidgetBlocks;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Theme\Block\Html\Title;

/**
 * Applies the meta data of the CMS blocks shown with the widget "CMS Static Block" to the page.
 *
 * Runs after the blocks of the layout are created, so the meta data of the blocks replaces the one of the page, and
 * before the head of the page is rendered. With several blocks, the values of the last one win.
 *
 * The heading of the page shows the page title if the page sets no heading of its own; it is kept, so that only the
 * meta title changes.
 */
class ApplyBlockMetaData implements ObserverInterface
{
    /**
     * @param WidgetBlocks $widgetBlocks
     * @param BlockMetaData $blockMetaData
     * @param StoreManagerInterface $storeManager
     * @param Variables $variables
     */
    public function __construct(
        protected WidgetBlocks $widgetBlocks,
        protected BlockMetaData $blockMetaData,
        protected StoreManagerInterface $storeManager,
        protected Variables $variables
    ) {
    }

    /**
     * Applies the meta data of the widget blocks of the layout.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $layout = $observer->getData('layout');

        if (! $layout instanceof LayoutInterface) {
            return;
        }

        $blockIds = $this->widgetBlocks->getBlockIds($layout);

        if (count($blockIds) === 0) {
            return;
        }

        try {
            $storeId = $this->variables->intValue($this->storeManager->getStore()->getId());
        } catch (NoSuchEntityException) {
            return;
        }

        $this->keepHeading($layout);

        foreach ($blockIds as $blockId) {
            $this->blockMetaData->apply($blockId, $storeId);
        }
    }

    /**
     * Sets the current heading of the page as fixed heading, so that a new meta title does not change it.
     *
     * @param LayoutInterface $layout
     *
     * @return void
     */
    private function keepHeading(LayoutInterface $layout): void
    {
        $titleBlock = $layout->getBlock('page.main.title');

        if ($titleBlock instanceof Title) {
            $titleBlock->setPageTitle((string)$titleBlock->getPageHeading());
        }
    }
}
