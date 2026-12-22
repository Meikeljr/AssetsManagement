<?php

namespace App\Services;

use App\Models\Item;
use Illuminate\Support\Facades\Cache;

class ItemCodeGenerator
{
    public const PREFIX = 'ITM-MKIT';

    public const START_NUMBER = 110000;

    public function next(): string
    {
        return Cache::lock('item-code-generation', 10)->block(5, function (): string {
            $lastCode = Item::query()
                ->where('code', 'like', self::PREFIX.'%')
                ->orderByDesc('code')
                ->value('code');

            $number = self::START_NUMBER;
            if (is_string($lastCode)) {
                $suffix = substr($lastCode, strlen(self::PREFIX));
                if (ctype_digit($suffix)) {
                    $number = (int) $suffix;
                }
            }

            do {
                $number++;
                $code = self::PREFIX.str_pad((string) $number, 8, '0', STR_PAD_LEFT);
            } while (Item::query()->where('code', $code)->exists());

            return $code;
        });
    }
}
