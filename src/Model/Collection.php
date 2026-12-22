<?php

declare(strict_types=1);

namespace Chekit\Model;

/**
 * One page of a list: {object: "list", data, has_more, next_cursor}.
 *
 * Iterate the page with foreach ($page->data as $item), or every page with
 * foreach ($page->autoPagingIterator() as $item) — further pages are fetched as you go.
 *
 * @property-read list<ChekitObject> $data
 * @property-read bool $has_more
 * @property-read string|null $next_cursor
 */
class Collection extends ChekitObject
{
    /** @var (callable(array<string, mixed>): Collection)|null */
    private $fetch;

    /** @var array<string, mixed> */
    private $params = [];

    /**
     * Lets the list fetch its following pages with the same filters.
     *
     * @internal
     * @param callable(array<string, mixed>): Collection $fetch
     * @param array<string, mixed> $params
     */
    public function withPaging(callable $fetch, array $params): self
    {
        $this->fetch = $fetch;
        $this->params = $params;
        return $this;
    }

    public function hasMore(): bool
    {
        return (bool) $this->get('has_more', false);
    }

    /** @return list<ChekitObject> */
    public function items(): array
    {
        return $this->get('data', []);
    }

    /**
     * Every object across all pages, newest first, fetching the next page only when needed.
     *
     * @return \Generator<int, ChekitObject>
     */
    public function autoPagingIterator(): \Generator
    {
        $page = $this;
        while (true) {
            foreach ($page->items() as $item) {
                yield $item;
            }
            $cursor = $page->get('next_cursor');
            if (!$page->hasMore() || $cursor === null || $page->fetch === null) {
                return;
            }
            $params = $page->params;
            unset($params['ending_before']);
            $params['starting_after'] = $cursor;
            $next = ($page->fetch)($params);
            $next->withPaging($page->fetch, $params);
            $page = $next;
        }
    }
}
