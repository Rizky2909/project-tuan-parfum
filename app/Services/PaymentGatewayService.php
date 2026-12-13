<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaymentGatewayService
{
    public function __construct(protected OrderService $orderService)
    {
    }

    /**
     * Tentukan driver Sandbox aktif ('midtrans' atau 'simulator').
     */
    public function resolveDriver(): string
    {
        $configured = config('services.midtrans.driver', 'auto');
        $hasMidtransKeys = filled(config('services.midtrans.server_key'))
            && filled(config('services.midtrans.client_key'));

        if ($configured === 'midtrans') {
            return $hasMidtransKeys ? 'midtrans' : 'simulator';
        }

        if ($configured === 'simulator') {
            return 'simulator';
        }

        return $hasMidtransKeys ? 'midtrans' : 'simulator';
    }

    public function getMidtransSnapScriptUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    public function getMidtransApiBaseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    public function getMidtransSnapEndpoint(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    /**
     * Inisialisasi transaksi pembayaran otomatis pada Payment Gateway (Sandbox).
     */
    public function initializePayment(Order $order): Order
    {
        if (! $order->isAutomaticPayment()) {
            return $order;
        }

        if ($order->status !== 'menunggu_pembayaran') {
            return $order;
        }

        $driver = $this->resolveDriver();

        // Jika sudah diinisialisasi dengan driver aktif dan belum expired, kembalikan langsung
        if ($order->payment_provider === $driver && $order->payment_status === 'pending') {
            if ($driver === 'simulator' && filled($order->payment_reference)) {
                return $order;
            }
            if ($driver === 'midtrans' && filled($order->payment_snap_token)) {
                return $order;
            }
        }

        if ($driver === 'midtrans') {
            return $this->initializeMidtransSnap($order);
        }

        return $this->initializeSimulator($order);
    }

    /**
     * Inisialisasi transaksi ke Midtrans Sandbox Snap API.
     */
    protected function initializeMidtransSnap(Order $order): Order
    {
        $order->loadMissing(['items', 'user']);
        $serverKey = (string) config('services.midtrans.server_key');

        $itemDetails = $order->items->map(function ($item) {
            return [
                'id'       => (string) ($item->parfum_id ?? $item->id),
                'price'    => (int) $item->harga_satuan,
                'quantity' => (int) $item->qty,
                'name'     => Str::limit($item->nama_parfum . ' (' . $item->volume . 'ml)', 48, ''),
            ];
        })->values()->all();

        if ($order->ongkir > 0) {
            $itemDetails[] = [
                'id'       => 'ONGKIR',
                'price'    => (int) $order->ongkir,
                'quantity' => 1,
                'name'     => 'Biaya Pengiriman Kurir Toko',
            ];
        }

        $payload = [
            'transaction_details' => [
                'order_id'     => $order->kode_order,
                'gross_amount' => (int) $order->total_harga,
            ],
            'item_details'     => $itemDetails,
            'customer_details' => [
                'first_name' => $order->penerima_nama,
                'email'      => $order->user?->email ?? 'pelanggan@tuanparfum.id',
                'phone'      => $order->penerima_hp,
            ],
            'enabled_payments' => $this->mapEnabledPayments($order),
            'callbacks'        => [
                'finish' => route('pembayaran', $order->kode_order),
            ],
        ];

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(15)
            ->post($this->getMidtransSnapEndpoint(), $payload);

        if (! $response->successful()) {
            throw new \RuntimeException(
                'Gagal membuat transaksi Midtrans Sandbox: ' . ($response->json('error_messages.0') ?? $response->body())
            );
        }

        $snapToken = $response->json('token');
        $redirectUrl = $response->json('redirect_url');

        $order->update([
            'payment_provider'   => 'midtrans',
            'payment_status'     => 'pending',
            'payment_snap_token' => $snapToken,
            'payment_reference'  => $order->kode_order,
            'payment_expires_at' => now()->addHours(24),
            'payment_payload'    => [
                'snap_redirect_url' => $redirectUrl,
                'enabled_payments'  => $payload['enabled_payments'],
            ],
        ]);

        return $order->fresh();
    }

    /**
     * Inisialisasi transaksi Simulator Sandbox lokal (siap demo tanpa API Key eksternal).
     */
    protected function initializeSimulator(Order $order): Order
    {
        $reference = $this->generateSimulatorReference($order);
        $expiresAt = $order->payment_expires_at ?? now()->addHours(24);

        $payload = [
            'mode'           => 'sandbox_simulator',
            'channel'        => $order->payment_channel ?? $order->metode_pembayaran,
            'reference'      => $reference,
            'webhook_url'    => route('api.payment.webhook'),
            'qris_raw'       => $order->metode_pembayaran === 'qris'
                ? $this->buildQrisPayload($order, $reference)
                : null,
        ];

        $order->update([
            'payment_provider'   => 'simulator',
            'payment_status'     => 'pending',
            'payment_reference'  => $reference,
            'payment_expires_at' => $expiresAt,
            'payment_payload'    => $payload,
        ]);

        return $order->fresh();
    }

    /**
     * Sinkronkan status langsung ke Midtrans Status API (berguna untuk localhost tanpa ngrok).
     */
    public function syncMidtransStatus(Order $order): Order
    {
        if ($order->payment_provider !== 'midtrans' || $order->status !== 'menunggu_pembayaran') {
            return $order;
        }

        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            return $order;
        }

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(10)
            ->get($this->getMidtransApiBaseUrl() . '/' . urlencode($order->kode_order) . '/status');

        if (! $response->successful()) {
            return $order;
        }

        $data = $response->json();
        if (! is_array($data) || empty($data['transaction_status'])) {
            return $order;
        }

        // Bangun signature valid atau proses langsung karena berasal dari Server-to-Server Status API
        $this->applyGatewayTransactionState($order, $data, 'midtrans_api_sync');

        return $order->fresh();
    }

    /**
     * Bangun payload webhook bertanda tangan HMAC untuk Simulator Sandbox.
     */
    public function buildSimulatorWebhookPayload(Order $order, string $transactionStatus = 'settlement'): array
    {
        $grossAmount = (string) $order->total_harga;
        $signature = $this->signSimulatorPayload($order->kode_order, $transactionStatus, $grossAmount);

        return [
            'provider'           => 'simulator',
            'order_id'           => $order->kode_order,
            'transaction_id'     => 'SBX-' . strtoupper(Str::random(10)),
            'transaction_status' => $transactionStatus,
            'payment_type'       => $order->metode_pembayaran,
            'payment_channel'    => $order->payment_channel,
            'gross_amount'       => $grossAmount,
            'status_code'        => $transactionStatus === 'settlement' ? '200' : '202',
            'signature_key'      => $signature,
            'settlement_time'    => now()->toIso8601String(),
        ];
    }

    /**
     * Proses notifikasi Webhook dari Payment Gateway (Midtrans maupun Simulator).
     */
    public function handleWebhookNotification(array $payload): array
    {
        $orderCode = (string) ($payload['order_id'] ?? '');
        $txStatus = strtolower((string) ($payload['transaction_status'] ?? ''));

        if ($orderCode === '' || $txStatus === '') {
            return ['ok' => false, 'code' => 422, 'message' => 'Payload order_id atau transaction_status tidak lengkap.'];
        }

        $order = Order::where('kode_order', $orderCode)->first();
        if (! $order) {
            return ['ok' => false, 'code' => 404, 'message' => 'Pesanan tidak ditemukan.'];
        }

        $provider = $payload['provider'] ?? ($order->payment_provider ?: $this->resolveDriver());

        if (! $this->verifySignature($payload, $provider)) {
            return ['ok' => false, 'code' => 403, 'message' => 'Signature webhook tidak valid.'];
        }

        $grossAmount = (int) round((float) ($payload['gross_amount'] ?? 0));
        if ($grossAmount > 0 && $grossAmount !== (int) $order->total_harga) {
            return ['ok' => false, 'code' => 422, 'message' => 'Nominal pembayaran tidak sesuai dengan total tagihan.'];
        }

        $updated = $this->applyGatewayTransactionState($order, $payload, $provider);

        return [
            'ok'             => true,
            'code'           => 200,
            'message'        => 'Notifikasi pembayaran berhasil diproses.',
            'kode_order'     => $updated->kode_order,
            'order_status'   => $updated->status,
            'payment_status' => $updated->payment_status,
        ];
    }

    /**
     * Terapkan perubahan status order secara atomik & idempoten berdasarkan status gateway.
     */
    protected function applyGatewayTransactionState(Order $order, array $payload, string $source): Order
    {
        $txStatus = strtolower((string) ($payload['transaction_status'] ?? ''));
        $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? 'accept'));

        return DB::transaction(function () use ($order, $payload, $source, $txStatus, $fraudStatus) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            $mergedPayload = array_merge($lockedOrder->payment_payload ?? [], [
                'last_webhook_source' => $source,
                'last_webhook_at'     => now()->toIso8601String(),
                'gateway_response'    => $payload,
            ]);

            $isPaid = $txStatus === 'settlement'
                || ($txStatus === 'capture' && ($fraudStatus === '' || $fraudStatus === 'accept'));

            if ($isPaid) {
                // Idempoten: jika sudah dibayar atau sudah lanjut ke diproses/dikirim/selesai
                if ($lockedOrder->payment_status === 'paid' && $lockedOrder->status !== 'menunggu_pembayaran') {
                    return $lockedOrder;
                }

                $channelLabel = $lockedOrder->metode_pembayaran_label;
                $reference = $payload['transaction_id'] ?? $lockedOrder->payment_reference ?? $lockedOrder->kode_order;
                $providerLabel = ($lockedOrder->payment_provider === 'midtrans' || $source === 'midtrans_api_sync')
                    ? 'Midtrans Sandbox'
                    : 'Sandbox Payment API';

                $updateData = [
                    'payment_status'  => 'paid',
                    'payment_payload' => $mergedPayload,
                    'dibayar_at'      => $lockedOrder->dibayar_at ?? now(),
                    'catatan_admin'   => null,
                ];

                if (in_array($lockedOrder->status, ['menunggu_pembayaran', 'menunggu_verifikasi'], true)) {
                    $updateData['status'] = 'diproses';
                }

                $lockedOrder->update($updateData);

                OrderStatusLog::create([
                    'order_id'   => $lockedOrder->id,
                    'status'     => $lockedOrder->status,
                    'keterangan' => "Pembayaran otomatis terverifikasi via {$providerLabel} ({$channelLabel} • Ref: {$reference}). Pesanan siap dikemas.",
                    'changed_by' => $lockedOrder->user_id,
                    'created_at' => now(),
                ]);

                return $lockedOrder;
            }

            if (in_array($txStatus, ['expire', 'cancel', 'deny'], true)) {
                $gatewayPaymentStatus = $txStatus === 'expire' ? 'expired' : 'failed';

                if ($lockedOrder->status === 'menunggu_pembayaran') {
                    $this->orderService->restoreOrderStock($lockedOrder);

                    $reason = $txStatus === 'expire'
                        ? 'Batas waktu pembayaran Sandbox telah berakhir.'
                        : 'Transaksi dibatalkan atau ditolak oleh Payment Gateway.';

                    $lockedOrder->update([
                        'status'          => 'dibatalkan',
                        'payment_status'  => $gatewayPaymentStatus,
                        'alasan_batal'    => $reason,
                        'payment_payload' => $mergedPayload,
                    ]);

                    OrderStatusLog::create([
                        'order_id'   => $lockedOrder->id,
                        'status'     => 'dibatalkan',
                        'keterangan' => "Pembayaran gagal/kedaluwarsa ({$reason}). Stok produk dikembalikan otomatis.",
                        'changed_by' => $lockedOrder->user_id,
                        'created_at' => now(),
                    ]);
                } else {
                    $lockedOrder->update([
                        'payment_status'  => $gatewayPaymentStatus,
                        'payment_payload' => $mergedPayload,
                    ]);
                }

                return $lockedOrder;
            }

            // Status pending
            $lockedOrder->update([
                'payment_status'  => 'pending',
                'payment_payload' => $mergedPayload,
            ]);

            return $lockedOrder;
        });
    }

    protected function verifySignature(array $payload, string $provider): bool
    {
        if ($provider === 'midtrans') {
            $serverKey = (string) config('services.midtrans.server_key');
            $orderId = (string) ($payload['order_id'] ?? '');
            $statusCode = (string) ($payload['status_code'] ?? '');
            $grossAmount = (string) ($payload['gross_amount'] ?? '');
            $provided = (string) ($payload['signature_key'] ?? '');

            if ($serverKey === '' || $provided === '') {
                return false;
            }

            $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
            return hash_equals($expected, $provided);
        }

        // Simulator HMAC-SHA256 verification
        $orderId = (string) ($payload['order_id'] ?? '');
        $txStatus = (string) ($payload['transaction_status'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $provided = (string) ($payload['signature_key'] ?? '');

        if ($provided === '') {
            return false;
        }

        $expected = $this->signSimulatorPayload($orderId, $txStatus, $grossAmount);
        return hash_equals($expected, $provided);
    }

    protected function signSimulatorPayload(string $orderCode, string $transactionStatus, string $grossAmount): string
    {
        return hash_hmac(
            'sha256',
            "{$orderCode}|{$transactionStatus}|{$grossAmount}",
            (string) config('app.key')
        );
    }

    protected function mapEnabledPayments(Order $order): array
    {
        return match ($order->payment_channel) {
            'bca_va'     => ['bca_va'],
            'bni_va'     => ['bni_va'],
            'bri_va'     => ['bri_va'],
            'mandiri_va' => ['echannel'],
            'gopay'      => ['gopay'],
            'shopeepay'  => ['shopeepay'],
            'ovo', 'dana', 'qris' => ['qris', 'other_qris'],
            default      => match ($order->metode_pembayaran) {
                'bank_va' => ['bca_va', 'bni_va', 'bri_va', 'echannel'],
                'ewallet' => ['gopay', 'shopeepay', 'qris'],
                'qris'    => ['qris', 'other_qris'],
                default   => ['bca_va', 'gopay', 'qris'],
            },
        };
    }

    protected function generateSimulatorReference(Order $order): string
    {
        $numericSeed = str_pad((string) (($order->id * 7919) % 100000000), 8, '0', STR_PAD_LEFT);

        return match ($order->payment_channel) {
            'bca_va'     => '39010' . $numericSeed,
            'bni_va'     => '88080' . $numericSeed,
            'bri_va'     => '26210' . $numericSeed,
            'mandiri_va' => '70012' . $numericSeed,
            'gopay', 'ovo', 'dana', 'shopeepay' => 'EW-' . strtoupper($order->payment_channel) . '-' . substr(md5($order->kode_order), 0, 8),
            'qris'       => 'QRIS-TP-' . substr(md5($order->kode_order), 0, 10),
            default      => 'SBX-' . substr(md5($order->kode_order), 0, 10),
        };
    }

    protected function buildQrisPayload(Order $order, string $reference): string
    {
        return "00020101021226610016ID.CO.TUANPARFUM.WWW0118936009143{$reference}520459995303360540"
            . strlen((string) $order->total_harga) . $order->total_harga
            . '5802ID5911TUAN PARFUM6006PADANG62160512' . $order->kode_order . '6304ABCD';
    }
}
