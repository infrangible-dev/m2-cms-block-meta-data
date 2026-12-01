<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsBlockMetaData\Test\Unit\Observer;

use FeWeDev\Base\Variables;
use Infrangible\CmsBlockMetaData\Model\BlockMetaData;
use Infrangible\CmsBlockMetaData\Model\WidgetBlocks;
use Infrangible\CmsBlockMetaData\Observer\ApplyBlockMetaData;
use Magento\Framework\Event\Observer;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Theme\Block\Html\Title;
use PHPUnit\Framework\TestCase;

/**
 * Tests applying the meta data of all widget blocks of the layout.
 */
class ApplyBlockMetaDataTest extends TestCase
{
    /**
     * Runs the observer with the event data and returns the applied blocks with their store.
     *
     * @param array<string, mixed> $eventData
     *
     * @return list<string>
     */
    private function observe(array $eventData): array
    {
        $applied = [];

        $widgetBlocks = $this->createStub(WidgetBlocks::class);
        $widgetBlocks->method('getBlockIds')->willReturn(['3', 'landing-text']);

        $blockMetaData = $this->createStub(BlockMetaData::class);
        $blockMetaData->method('apply')->willReturnCallback(
            function (string $blockId, int $storeId) use (&$applied): void {
                $applied[] = $blockId . '@' . $storeId;
            }
        );

        $store = $this->createStub(Store::class);
        $store->method('getId')->willReturn('2');

        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $observer = new ApplyBlockMetaData($widgetBlocks, $blockMetaData, $storeManager, new Variables());

        $observer->execute(new Observer($eventData));

        return $applied;
    }

    /**
     * The blocks are applied in layout order for the current store.
     *
     * @return void
     */
    public function testExecute(): void
    {
        $this->assertSame(
            ['3@2', 'landing-text@2'],
            $this->observe(['layout' => $this->createStub(LayoutInterface::class)])
        );
    }

    /**
     * The current heading of the page is fixed before the meta title changes.
     *
     * @return void
     */
    public function testExecuteKeepsHeading(): void
    {
        $pageTitles = [];

        $titleBlock = $this->createStub(Title::class);
        $titleBlock->method('getPageHeading')->willReturn('Customer Login');
        $titleBlock->method('setPageTitle')->willReturnCallback(
            function (string $pageTitle) use (&$pageTitles): void {
                $pageTitles[] = $pageTitle;
            }
        );

        $layout = $this->createStub(LayoutInterface::class);
        $layout->method('getBlock')->willReturnMap([['page.main.title', $titleBlock]]);

        $this->observe(['layout' => $layout]);

        $this->assertSame(['Customer Login'], $pageTitles);
    }

    /**
     * Without layout nothing is applied.
     *
     * @return void
     */
    public function testExecuteWithoutLayout(): void
    {
        $this->assertSame([], $this->observe([]));
    }
}
