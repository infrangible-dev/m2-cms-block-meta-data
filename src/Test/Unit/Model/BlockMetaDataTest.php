<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsBlockMetaData\Test\Unit\Model;

use Infrangible\CmsBlockMetaData\Model\BlockMetaData;
use Magento\Cms\Model\Block;
use Magento\Cms\Model\BlockFactory;
use Magento\Cms\Model\ResourceModel\Block as BlockResource;
use Magento\Framework\View\Page\Config;
use Magento\Framework\View\Page\Title;
use PHPUnit\Framework\TestCase;

/**
 * Tests applying the meta data of a CMS block to the page.
 */
class BlockMetaDataTest extends TestCase
{
    /** @var array<string, string> page values set by the class */
    private array $pageValues = [];

    /** @var list<string> data set on the block and value it was loaded with */
    private array $loadedWith = [];

    /**
     * Applies the block with the data to a recording page configuration.
     *
     * @param array<string, mixed>|null $data data of the loaded block, null if it does not exist
     * @param bool $active
     *
     * @return void
     */
    private function apply(?array $data, bool $active = true): void
    {
        $block = $this->createStub(Block::class);
        $block->method('setData')->willReturnCallback(
            function (string $key, mixed $value = null) use ($block): Block {
                $this->loadedWith[] = $key . '=' . (is_scalar($value) ? $value : '');

                return $block;
            }
        );
        $block->method('getId')->willReturn($data === null ? null : '4');
        $block->method('isActive')->willReturn($active);
        $block->method('getData')->willReturnCallback(fn(string $key = '') => $data[ $key ] ?? null);

        $blockFactory = $this->createStub(BlockFactory::class);
        $blockFactory->method('create')->willReturn($block);

        $blockResource = $this->createStub(BlockResource::class);
        $blockResource->method('load')->willReturnCallback(
            function (Block $object, string $value) use ($blockResource): BlockResource {
                $this->loadedWith[] = $value;

                return $blockResource;
            }
        );

        $title = $this->createStub(Title::class);
        $title->method('set')->willReturnCallback(
            function (string $value): void {
                $this->pageValues[ 'title' ] = $value;
            }
        );

        $pageConfig = $this->createStub(Config::class);
        $pageConfig->method('getTitle')->willReturn($title);
        $pageConfig->method('setKeywords')->willReturnCallback(
            function (string $value): void {
                $this->pageValues[ 'keywords' ] = $value;
            }
        );
        $pageConfig->method('setDescription')->willReturnCallback(
            function (string $value): void {
                $this->pageValues[ 'description' ] = $value;
            }
        );

        (new BlockMetaData($blockFactory, $blockResource, $pageConfig))->apply('landing-text', 2);
    }

    /**
     * Filled fields are set on the page, trimmed; the block is loaded for the store by its ID or identifier.
     *
     * @return void
     */
    public function testApply(): void
    {
        $this->apply(
            ['meta_title' => ' Landing Page ', 'meta_keywords' => 'bags, travel', 'meta_description' => 'All bags']
        );

        $this->assertSame(
            ['title' => 'Landing Page', 'keywords' => 'bags, travel', 'description' => 'All bags'],
            $this->pageValues
        );
        $this->assertSame(['store_id=2', 'landing-text'], $this->loadedWith);
    }

    /**
     * Empty fields leave the values of the page.
     *
     * @return void
     */
    public function testApplyWithEmptyFields(): void
    {
        $this->apply(['meta_title' => '', 'meta_keywords' => null, 'meta_description' => 'Only the description']);

        $this->assertSame(['description' => 'Only the description'], $this->pageValues);
    }

    /**
     * Missing and inactive blocks change nothing.
     *
     * @return void
     */
    public function testApplyWithoutActiveBlock(): void
    {
        $this->apply(null);
        $this->apply(['meta_title' => 'Inactive'], false);

        $this->assertSame([], $this->pageValues);
    }
}
