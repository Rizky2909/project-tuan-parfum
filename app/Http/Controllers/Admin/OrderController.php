<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Parfum;
use App\Models\User;
use App\Services\OrderService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * Tampilkan data dashboard statistik admin dengan metrik nyata
     */
    public function dashboard()
    {
        // 1. Total Pendapatan dari pesanan yang selesai
        $totalPendapatan = Order::where('status', 'selesai')->sum('total_harga');

        // 2. Pesanan Menunggu Verifikasi
        $menungguVerifikasiCount = Order::where('status', 'menunggu_verifikasi')->count();

        // 3. Pesanan Baru / Menunggu Pembayaran
        $menungguPembayaranCount = Order::where('status', 'menunggu_pembayaran')->count();

        // 4. Pesanan Perlu Diproses & Dikirim
        $perluDikirimCount = Order::where('status', 'diproses')->count();

        // 5. Total Pesanan Selesai
        $pesananSelesaiCount = Order::where('status', 'selesai')->count();

        // 6. Peringatan Stok Rendah (<= 5)
        $stokRendah = Parfum::where('stok', '<=', 5)->get();
        $stokRendahCount = $stokRendah->count();

        // 7. 5 Pesanan Terbaru
        $pesananTerbaru = Order::with(['user', 'items'])
            ->latest()
            ->take(5)
            ->get();

        // 8. Data Grafik Penjualan (disinkronkan dengan Laporan Penjualan berdasarkan created_at)
        $completedOrders = Order::where('status', 'selesai')
            ->orderBy('created_at')
            ->get(['total_harga', 'created_at']);

        $weeklyStart = now()->subDays(6)->startOfDay();
        $weeklyEnd = now()->endOfDay();

        $monthlyStart = now()->subMonths(5)->startOfMonth();
        $monthlyEnd = now()->endOfMonth();

        $earliestOrderDate = $completedOrders->first()?->created_at
            ? Carbon::parse($completedOrders->first()->created_at)->startOfMonth()
            : $monthlyStart->copy();
        $allStart = $earliestOrderDate->lessThan($monthlyStart) ? $earliestOrderDate : $monthlyStart->copy();

        $grafikPenjualan = [
            'semua' => $this->buildSalesChartSeries(
                $completedOrders,
                'monthly',
                $allStart,
                $monthlyEnd,
                'Seluruh transaksi selesai (Semua Periode)',
                'Rata-rata penjualan bulanan:',
                route('admin.laporan')
            ),
            'mingguan' => $this->buildSalesChartSeries(
                $completedOrders,
                'daily',
                $weeklyStart,
                $weeklyEnd,
                'Performa transaksi 7 hari terakhir',
                'Rata-rata penjualan harian:',
                route('admin.laporan', [
                    'tanggal_awal' => $weeklyStart->format('Y-m-d'),
                    'tanggal_akhir' => $weeklyEnd->format('Y-m-d'),
                ])
            ),
            'bulanan' => $this->buildSalesChartSeries(
                $completedOrders,
                'monthly',
                $monthlyStart,
                $monthlyEnd,
                'Performa transaksi 6 bulan terakhir',
                'Rata-rata penjualan bulanan:',
                route('admin.laporan', [
                    'tanggal_awal' => $monthlyStart->format('Y-m-d'),
                    'tanggal_akhir' => $monthlyEnd->format('Y-m-d'),
                ])
            ),
        ];

        return view('pages.admin.dashboard', compact(
            'totalPendapatan',
            'menungguVerifikasiCount',
            'menungguPembayaranCount',
            'perluDikirimCount',
            'pesananSelesaiCount',
            'stokRendah',
            'stokRendahCount',
            'pesananTerbaru',
            'grafikPenjualan'
        ));
    }

    /**
     * Bangun data seri grafik penjualan berdasarkan created_at agar konsisten dengan Laporan Penjualan
     */
    protected function buildSalesChartSeries(
        $orders,
        string $mode,
        Carbon $start,
        Carbon $end,
        string $subtitle,
        string $avgLabel,
        ?string $reportUrl = null
    ): array {
        $dayNames = [
            0 => 'Min', 1 => 'Sen', 2 => 'Sel', 3 => 'Rab',
            4 => 'Kam', 5 => 'Jum', 6 => 'Sab',
        ];
        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $buckets = [];
        $cursor = $start->copy();

        if ($mode === 'daily') {
            $cursor->startOfDay();
            $limit = $end->copy()->startOfDay();
            while ($cursor->lessThanOrEqualTo($limit)) {
                $key = $cursor->format('Y-m-d');
                $buckets[$key] = [
                    'label' => $start->diffInDays($end) <= 7
                        ? $dayNames[$cursor->dayOfWeek]
                        : $cursor->format('d') . ' ' . $monthNames[$cursor->month],
                    'full_label' => $dayNames[$cursor->dayOfWeek] . ', ' . $cursor->format('d') . ' ' . $monthNames[$cursor->month] . ' ' . $cursor->format('Y'),
                    'total' => 0,
                    'count' => 0,
                ];
                $cursor->addDay();
            }
        } else {
            $cursor->startOfMonth();
            $limit = $end->copy()->startOfMonth();
            while ($cursor->lessThanOrEqualTo($limit)) {
                $key = $cursor->format('Y-m');
                $buckets[$key] = [
                    'label' => $monthNames[$cursor->month] . ($start->year !== $end->year ? ' ' . $cursor->format('y') : ''),
                    'full_label' => $monthNames[$cursor->month] . ' ' . $cursor->format('Y'),
                    'total' => 0,
                    'count' => 0,
                ];
                $cursor->addMonth();
            }
        }

        foreach ($orders as $order) {
            if (!$order->created_at) {
                continue;
            }
            $dt = Carbon::parse($order->created_at);
            if ($dt->lessThan($start) || $dt->greaterThan($end)) {
                continue;
            }

            $key = $mode === 'daily' ? $dt->format('Y-m-d') : $dt->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['total'] += (int) $order->total_harga;
                $buckets[$key]['count']++;
            }
        }

        $items = array_values($buckets);
        $max = max(array_column($items, 'total') ?: [0]);
        $total = (int) array_sum(array_column($items, 'total'));
        $totalCount = (int) array_sum(array_column($items, 'count'));
        $bucketCount = max(1, count($items));

        return [
            'subtitle' => $subtitle,
            'avg_label' => $avgLabel,
            'avg_value' => (int) round($total / $bucketCount),
            'total' => $total,
            'total_count' => $totalCount,
            'max' => (int) $max,
            'items' => $items,
            'report_url' => $reportUrl,
        ];
    }

    /**
     * Tampilkan daftar pesanan masuk untuk dikelola Admin
     */
    public function index(Request $request)
    {
        $query = Order::with(['user', 'kurir', 'items']);

        // Filter status
        $filterStatus = $request->query('status');
        if ($filterStatus && $filterStatus !== 'semua') {
            $query->where('status', $filterStatus);
        }

        // Pencarian kode order atau nama pelanggan/penerima
        if ($request->filled('q')) {
            $q = ltrim(trim($request->query('q')), '#');
            $query->where(function ($w) use ($q) {
                $w->where('kode_order', 'like', "%{$q}%")
                  ->orWhere('penerima_nama', 'like', "%{$q}%")
                  ->orWhereHas('user', function ($u) use ($q) {
                      $u->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                  });
            });
        }

        $orders = $query->latest()->get();

        // Hitungan per status untuk counter badge tab
        $counts = [
            'semua'               => Order::count(),
            'menunggu_pembayaran' => Order::where('status', 'menunggu_pembayaran')->count(),
            'menunggu_verifikasi' => Order::where('status', 'menunggu_verifikasi')->count(),
            'diproses'            => Order::where('status', 'diproses')->count(),
            'dikirim'             => Order::where('status', 'dikirim')->count(),
            'selesai'             => Order::where('status', 'selesai')->count(),
            'dibatalkan'          => Order::where('status', 'dibatalkan')->count(),
        ];

        return view('pages.admin.pesanan', compact('orders', 'counts', 'filterStatus'));
    }

    /**
     * Tampilkan detail & panel kontrol pesanan Admin
     */
    public function show($id)
    {
        $order = Order::with(['user', 'kurir', 'items.parfum', 'statusLogs.changer'])
            ->where('id', $id)
            ->orWhere('kode_order', $id)
            ->firstOrFail();

        // Daftar kurir aktif yang bisa ditugaskan
        $kurirList = User::where('role', 'kurir')->orderBy('name')->get();

        return view('pages.admin.pesanan-detail', compact('order', 'kurirList'));
    }

    /**
     * Ubah status pesanan secara langsung oleh Admin
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status'          => 'required|in:menunggu_pembayaran,menunggu_verifikasi,diproses,dikirim,selesai,dibatalkan',
            'catatan_status'  => 'nullable|string|max:255',
        ], [
            'status.required' => 'Pilih status pesanan baru.',
            'status.in'       => 'Status pesanan yang dipilih tidak valid.',
        ]);

        $admin = Auth::user();
        $order = Order::findOrFail($id);

        try {
            $updated = $this->orderService->updateStatusByAdmin(
                $order,
                $request->input('status'),
                $request->input('catatan_status'),
                $admin
            );

            return back()->with('success', "Status pesanan #{$updated->kode_order} berhasil diperbarui menjadi \"{$updated->status_label}\".");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Verifikasi bukti pembayaran valid
     */
    public function verifyPayment(Request $request, $id)
    {
        $admin = Auth::user();
        $order = Order::findOrFail($id);

        try {
            $this->orderService->verifyPaymentProof($order, $admin);

            return back()->with('success', "Bukti pembayaran pesanan #{$order->kode_order} berhasil diverifikasi!");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Tolak bukti pembayaran tidak valid
     */
    public function rejectPayment(Request $request, $id)
    {
        $request->validate([
            'alasan_penolakan' => 'required|string|max:255',
        ], [
            'alasan_penolakan.required' => 'Wajib menyertakan alasan penolakan bukti transfer.',
        ]);

        $admin = Auth::user();
        $order = Order::findOrFail($id);

        try {
            $this->orderService->rejectPaymentProof($order, $request->alasan_penolakan, $admin);

            return back()->with('info', "Bukti pembayaran pesanan #{$order->kode_order} telah ditolak dan pelanggan diminta mengunggah ulang.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Penugasan kurir pengantar
     */
    public function assignCourier(Request $request, $id)
    {
        $request->validate([
            'kurir_id'   => 'required|exists:users,id',
            'nomor_resi' => 'nullable|string|max:50',
        ], [
            'kurir_id.required' => 'Pilih salah satu kurir untuk ditugaskan.',
        ]);

        $admin = Auth::user();
        $order = Order::findOrFail($id);

        try {
            $this->orderService->assignCourier($order, (int) $request->kurir_id, $request->nomor_resi, $admin);

            return back()->with('success', 'Kurir pengantar berhasil ditugaskan ke pesanan ini.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Pembatalan pesanan oleh Admin + Restock otomatis
     */
    public function cancel(Request $request, $id)
    {
        $request->validate([
            'alasan_batal' => 'required|string|max:255',
        ], [
            'alasan_batal.required' => 'Mohon isi alasan pembatalan pesanan.',
        ]);

        $admin = Auth::user();
        $order = Order::findOrFail($id);

        try {
            $this->orderService->cancelOrder($order, $request->alasan_batal, $admin);

            return back()->with('info', "Pesanan #{$order->kode_order} berhasil dibatalkan dan stok wewangian telah dikembalikan.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Menampilkan Laporan Penjualan (semua transaksi selesai jika tanggal tidak diset)
     */
    public function laporan(Request $request)
    {
        $rawAwal = $request->query('tanggal_awal');
        $rawAkhir = $request->query('tanggal_akhir');
        $hasAwal = filled($rawAwal);
        $hasAkhir = filled($rawAkhir);

        if ($hasAwal || $hasAkhir) {
            $rules = [
                'tanggal_awal'  => 'nullable|date',
                'tanggal_akhir' => 'nullable|date',
            ];
            if ($hasAwal && $hasAkhir) {
                $rules['tanggal_akhir'] .= '|after_or_equal:tanggal_awal';
            }

            $validator = Validator::make($request->only(['tanggal_awal', 'tanggal_akhir']), $rules, [
                'tanggal_awal.date'            => 'Format tanggal awal tidak valid.',
                'tanggal_akhir.date'           => 'Format tanggal akhir tidak valid.',
                'tanggal_akhir.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
            ]);

            if ($validator->fails()) {
                return redirect()->route('admin.laporan')
                    ->withErrors($validator)
                    ->withInput();
            }
        }

        $tanggalAwal = $hasAwal ? Carbon::parse($rawAwal)->format('Y-m-d') : null;
        $tanggalAkhir = $hasAkhir ? Carbon::parse($rawAkhir)->format('Y-m-d') : null;

        $query = Order::with(['items', 'user'])
            ->where('status', 'selesai');

        if ($tanggalAwal) {
            $query->where('created_at', '>=', Carbon::parse($tanggalAwal)->startOfDay());
        }
        if ($tanggalAkhir) {
            $query->where('created_at', '<=', Carbon::parse($tanggalAkhir)->endOfDay());
        }

        $orders = $query->latest()->get();

        $totalTransaksi = $orders->count();
        $totalPendapatan = (int) $orders->sum('total_harga');
        $totalBotol = (int) $orders->sum(fn (Order $order) => $order->items->sum('qty'));

        // Bangun grafik penjualan yang 100% sesuai dengan data laporan aktif
        if ($tanggalAwal && $tanggalAkhir) {
            $chartStart = Carbon::parse($tanggalAwal)->startOfDay();
            $chartEnd = Carbon::parse($tanggalAkhir)->endOfDay();
            $spanDays = $chartStart->diffInDays($chartEnd);
            $chartMode = $spanDays <= 31 ? 'daily' : 'monthly';
            $chartSubtitle = 'Performa transaksi (' . $chartStart->format('d M Y') . ' – ' . $chartEnd->format('d M Y') . ')';
        } else {
            $earliest = $orders->min('created_at');
            $latest = $orders->max('created_at');
            $defaultMonthStart = now()->subMonths(5)->startOfMonth();
            $chartStart = $tanggalAwal
                ? Carbon::parse($tanggalAwal)->startOfMonth()
                : ($earliest ? Carbon::parse($earliest)->startOfMonth() : $defaultMonthStart->copy());
            if (!$tanggalAwal && $chartStart->greaterThan($defaultMonthStart)) {
                $chartStart = $defaultMonthStart->copy();
            }
            $chartEnd = $tanggalAkhir
                ? Carbon::parse($tanggalAkhir)->endOfMonth()
                : ($latest && Carbon::parse($latest)->greaterThan(now()) ? Carbon::parse($latest)->endOfMonth() : now()->endOfMonth());
            $chartMode = 'monthly';
            $chartSubtitle = $tanggalAwal
                ? 'Performa transaksi mulai ' . Carbon::parse($tanggalAwal)->format('d M Y')
                : ($tanggalAkhir
                    ? 'Performa transaksi sampai ' . Carbon::parse($tanggalAkhir)->format('d M Y')
                    : 'Performa transaksi selesai (Semua Periode)');
        }

        $grafikLaporan = $this->buildSalesChartSeries(
            $orders,
            $chartMode,
            $chartStart,
            $chartEnd,
            $chartSubtitle,
            $chartMode === 'daily' ? 'Rata-rata penjualan harian:' : 'Rata-rata penjualan bulanan:'
        );

        return view('pages.admin.laporan', compact(
            'orders',
            'tanggalAwal',
            'tanggalAkhir',
            'totalTransaksi',
            'totalPendapatan',
            'totalBotol',
            'grafikLaporan'
        ));
    }
}
