<?php

namespace App\Services;

use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\Parfum;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public const SHIPPING_RATE_PER_KM = Address::SHIPPING_RATE_PER_KM;

    /**
     * Hitung ongkos kirim:
     * - Gratis (Rp 0) HANYA jika ambil langsung di toko.
     * - Jika diantar kurir toko: perkiraan jarak (km) x Rp 2.000/km.
     */
    public function calculateShipping(string $metodePengiriman, ?Address $address = null): int
    {
        if ($metodePengiriman === 'ambil_di_toko') {
            return 0;
        }

        if (! $address) {
            return 0;
        }

        return max(1, $address->estimated_jarak_km) * self::SHIPPING_RATE_PER_KM;
    }

    /**
     * Generate kode order unik: TP-YYYYMMDD-XXXX
     */
    public function generateOrderCode(): string
    {
        $date = now()->format('Ymd');

        do {
            $random = strtoupper(Str::random(4));
            $kode = "TP-{$date}-{$random}";
        } while (Order::where('kode_order', $kode)->exists());

        return $kode;
    }

    /**
     * Eksekusi Checkout dengan transaksi atomik dan pengurangan stok
     */
    public function checkout(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            $cartItems = CartItem::with('parfum')
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Keranjang belanja Anda masih kosong.',
                ]);
            }

            // Validasi ketersediaan stok aktual
            $subtotal = 0;
            foreach ($cartItems as $item) {
                $parfum = $item->parfum;

                if (!$parfum) {
                    throw ValidationException::withMessages([
                        'cart' => 'Produk di keranjang tidak ditemukan.',
                    ]);
                }

                if ($parfum->stok < $item->qty) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok untuk wewangian '{$parfum->nama}' tidak mencukupi (Tersisa: {$parfum->stok} botol).",
                    ]);
                }

                $subtotal += ($item->qty * $parfum->harga);
            }

            // Kurangi stok produk segera
            foreach ($cartItems as $item) {
                $item->parfum->decrement('stok', $item->qty);
            }

            $metodePengiriman = $data['metode_pengiriman'];
            $metodePembayaran = $data['metode_pembayaran'];
            $paymentChannel = $metodePembayaran === 'ewallet' ? 'dana' : null;

            // Setup Snapshot Alamat & hitung ongkir berdasarkan jarak
            $address = null;
            if ($metodePengiriman === 'ambil_di_toko') {
                $penerimaNama = $user->name;
                $penerimaHp = $data['no_hp'] ?? ($user->defaultAddress()?->no_hp ?? '-');
                $alamatPengiriman = 'Toko Fisik Tuan Parfum, Sungai Bangek, Balai Gadang, Kec. Koto Tangah, Kota Padang, Sumatera Barat';
                $kecamatan = 'Koto Tangah';
                $kota = 'Padang';
                $patokan = 'Depan Kampus / Pusat Toko Tuan Parfum';
                $latitude = Address::STORE_LAT;
                $longitude = Address::STORE_LNG;
                $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . Address::STORE_LAT . ',' . Address::STORE_LNG;
            } else {
                $address = Address::where('user_id', $user->id)
                    ->where('id', $data['address_id'] ?? 0)
                    ->first();

                if (!$address) {
                    throw ValidationException::withMessages([
                        'address_id' => 'Silakan tambahkan atau pilih alamat pengiriman terlebih dahulu.',
                    ]);
                }

                $penerimaNama = $address->nama_penerima;
                $penerimaHp = $address->no_hp;
                $alamatPengiriman = $address->alamat_lengkap;
                $kecamatan = $address->kecamatan;
                $kota = $address->kota;
                $patokan = $address->patokan;
                $latitude = $address->latitude;
                $longitude = $address->longitude;
                $mapsUrl = $address->maps_url;
            }

            $ongkir = $this->calculateShipping($metodePengiriman, $address);
            $totalHarga = $subtotal + $ongkir;

            // Tentukan status awal
            // COD langsung diproses, E-Wallet (DANA) menunggu bukti pembayaran
            $initialStatus = ($metodePembayaran === 'cod')
                ? 'diproses'
                : 'menunggu_pembayaran';

            $order = Order::create([
                'kode_order'        => $this->generateOrderCode(),
                'user_id'           => $user->id,
                'kurir_id'          => null,
                'penerima_nama'     => $penerimaNama,
                'penerima_hp'       => $penerimaHp,
                'alamat_pengiriman' => $alamatPengiriman,
                'kecamatan'         => $kecamatan,
                'kota'              => $kota,
                'patokan'           => $patokan,
                'latitude'          => $latitude,
                'longitude'         => $longitude,
                'maps_url'          => $mapsUrl,
                'metode_pengiriman' => $metodePengiriman,
                'metode_pembayaran' => $metodePembayaran,
                'payment_channel'   => $paymentChannel,
                'subtotal'          => $subtotal,
                'ongkir'            => $ongkir,
                'total_harga'       => $totalHarga,
                'catatan_pembeli'   => $data['catatan_pembeli'] ?? null,
                'status'            => $initialStatus,
            ]);

            // Buat snapshot item pesanan
            foreach ($cartItems as $item) {
                OrderItem::create([
                    'order_id'     => $order->id,
                    'parfum_id'    => $item->parfum_id,
                    'nama_parfum'  => $item->parfum->nama,
                    'volume'       => $item->parfum->volume,
                    'harga_satuan' => $item->parfum->harga,
                    'qty'          => $item->qty,
                    'subtotal'     => $item->qty * $item->parfum->harga,
                ]);
            }

            // Catat log status awal
            $keteranganAwal = match ($metodePembayaran) {
                'cod'     => 'Pesanan berhasil dibuat (Metode COD - Bayar di Tempat). Sedang disiapkan.',
                'ewallet' => 'Pesanan berhasil dibuat. Menunggu foto bukti pembayaran E-Wallet DANA.',
                default   => 'Pesanan berhasil dibuat. Menunggu foto bukti pembayaran.',
            };

            OrderStatusLog::create([
                'order_id'   => $order->id,
                'status'     => $initialStatus,
                'keterangan' => $keteranganAwal,
                'changed_by' => $user->id,
                'created_at' => now(),
            ]);

            // Kosongkan keranjang belanja
            CartItem::where('user_id', $user->id)->delete();

            return $order;
        });
    }

    /**
     * Upload Bukti Transfer oleh Pelanggan
     */
    public function uploadBuktiBayar(Order $order, $file, User $user): Order
    {
        if (!in_array($order->status, ['menunggu_pembayaran', 'menunggu_verifikasi'], true)) {
            throw new \Exception('Pesanan tidak dalam status menunggu pembayaran.');
        }

        $fileName = 'bukti_' . $order->kode_order . '_' . time() . '.' . $file->getClientOriginalExtension();
        $destinationPath = public_path('images/bukti-bayar');

        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        $file->move($destinationPath, $fileName);
        $relativePath = 'images/bukti-bayar/' . $fileName;

        $order->update([
            'bukti_bayar'   => $relativePath,
            'status'        => 'menunggu_verifikasi',
            'dibayar_at'    => now(),
            'catatan_admin' => null, // reset catatan penolakan jika ada
        ]);

        OrderStatusLog::create([
            'order_id'   => $order->id,
            'status'     => 'menunggu_verifikasi',
            'keterangan' => 'Pelanggan mengunggah foto bukti pembayaran. Menunggu verifikasi admin.',
            'changed_by' => $user->id,
            'created_at' => now(),
        ]);

        return $order;
    }

    /**
     * Verifikasi Bukti Pembayaran oleh Admin
     */
    public function verifyPaymentProof(Order $order, User $admin): Order
    {
        if ($order->status !== 'menunggu_verifikasi') {
            throw new \Exception('Hanya pesanan berstatus menunggu verifikasi yang dapat disetujui.');
        }

        $order->update([
            'status'        => 'diproses',
            'catatan_admin' => null,
        ]);

        OrderStatusLog::create([
            'order_id'   => $order->id,
            'status'     => 'diproses',
            'keterangan' => 'Bukti pembayaran disetujui dan diverifikasi oleh Admin. Pesanan siap dikemas.',
            'changed_by' => $admin->id,
            'created_at' => now(),
        ]);

        return $order;
    }

    /**
     * Tolak Bukti Pembayaran oleh Admin
     */
    public function rejectPaymentProof(Order $order, string $alasan, User $admin): Order
    {
        if ($order->status !== 'menunggu_verifikasi') {
            throw new \Exception('Pesanan tidak dalam status menunggu verifikasi.');
        }

        $order->update([
            'status'        => 'menunggu_pembayaran',
            'catatan_admin' => $alasan,
        ]);

        OrderStatusLog::create([
            'order_id'   => $order->id,
            'status'     => 'menunggu_pembayaran',
            'keterangan' => "Bukti pembayaran ditolak oleh Admin: {$alasan}. Silakan unggah kembali bukti transfer yang valid.",
            'changed_by' => $admin->id,
            'created_at' => now(),
        ]);

        return $order;
    }

    /**
     * Ubah Status Pesanan secara langsung oleh Admin
     */
    public function updateStatusByAdmin(Order $order, string $newStatus, ?string $catatan, User $admin): Order
    {
        $allowedStatuses = [
            'menunggu_pembayaran',
            'menunggu_verifikasi',
            'diproses',
            'dikirim',
            'selesai',
            'dibatalkan',
        ];

        if (! in_array($newStatus, $allowedStatuses, true)) {
            throw new \Exception('Status pesanan tidak valid.');
        }

        if ($order->status === 'dibatalkan' && $newStatus !== 'dibatalkan') {
            throw new \Exception('Pesanan yang sudah dibatalkan (stok telah dikembalikan) tidak dapat diaktifkan kembali.');
        }

        if ($order->status === $newStatus) {
            throw new \Exception('Pesanan sudah berada pada status tersebut.');
        }

        if ($newStatus === 'dibatalkan') {
            $alasan = trim((string) $catatan) !== '' ? trim((string) $catatan) : 'Dibatalkan oleh Admin melalui panel detail pesanan.';
            return $this->cancelOrder($order, $alasan, $admin);
        }

        return DB::transaction(function () use ($order, $newStatus, $catatan, $admin) {
            $updates = [
                'status' => $newStatus,
            ];

            if ($newStatus === 'diproses') {
                $updates['catatan_admin'] = null;
            }
            if ($newStatus === 'dikirim' && ! $order->dikirim_at) {
                $updates['dikirim_at'] = now();
            }
            if ($newStatus === 'selesai') {
                if (! $order->dikirim_at && $order->metode_pengiriman === 'kurir_toko') {
                    $updates['dikirim_at'] = now();
                }
                $updates['selesai_at'] = $order->selesai_at ?? now();
            }

            $oldLabel = $order->status_label;
            $order->update($updates);
            $newLabel = $order->status_label;

            $note = trim((string) $catatan);
            $keterangan = "Status pesanan diubah oleh Admin dari \"{$oldLabel}\" menjadi \"{$newLabel}\".";
            if ($note !== '') {
                $keterangan .= " Catatan: {$note}";
            }

            OrderStatusLog::create([
                'order_id'   => $order->id,
                'status'     => $newStatus,
                'keterangan' => $keterangan,
                'changed_by' => $admin->id,
                'created_at' => now(),
            ]);

            return $order;
        });
    }

    /**
     * Penugasan Kurir oleh Admin
     */
    public function assignCourier(Order $order, int $kurirId, ?string $nomorResi, User $admin): Order
    {
        if (in_array($order->status, ['selesai', 'dibatalkan'], true)) {
            throw new \Exception('Kurir tidak dapat diubah untuk pesanan yang sudah selesai atau dibatalkan.');
        }

        $kurir = User::where('id', $kurirId)->where('role', 'kurir')->firstOrFail();

        $order->update([
            'kurir_id'   => $kurir->id,
            'nomor_resi' => $nomorResi ?: $order->nomor_resi,
        ]);

        OrderStatusLog::create([
            'order_id'   => $order->id,
            'status'     => $order->status,
            'keterangan' => "Kurir pengantar ditugaskan: {$kurir->name}." . ($nomorResi ? " (No. Resi: {$nomorResi})" : ''),
            'changed_by' => $admin->id,
            'created_at' => now(),
        ]);

        return $order;
    }

    /**
     * Kurir Mulai Mengantar Pesanan
     */
    public function startDelivery(Order $order, User $kurir): Order
    {
        if ($order->kurir_id !== $kurir->id) {
            throw new \Exception('Anda tidak memiliki akses ke pesanan ini.');
        }

        if ($order->status !== 'diproses') {
            throw new \Exception('Pesanan belum siap diantar.');
        }

        $order->update([
            'status'     => 'dikirim',
            'dikirim_at' => now(),
        ]);

        OrderStatusLog::create([
            'order_id'   => $order->id,
            'status'     => 'dikirim',
            'keterangan' => "Kurir ({$kurir->name}) telah memulai perjalanan mengantar pesanan ke alamat tujuan.",
            'changed_by' => $kurir->id,
            'created_at' => now(),
        ]);

        return $order;
    }

    /**
     * Kurir Menyelesaikan Pengantaran
     */
    public function completeDelivery(Order $order, User $kurir, $buktiFoto = null, ?string $catatan = null): Order
    {
        if ($order->kurir_id !== $kurir->id && $kurir->role !== 'admin') {
            throw new \Exception('Anda tidak memiliki akses ke pesanan ini.');
        }

        if ($order->status !== 'dikirim') {
            throw new \Exception('Pesanan tidak dalam status sedang dikirim.');
        }

        $buktiPath = $order->bukti_pengiriman;
        if ($buktiFoto) {
            $fileName = 'antar_' . $order->kode_order . '_' . time() . '.' . $buktiFoto->getClientOriginalExtension();
            $destinationPath = public_path('images/bukti-pengiriman');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }
            $buktiFoto->move($destinationPath, $fileName);
            $buktiPath = 'images/bukti-pengiriman/' . $fileName;
        }

        $order->update([
            'status'           => 'selesai',
            'bukti_pengiriman' => $buktiPath,
            'catatan_kurir'    => $catatan,
            'selesai_at'       => now(),
        ]);

        OrderStatusLog::create([
            'order_id'   => $order->id,
            'status'     => 'selesai',
            'keterangan' => 'Pesanan berhasil diserahkan kepada penerima. Pengiriman selesai.' . ($catatan ? " Catatan: {$catatan}" : ''),
            'changed_by' => $kurir->id,
            'created_at' => now(),
        ]);

        return $order;
    }

    /**
     * Pelanggan Konfirmasi Pesanan Diterima
     */
    public function confirmReceived(Order $order, User $customer): Order
    {
        if ($order->user_id !== $customer->id) {
            throw new \Exception('Anda tidak memiliki hak akses pesanan ini.');
        }

        if ($order->status !== 'dikirim') {
            throw new \Exception('Pesanan belum dalam status dikirim.');
        }

        $order->update([
            'status'     => 'selesai',
            'selesai_at' => now(),
        ]);

        OrderStatusLog::create([
            'order_id'   => $order->id,
            'status'     => 'selesai',
            'keterangan' => 'Pelanggan telah mengonfirmasi bahwa pesanan wewangian telah diterima dengan baik.',
            'changed_by' => $customer->id,
            'created_at' => now(),
        ]);

        return $order;
    }

    /**
     * Pembatalan Pesanan dengan Auto-Restock Stok Produk
     */
    public function cancelOrder(Order $order, string $alasan, User $user): Order
    {
        return DB::transaction(function () use ($order, $alasan, $user) {
            // Jika sudah dibatalkan atau selesai, hentikan
            if ($order->status === 'dibatalkan') {
                return $order;
            }

            if ($order->status === 'selesai') {
                throw new \Exception('Pesanan yang sudah selesai tidak dapat dibatalkan.');
            }

            // Jika pelanggan yang batalkan, hanya boleh jika menunggu_pembayaran
            if ($user->role === 'pelanggan') {
                if ($order->user_id !== $user->id) {
                    throw new \Exception('Akses ditolak.');
                }
                if ($order->status !== 'menunggu_pembayaran') {
                    throw new \Exception('Pesanan yang sudah diproses atau diverifikasi tidak dapat dibatalkan mandiri oleh pelanggan.');
                }
            }

            // Kembalikan stok untuk setiap item produk (Auto-Restock)
            $this->restoreOrderStock($order);

            $order->update([
                'status'       => 'dibatalkan',
                'alasan_batal' => $alasan,
            ]);

            $actor = $user->role === 'admin' ? 'Admin' : 'Pelanggan';
            OrderStatusLog::create([
                'order_id'   => $order->id,
                'status'     => 'dibatalkan',
                'keterangan' => "Pesanan dibatalkan ({$actor}): {$alasan}. Stok produk telah dikembalikan ke inventaris.",
                'changed_by' => $user->id,
                'created_at' => now(),
            ]);

            return $order;
        });
    }

    /**
     * Kembalikan pesanan yang belum dibayar (tanpa bukti bayar) ke keranjang belanja
     * agar pelanggan dapat kembali ke tahap checkout (Tahap 2).
     */
    public function returnUnpaidOrderToCart(Order $order, User $user): void
    {
        DB::transaction(function () use ($order, $user) {
            $lockedOrder = Order::with('items')
                ->where('id', $order->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== 'menunggu_pembayaran' || !empty($lockedOrder->bukti_bayar)) {
                throw new \Exception('Pesanan ini tidak dapat dikembalikan ke tahap checkout.');
            }

            foreach ($lockedOrder->items as $item) {
                if (!$item->parfum_id) {
                    continue;
                }

                $parfum = Parfum::where('id', $item->parfum_id)->lockForUpdate()->first();
                if (!$parfum) {
                    continue;
                }

                $parfum->increment('stok', $item->qty);
                $parfum->refresh();

                $cartItem = CartItem::where('user_id', $user->id)
                    ->where('parfum_id', $parfum->id)
                    ->lockForUpdate()
                    ->first();

                if ($cartItem) {
                    $cartItem->update([
                        'qty' => min($parfum->stok, $cartItem->qty + $item->qty),
                    ]);
                } else {
                    CartItem::create([
                        'user_id'   => $user->id,
                        'parfum_id' => $parfum->id,
                        'qty'       => min($parfum->stok, $item->qty),
                    ]);
                }
            }

            $lockedOrder->delete();
        });
    }

    /**
     * Kembalikan stok produk dari item pesanan.
     */
    public function restoreOrderStock(Order $order): void
    {
        $order->loadMissing('items');
        foreach ($order->items as $item) {
            if ($item->parfum_id) {
                Parfum::where('id', $item->parfum_id)->increment('stok', $item->qty);
            }
        }
    }
}
