<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CmsBlockMetaData\Model;

use Magento\Cms\Block\Page;
use Magento\Cms\Block\Widget\Block;
use Magento\Cms\Model\Page as PageModel;
use Magento\Framework\Filter\Template\Tokenizer\ParameterFactory;
use Magento\Framework\View\LayoutInterface;

/**
 * Finds the CMS blocks that the page shows with the widget "CMS Static Block".
 *
 * The widget can be placed as widget instance in the layout or as widget directive in the content of the CMS page.
 * Magento renders the content of the page after the head of the page, so the directives are read from the content.
 */
class WidgetBlocks
{
    /** Widget directives in content, like {{widget type="Magento\Cms\Block\Widget\Block" block_id="5"}}. */
    private const DIRECTIVE_PATTERN = '/{{widget(\s.*?)}}/si';

    /**
     * @param ParameterFactory $parameterFactory
     */
    public function __construct(protected ParameterFactory $parameterFactory)
    {
    }

    /**
     * Returns the IDs or identifiers of the CMS blocks in the order in which the page shows them.
     *
     * @param LayoutInterface $layout
     *
     * @return string[]
     */
    public function getBlockIds(LayoutInterface $layout): array
    {
        $blockIds = [];

        foreach ($layout->getAllBlocks() as $block) {
            if ($block instanceof Block) {
                $blockIds[] = $this->stringValue($block->getData('block_id'));
            } elseif ($block instanceof Page) {
                $page = $block->getPage();

                if ($page instanceof PageModel) {
                    array_push($blockIds, ...$this->getContentBlockIds($this->stringValue($page->getContent())));
                }
            }
        }

        return array_values(array_filter($blockIds, static fn(string $blockId): bool => $blockId !== ''));
    }

    /**
     * Returns the IDs or identifiers of the CMS blocks in the widget directives of the content.
     *
     * @param string $content
     *
     * @return string[]
     */
    public function getContentBlockIds(string $content): array
    {
        if (preg_match_all(self::DIRECTIVE_PATTERN, $content, $matches) === false) {
            return [];
        }

        $blockIds = [];

        foreach ($matches[ 1 ] as $parameters) {
            $tokenizer = $this->parameterFactory->create();

            $tokenizer->setString($parameters);

            $values = $tokenizer->tokenize();
            $type = ltrim($this->stringValue($values[ 'type' ] ?? ''), '\\');

            if ($type !== '' && is_a($type, Block::class, true)) {
                $blockIds[] = $this->stringValue($values[ 'block_id' ] ?? '');
            }
        }

        return $blockIds;
    }

    /**
     * Returns the trimmed text of a scalar value, otherwise an empty string.
     *
     * @param mixed $value
     *
     * @return string
     */
    private function stringValue(mixed $value): string
    {
        return is_scalar($value) ? trim((string)$value) : '';
    }
}
