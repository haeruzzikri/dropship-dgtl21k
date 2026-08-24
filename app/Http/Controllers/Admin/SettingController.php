<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function editMargin(): View
    {
        return view('admin.settings.margin', [
            'markupValue' => (int) setting('shipping_markup_value', 0),
        ]);
    }

    public function updateMargin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shipping_markup_value' => ['required', 'integer', 'min:0', 'max:10000000'],
        ]);

        Setting::set('shipping_markup_value', (string) $validated['shipping_markup_value']);

        return redirect()->route('admin.settings.margin')
            ->with('status', 'Margin ongkos kirim berhasil diperbarui.');
    }
}
