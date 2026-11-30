<?php

declare(strict_types=1);

namespace App\Traits;

trait Visibility
{
    protected static function visibilityCondition(string $prefix = 'p.', string $placeholder = ':viewer_id'): ?string
    {
        if (self::container()->user()->admin()) {
            return null;
        }

        return '(' . $prefix . 'post_hidden = 0 OR ' . $prefix . 'post_user_id = ' . $placeholder . ')';
    }

    protected static function visibilityParams(int $viewer_id): array
    {
        return self::visibilityCondition() === null ? [] : ['viewer_id' => $viewer_id];
    }
}
