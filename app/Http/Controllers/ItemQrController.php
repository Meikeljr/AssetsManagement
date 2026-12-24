<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ItemQrController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        $pending = Item::query()
            ->whereNull('qr_generated_at')
            ->orderBy('code')
            ->get();

        if ($pending->isEmpty()) {
            return back()->with('success', 'Semua item sudah memiliki QR.');
        }

        $labels = $pending->map(fn (Item $item) => [
            'id' => $item->id,
            'code' => $item->code,
            'name' => $item->name,
            'url' => route('scan', ['code' => $item->code], absolute: true),
            'svg' => QrCode::format('svg')->size(150)->margin(1)->generate(
                route('scan', ['code' => $item->code], absolute: true)
            ),
        ])->values();

        Item::query()
            ->whereKey($pending->pluck('id')->all())
            ->whereNull('qr_generated_at')
            ->update(['qr_generated_at' => now()]);

        return Inertia::render('items/qr-labels', [
            'labels' => $labels,
        ]);
    }
}
