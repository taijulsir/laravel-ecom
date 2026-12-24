<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class ProductSearch
{
    public const SORTS = ['newest', 'price_asc', 'price_desc', 'name'];

    private const STOPWORDS = [
        'a', 'about', 'an', 'are', 'as', 'at', 'be', 'by', 'com', 'de', 'en', 'for', 'from', 'how', 'i', 'in', 'is', 'it',
        'la', 'of', 'on', 'or', 'that', 'the', 'this', 'to', 'was', 'what', 'when', 'where', 'who', 'will', 'with', 'und', 'www',
    ];

    public static function apply(Builder $query, string $term): void
    {
        // Keeping only letters, digits and "_" stops users from injecting full-text operators.
        $words = preg_split('/[^\p{L}\p{N}_]+/u', mb_strtolower($term), -1, PREG_SPLIT_NO_EMPTY);
        $words = array_slice($words, 0, 8);

        if (count($words) === 0) {
            self::whereContains($query, $term);

            return;
        }

        $importantWords = array_diff($words, self::STOPWORDS);

        if (count($importantWords) === 0) {
            $importantWords = $words;
        }

        $fullTextWords = [];

        foreach ($importantWords as $word) {
            // MySQL does not index short words or stopwords, so those are matched with LIKE.
            if (mb_strlen($word) >= 3 && ! in_array($word, self::STOPWORDS)) {
                $fullTextWords[] = '+'.$word.'*';
            } else {
                self::whereContains($query, $word);
            }
        }

        if (count($fullTextWords) > 0) {
            $query->whereFullText(['name', 'sku', 'description'], implode(' ', $fullTextWords), ['mode' => 'boolean']);
        }
    }

    public static function sort(Builder $query, string $sort): void
    {
        if ($sort === 'price_asc') {
            $query->orderBy('price_cents')->orderBy('id');
        } elseif ($sort === 'price_desc') {
            $query->orderByDesc('price_cents')->orderByDesc('id');
        } elseif ($sort === 'name') {
            $query->orderBy('name')->orderBy('id');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }
    }

    private static function whereContains(Builder $query, string $text): void
    {
        $pattern = '%'.addcslashes($text, '\\%_').'%';

        $query->whereAny(['name', 'sku', 'description'], 'like', $pattern);
    }
}
