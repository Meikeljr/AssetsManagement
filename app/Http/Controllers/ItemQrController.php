<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ItemQrController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        $items = DB::transaction(function () {
            $pending = Item::query()
                ->whereNull('qr_generated_at')
                ->orderBy('code')
                ->lockForUpdate()
                ->get();

            foreach ($pending as $item) {
                $item->update(['qr_generated_at' => now()]);
            }

            return $pending;
        });

        if ($items->isEmpty()) {
            return back()->with('success', 'Semua item sudah memiliki QR.');
        }

        $labels = $items->map(fn (Item $item) => [
            'id' => $item->id,
            'code' => $item->code,
            'name' => $item->name,
            'url' => route('scan', ['code' => $item->code], absolute: true),
            'svg' => QrCode::format('svg')->size(150)->margin(1)->generate(
                route('scan', ['code' => $item->code], absolute: true)
            ),
        ])->values();

        return Inertia::render('items/qr-labels', [
            'labels' => $labels,
        ]);
    }
}
