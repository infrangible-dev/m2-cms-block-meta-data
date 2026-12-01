<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsBlockMetaData\Test\Unit\Model;

use Infrangible\CmsBlockMetaData\Model\WidgetBlocks;
use Magento\Cms\Block\Page;
use Magento\Cms\Block\Widget\Block;
use Magento\Cms\Model\Page as PageModel;
use Magento\Framework\Filter\Template\Tokenizer\Parameter;
use Magento\Framework\Filter\Template\Tokenizer\ParameterFactory;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests finding the CMS blocks of the widgets in the layout and in the content of CMS pages.
 */
class WidgetBlocksTest extends TestCase
{
    /**
     * Returns the class with a factory that creates real tokenizers.
     *
     * @return WidgetBlocks
     */
    private function createWidgetBlocks(): WidgetBlocks
    {
        $parameterFactory = $this->createStub(ParameterFactory::class);
        $parameterFactory->method('create')->willReturnCallback(static fn(): Parameter => new Parameter());

        return new WidgetBlocks($parameterFactory);
    }

    /**
     * Directives of the widget "CMS Static Block" give their block, with escaped or plain class names; other widgets
     * and directives without block are left out.
     *
     * @return void
     */
    public function testGetContentBlockIds(): void
    {
        $content = '<p>Intro</p>' .
            '{{widget type="Magento\\\\Cms\\\\Block\\\\Widget\\\\Block" template="widget/static_block/default.phtml" ' .
            'block_id="5"}}' .
            '{{widget type="Magento\\CatalogWidget\\Block\\Product\\ProductsList" products_count="5"}}' .
            '{{WIDGET type="\\Magento\\Cms\\Block\\Widget\\Block" block_id=\'landing-text\'}}' .
            '{{widget type="Magento\\Cms\\Block\\Widget\\Block"}}' .
            '{{block id="footer_links"}}';

        $this->assertSame(['5', 'landing-text', ''], $this->createWidgetBlocks()->getContentBlockIds($content));
    }

    /**
     * Content without widgets has no blocks.
     *
     * @return void
     */
    public function testGetContentBlockIdsWithoutWidgets(): void
    {
        $this->assertSame([], $this->createWidgetBlocks()->getContentBlockIds('<p>{{store url=""}}</p>'));
    }

    /**
     * Widget instances and the directives in the content of the CMS page are returned in layout order.
     *
     * @return void
     */
    public function testGetBlockIds(): void
    {
        $widget = $this->createStub(Block::class);
        $widget->method('getData')->willReturnMap([['block_id', null, '7']]);

        $emptyWidget = $this->createStub(Block::class);
        $emptyWidget->method('getData')->willReturnMap([['block_id', null, null]]);

        $pageModel = $this->createStub(PageModel::class);
        $pageModel->method('getContent')->willReturn(
            '{{widget type="Magento\\\\Cms\\\\Block\\\\Widget\\\\Block" block_id="3"}}'
        );

        $page = $this->createStub(Page::class);
        $page->method('getPage')->willReturn($pageModel);

        $layout = $this->createStub(LayoutInterface::class);
        $layout->method('getAllBlocks')->willReturn(
            [$this->createStub(Template::class), $page, $emptyWidget, $widget]
        );

        $this->assertSame(['3', '7'], $this->createWidgetBlocks()->getBlockIds($layout));
    }
}
