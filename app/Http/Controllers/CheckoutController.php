<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\CartItem;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckoutController extends Controller
{
    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * Tampilkan formulir checkout pemesanan
     */
    public function index()
    {
        $user = Auth::user();

        $cartItems = CartItem::with('parfum')
            ->where('user_id', $user->id)
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('keranjang')
                ->with('info', 'Keranjang belanja Anda kosong. Silakan pilih wewangian terlebih dahulu.');
        }

        // Cek stok kembali sebelum checkout
        foreach ($cartItems as $item) {
            if ($item->parfum->stok < $item->qty) {
                return redirect()->route('keranjang')
                    ->with('error', "Stok untuk '{$item->parfum->nama}' tidak mencukupi (Tersisa: {$item->parfum->stok} botol). Silakan sesuaikan jumlah pesanan.");
            }
        }

        $addresses = Address::where('user_id', $user->id)
            ->orderByDesc('is_default')
            ->latest()
            ->get();

        $selectedAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();

        $subtotal = $cartItems->sum(function ($item) {
            return $item->subtotal;
        });

        $hasAddress = $addresses->isNotEmpty();
        $ratePerKm = OrderService::SHIPPING_RATE_PER_KM;

        // Ongkir hanya dihitung jika alamat tersedia; jika alamat kosong bernilai null (belum ditentukan)
        $defaultOngkir = $selectedAddress
            ? $this->orderService->calculateShipping('kurir_toko', $selectedAddress)
            : null;
        $defaultTotal = $subtotal + ($defaultOngkir ?? 0);

        return view('pages.pelanggan.checkout', compact(
            'cartItems',
            'addresses',
            'selectedAddress',
            'hasAddress',
            'ratePerKm',
            'subtotal',
            'defaultOngkir',
            'defaultTotal'
        ));
    }

    /**
     * Proses pembuatan pesanan secara atomik
     */
    public function process(Request $request)
    {
        $request->validate([
            'metode_pengiriman' => 'required|in:kurir_toko,ambil_di_toko',
            'metode_pembayaran' => 'required|in:transfer_bank,ewallet,cod',
            'payment_channel'   => 'nullable|string|max:30',
            'address_id'        => 'required_if:metode_pengiriman,kurir_toko',
            'catatan_pembeli'   => 'nullable|string|max:500',
            'no_hp'             => 'nullable|string|max:20',
        ], [
            'metode_pengiriman.required' => 'Pilih salah satu metode pengiriman.',
            'metode_pembayaran.required' => 'Pilih metode pembayaran.',
            'address_id.required_if'     => 'Pilih atau tambahkan alamat pengiriman untuk Kurir Toko.',
        ]);

        if ($request->metode_pembayaran === 'transfer_bank') {
            $request->validate([
                'payment_channel' => 'required|in:bca,bni,bri,mandiri',
            ], [
                'payment_channel.required' => 'Pilih bank tujuan transfer.',
                'payment_channel.in'       => 'Pilihan bank tidak valid.',
            ]);
        } elseif ($request->metode_pembayaran === 'ewallet') {
            $request->validate([
                'payment_channel' => 'required|in:dana,ovo,gopay,shopeepay',
            ], [
                'payment_channel.required' => 'Pilih dompet digital (E-Wallet) tujuan.',
                'payment_channel.in'       => 'Pilihan E-Wallet tidak valid.',
            ]);
        }

        $user = Auth::user();

        try {
            $order = $this->orderService->checkout($user, $request->all());

            if ($order->metode_pembayaran !== 'cod') {
                return redirect()->route('pembayaran', $order->kode_order)
                    ->with('success', 'Pesanan berhasil dibuat! Silakan lakukan pembayaran dan unggah foto bukti pembayaran Anda.');
            }

            // Jika COD, langsung diarahkan ke detail pesanan
            return redirect()->route('pesanan.detail', $order->kode_order)
                ->with('success', 'Pesanan COD berhasil dibuat! Kurir kami akan mengonfirmasi sebelum pengantaran.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }
}
