<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesTenant;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Verifikasi pembayaran: QRIS (cek bukti) dan cash di toko (konfirmasi uang diterima). */
class PaymentController extends Controller
{
    use ResolvesTenant;

    public function index(Request $request): View
    {
        $tenant = $this->tenant();
        Order::expireDue($tenant->id);

        $tab = $request->query('tab', 'waiting');
        if (! in_array($tab, ['waiting', 'cash', 'done'], true)) {
            $tab = 'waiting';
        }

        $orders = $tenant->orders()->with(['user', 'payment'])
            ->when($tab === 'waiting', fn ($q) => $q->whereNotIn('order_status', Order::FINAL_STATUSES)
                ->whereHas('payment', fn ($p) => $p->where('payment_status', Payment::STATUS_WAITING)))
            ->when($tab === 'cash', fn ($q) => $q->whereNotIn('order_status', Order::FINAL_STATUSES)
                ->where('payment_method', Order::METHOD_CASH)
                ->whereHas('payment', fn ($p) => $p->where('payment_status', Payment::STATUS_UNPAID)))
            ->when($tab === 'done', fn ($q) => $q->whereHas('payment', fn ($p) => $p->whereIn('payment_status', [Payment::STATUS_PAID, Payment::STATUS_REJECTED, Payment::STATUS_REFUNDED])))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('tenant.payments.index', [
            'orders' => $orders,
            'tab' => $tab,
            'counts' => [
                'waiting' => $tenant->orders()->whereNotIn('order_status', Order::FINAL_STATUSES)
                    ->whereHas('payment', fn ($p) => $p->where('payment_status', Payment::STATUS_WAITING))->count(),
                'cash' => $tenant->orders()->whereNotIn('order_status', Order::FINAL_STATUSES)
                    ->where('payment_method', Order::METHOD_CASH)
                    ->whereHas('payment', fn ($p) => $p->where('payment_status', Payment::STATUS_UNPAID))->count(),
            ],
        ]);
    }

    /** Tenant menyetujui bukti QRIS (setelah mengecek aplikasi merchant/rekening). */
    public function approve(Order $order): RedirectResponse
    {
        [$order, $payment] = $this->load($order);

        if ($guard = $this->guard($order, $payment, Payment::STATUS_WAITING)) {
            return $guard;
        }
        if ($order->payment_method !== Order::METHOD_QRIS) {
            return back()->with('warning', 'Pesanan ini bukan pembayaran QRIS.');
        }

        $this->markPaid($order, $payment);

        return back()->with('success', 'Pembayaran QRIS dikonfirmasi lunas.');
    }

    public function reject(Request $request, Order $order): RedirectResponse
    {
        [$order, $payment] = $this->load($order);

        if ($guard = $this->guard($order, $payment, Payment::STATUS_WAITING)) {
            return $guard;
        }

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
            'rejection_reason.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $payment->update([
            'payment_status' => Payment::STATUS_REJECTED,
            'rejection_reason' => $data['rejection_reason'],
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        Notification::notify($order->user_id, 'Bukti pembayaran ditolak',
            'Bukti pembayaran pesanan '.$order->order_code.' ditolak. Alasan: '.$data['rejection_reason'].'. Silakan unggah ulang bukti yang benar.', 'payment');

        return back()->with('success', 'Bukti pembayaran ditolak. Customer dapat mengunggah ulang.');
    }

    /** Tenant memastikan uang cash sudah diterima di toko. */
    public function confirmCash(Order $order): RedirectResponse
    {
        [$order, $payment] = $this->load($order);

        if ($guard = $this->guard($order, $payment, Payment::STATUS_UNPAID)) {
            return $guard;
        }
        if ($order->payment_method !== Order::METHOD_CASH) {
            return back()->with('warning', 'Pesanan ini bukan pembayaran cash di toko.');
        }

        $this->markPaid($order, $payment);

        return back()->with('success', 'Pembayaran cash dikonfirmasi lunas.');
    }

    /** Menampilkan bukti pembayaran (file privat, hanya untuk tenant pemilik pesanan). */
    public function proof(Order $order): StreamedResponse
    {
        $this->ensureOwn($order->tenant_id);
        $path = $order->payment?->proof_image;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    private function load(Order $order): array
    {
        $this->ensureOwn($order->tenant_id);
        $order->load('payment');

        return [$order, $order->payment];
    }

    /** Pemeriksaan umum sebelum mengubah status pembayaran. */
    private function guard(Order $order, ?Payment $payment, string $requiredStatus): ?RedirectResponse
    {
        if (! $payment) {
            return back()->with('warning', 'Pesanan ini belum memiliki data pembayaran.');
        }
        if ($order->isFinal()) {
            return back()->with('warning', 'Pesanan sudah berstatus akhir, pembayaran tidak dapat diubah.');
        }
        if ($payment->payment_status !== $requiredStatus) {
            return back()->with('warning', 'Status pembayaran saat ini tidak memungkinkan tindakan ini.');
        }

        return null;
    }

    private function markPaid(Order $order, Payment $payment): void
    {
        $payment->update([
            'payment_status' => Payment::STATUS_PAID,
            'rejection_reason' => null,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        Notification::notify($order->user_id, 'Pembayaran dikonfirmasi',
            'Pembayaran pesanan '.$order->order_code.' sudah dikonfirmasi toko.', 'payment');
    }
}
