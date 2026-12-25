<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    protected OrderService $orderService;
    protected PaymentGatewayService $paymentGatewayService;

    public function __construct(OrderService $orderService, PaymentGatewayService $paymentGatewayService)
    {
        $this->orderService = $orderService;
        $this->paymentGatewayService = $paymentGatewayService;
    }

    /**
     * Tampilkan riwayat pesanan pelanggan dengan filter status
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Order::with(['items.parfum', 'kurir'])
            ->where('user_id', $user->id);

        $filterStatus = $request->query('status');

        if ($filterStatus && $filterStatus !== 'semua') {
            $query->where('status', $filterStatus);
        }

        $orders = $query->latest()->get();

        // Counter untuk badge tab
        $counts = [
            'semua'               => Order::where('user_id', $user->id)->count(),
            'menunggu_pembayaran' => Order::where('user_id', $user->id)->where('status', 'menunggu_pembayaran')->count(),
            'menunggu_verifikasi' => Order::where('user_id', $user->id)->where('status', 'menunggu_verifikasi')->count(),
            'diproses'            => Order::where('user_id', $user->id)->where('status', 'diproses')->count(),
            'dikirim'             => Order::where('user_id', $user->id)->where('status', 'dikirim')->count(),
            'selesai'             => Order::where('user_id', $user->id)->where('status', 'selesai')->count(),
            'dibatalkan'          => Order::where('user_id', $user->id)->where('status', 'dibatalkan')->count(),
        ];

        return view('pages.pelanggan.pesanan', compact('orders', 'counts', 'filterStatus'));
    }

    /**
     * Tampilkan detail pesanan spesifik
     */
    public function show($kode_order)
    {
        $user = Auth::user();
        $order = Order::with(['items.parfum', 'kurir', 'statusLogs.changer'])
            ->where('kode_order', $kode_order)
            ->where('user_id', $user->id)
            ->firstOrFail();

        return view('pages.pelanggan.pesanan-detail', compact('order'));
    }

    /**
     * Tampilkan halaman instruksi pembayaran otomatis (Sandbox Gateway) / fallback legacy.
     */
    public function showPayment($kode_order)
    {
        $user = Auth::user();
        $order = Order::with('items')
            ->where('kode_order', $kode_order)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $gatewayError = null;

        if ($order->isAutomaticPayment() && $order->status === 'menunggu_pembayaran') {
            try {
                $order = $this->paymentGatewayService->initializePayment($order);
                if ($order->payment_provider === 'midtrans') {
                    $order = $this->paymentGatewayService->syncMidtransStatus($order);
                }
            } catch (\Throwable $e) {
                $gatewayError = $e->getMessage();
            }
        }

        $driver = $order->payment_provider ?: $this->paymentGatewayService->resolveDriver();
        $midtransClientKey = (string) config('services.midtrans.client_key');
        $midtransSnapUrl = $this->paymentGatewayService->getMidtransSnapScriptUrl();

        $simulatorPayloads = $driver === 'simulator' && $order->isAutomaticPayment()
            ? [
                'settlement' => $this->paymentGatewayService->buildSimulatorWebhookPayload($order, 'settlement'),
                'expire'     => $this->paymentGatewayService->buildSimulatorWebhookPayload($order, 'expire'),
            ]
            : null;

        // Data Rekening Resmi (hanya untuk pesanan legacy transfer_bank jika ada)
        $rekeningInfo = [
            'bank'       => 'Bank Central Asia (BCA)',
            'nomor'      => '0321899201',
            'atas_nama'  => 'Tuan Parfum Official (M. Ihsan)',
            'cabang'     => 'KCU Padang',
        ];

        return view('pages.pelanggan.pembayaran', compact(
            'order',
            'driver',
            'midtransClientKey',
            'midtransSnapUrl',
            'simulatorPayloads',
            'gatewayError',
            'rekeningInfo'
        ));
    }

    /**
     * Cek status pembayaran otomatis secara real-time (JSON untuk polling & sinkronisasi Midtrans).
     */
    public function checkPaymentStatus($kode_order): JsonResponse
    {
        $user = Auth::user();
        $order = Order::where('kode_order', $kode_order)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if ($order->payment_provider === 'midtrans' && $order->status === 'menunggu_pembayaran') {
            $order = $this->paymentGatewayService->syncMidtransStatus($order);
        }

        return response()->json([
            'kode_order'       => $order->kode_order,
            'status'           => $order->status,
            'status_label'     => $order->status_label,
            'payment_status'   => $order->payment_status,
            'payment_provider' => $order->payment_provider,
            'is_paid'          => $order->payment_status === 'paid' || in_array($order->status, ['diproses', 'dikirim', 'selesai'], true),
            'redirect_url'     => route('pesanan.detail', $order->kode_order),
        ]);
    }

    /**
     * Proses unggah bukti pembayaran transfer bank
     */
    public function uploadBuktiBayar(Request $request, $kode_order)
    {
        $request->validate([
            'bukti_bayar' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'bukti_bayar.required' => 'Pilih file foto bukti transfer terlebih dahulu.',
            'bukti_bayar.image'    => 'File bukti transfer harus berupa gambar.',
            'bukti_bayar.mimes'    => 'Format gambar bukti transfer harus JPG, PNG, atau WEBP.',
            'bukti_bayar.max'      => 'Ukuran foto maksimal adalah 2 MB.',
        ]);

        $user = Auth::user();
        $order = Order::where('kode_order', $kode_order)
            ->where('user_id', $user->id)
            ->firstOrFail();

        try {
            $this->orderService->uploadBuktiBayar($order, $request->file('bukti_bayar'), $user);

            return redirect()->route('pesanan.detail', $order->kode_order)
                ->with('success', 'Bukti pembayaran berhasil diunggah! Admin kami akan segera memverifikasinya.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Pelanggan membatalkan pesanan (hanya untuk status menunggu_pembayaran)
     */
    public function cancel(Request $request, $kode_order)
    {
        $request->validate([
            'alasan_batal' => 'required|string|max:255',
        ], [
            'alasan_batal.required' => 'Mohon sertakan alasan pembatalan pesanan.',
        ]);

        $user = Auth::user();
        $order = Order::where('kode_order', $kode_order)
            ->where('user_id', $user->id)
            ->firstOrFail();

        try {
            $this->orderService->cancelOrder($order, $request->alasan_batal, $user);

            return redirect()->route('pesanan.detail', $order->kode_order)
                ->with('info', 'Pesanan berhasil dibatalkan dan stok wewangian telah dikembalikan.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Pelanggan konfirmasi pesanan telah diterima
     */
    public function confirmReceived($kode_order)
    {
        $user = Auth::user();
        $order = Order::where('kode_order', $kode_order)
            ->where('user_id', $user->id)
            ->firstOrFail();

        try {
            $this->orderService->confirmReceived($order, $user);

            return redirect()->route('pesanan.detail', $order->kode_order)
                ->with('success', 'Terima kasih telah mengonfirmasi penerimaan pesanan Tuan Parfum!');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
