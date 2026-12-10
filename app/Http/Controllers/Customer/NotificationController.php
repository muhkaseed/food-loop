<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()->latest()->latest('id')->paginate(15);

        // Yang ditampilkan di halaman ini dianggap sudah dibaca (status baru terlihat sekali)
        $unreadIds = $notifications->getCollection()->where('is_read', false)->pluck('id');
        $unreadSnapshot = $notifications->getCollection()->map(fn ($n) => [$n->id, ! $n->is_read])->pluck(1, 0);

        $request->user()->notifications()->whereIn('id', $unreadIds)->update(['is_read' => true]);

        return view('customer.notifications', compact('notifications', 'unreadSnapshot'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->notifications()->where('is_read', false)->update(['is_read' => true]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
