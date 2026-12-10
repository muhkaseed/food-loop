<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        Order::expireDue();

        $tab = $request->query('tab', 'active') === 'history' ? 'history' : 'active';

        $orders = $request->user()->orders()->with(['tenant', 'payment'])
            ->when($tab === 'active', fn ($q) => $q->whereNotIn('order_status', Order::FINAL_STATUSES))
            ->when($tab === 'history', fn ($q) => $q->whereIn('order_status', Order::FINAL_STATUSES))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('customer.orders.index', compact('orders', 'tab'));
    }

    public function show(Order $order): View
    {
        $this->ensureOwn($order);
        Order::expireDue();

        $order->refresh()->load(['tenant', 'items', 'payment.paymentMethod']);

        return view('customer.orders.show', compact('order'));
    }

    /** Customer mengunggah bukti pembayaran QRIS. */
    public function storeProof(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwn($order);
        Order::expireDue();
        $order->refresh()->load('payment');
        $payment = $order->payment;

        if ($order->payment_method !== Order::METHOD_QRIS || ! $payment) {
            return back()->with('warning', 'Pesanan ini tidak memerlukan bukti pembayaran QRIS.');
        }
        if ($order->order_status !== Order::STATUS_PENDING) {
            return back()->with('warning', 'Pesanan ini sudah tidak dapat menerima bukti pembayaran.');
        }
        if (! in_array($payment->payment_status, [Payment::STATUS_UNPAID, Payment::STATUS_REJECTED], true)) {
            return back()->with('warning', 'Bukti pembayaran sudah dikirim atau pembayaran sudah dikonfirmasi.');
        }

        $request->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'proof.required' => 'Pilih gambar bukti pembayaran.',
            'proof.image' => 'Bukti pembayaran harus berupa gambar.',
            'proof.mimes' => 'Format bukti harus JPG, PNG, atau WEBP.',
            'proof.max' => 'Ukuran bukti maksimal 2 MB.',
        ]);

        // Bukti disimpan di disk PRIVAT (tidak bisa dibuka lewat URL publik)
        $path = $request->file('proof')->store('payment-proofs', 'local');
        $old = $payment->proof_image;

        $payment->update([
            'proof_image' => $path,
            'payment_status' => Payment::STATUS_WAITING,
            'rejection_reason' => null,
            'verified_by' => null,
            'verified_at' => null,
        ]);

        if ($old) {
            Storage::disk('local')->delete($old);
        }

        Notification::notify($order->tenant->user_id, 'Bukti pembayaran masuk',
            'Pesanan '.$order->order_code.' menunggu verifikasi pembayaran QRIS.', 'payment');

        return back()->with('success', 'Bukti pembayaran terkirim. Toko akan memeriksanya.');
    }

    public function proof(Order $order): StreamedResponse
    {
        $this->ensureOwn($order);
        $path = $order->payment?->proof_image;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    /** Pesanan milik customer lain dijawab 404. */
    private function ensureOwn(Order $order): void
    {
        abort_unless($order->user_id === auth()->id(), 404);
    }
}
