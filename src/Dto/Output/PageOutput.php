<?php

namespace App\Dto\Output;

use App\Pagination\Page;

/**
 * @template T
 */
final readonly class PageOutput
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        public array $items,
        public int $page,
        public int $limit,
        public int $total,
        public int $pages,
    ) {
    }

    /**
     * @template E
     * @template R
     *
     * @param Page<E>        $page
     * @param callable(E): R $map
     *
     * @return self<R>
     */
    public static function fromPage(Page $page, callable $map): self
    {
        return new self(array_map($map, $page->items), $page->page, $page->limit, $page->total, $page->getPages());
    }
}
