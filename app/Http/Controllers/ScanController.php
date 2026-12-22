<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\RedirectResponse;

class ScanController extends Controller
{
    public function show(string $code): RedirectResponse
    {
        $item = Item::query()->where('code', $code)->firstOrFail();

        if (! auth()->check()) {
            redirect()->setIntendedUrl(route('items.show', $item));

            return redirect()->route('login');
        }

        return redirect()->route('items.show', $item);
    }
}
