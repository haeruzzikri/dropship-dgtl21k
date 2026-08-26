<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $notifications = auth()->user()->notifications()
            ->paginate(15)
            ->withQueryString();

        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead(string $id): RedirectResponse
    {
        if ($id === 'all') {
            // Satu UPDATE massal — jangan hidrasi semua baris lalu update per row.
            auth()->user()->notifications()
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            return redirect()->route('notifications.index')->with('status', 'Semua notifikasi ditandai sudah dibaca.');
        }

        $notification = auth()->user()->notifications()->where('id', $id)->firstOrFail();

        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        return redirect($notification->data['url'] ?? route('notifications.index'));
    }
}
