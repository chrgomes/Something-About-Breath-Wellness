<?php
declare(strict_types=1);

namespace App\Core;

final class Paginator
{
    public readonly int $pages;
    public readonly int $offset;

    public function __construct(public readonly int $total, public readonly int $page, public readonly int $perPage = 20)
    {
        $this->pages = max(1, (int) ceil($total / max(1, $perPage)));
        $this->offset = (max(1, min($page, $this->pages)) - 1) * $perPage;
    }

    public static function fromRequest(int $total, Request $request, int $perPage = 20): self
    {
        return new self($total, max(1, (int) $request->query('page', 1)), $perPage);
    }

    public function limitSql(): string
    {
        return sprintf(' LIMIT %d OFFSET %d', $this->perPage, $this->offset);
    }

    /** Render Bootstrap pagination keeping the current query string. */
    public function links(): string
    {
        if ($this->pages <= 1) {
            return '';
        }
        $q = $_GET;
        $current = max(1, min($this->page, $this->pages));
        $html = '<nav aria-label="Pagination"><ul class="pagination pagination-sm mb-0">';
        $window = range(max(1, $current - 2), min($this->pages, $current + 2));
        $link = function (int $p, string $label, bool $disabled = false, bool $active = false) use ($q): string {
            $q['page'] = $p;
            $cls = 'page-item' . ($disabled ? ' disabled' : '') . ($active ? ' active' : '');
            $aria = $active ? ' aria-current="page"' : '';
            return '<li class="' . $cls . '"><a class="page-link" href="?' . e(http_build_query($q)) . '"' . $aria . '>' . $label . '</a></li>';
        };
        $html .= $link($current - 1, '&laquo;<span class="visually-hidden"> Previous</span>', $current <= 1);
        foreach ($window as $p) {
            $html .= $link($p, (string) $p, false, $p === $current);
        }
        $html .= $link($current + 1, '&raquo;<span class="visually-hidden"> Next</span>', $current >= $this->pages);
        return $html . '</ul></nav>';
    }
}
