<?php

namespace App\Support;

final class Like
{
    /**
     * Build a "%term%" pattern with LIKE wildcards in user input escaped.
     */
    public static function contains(string $term): string
    {
        return '%'.addcslashes(trim($term), '\\%_').'%';
    }
}
