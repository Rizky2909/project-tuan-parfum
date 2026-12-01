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

        return view('pages.admin.dashboard', compact(
            'totalPendapatan',
            'menungguVerifikasiCount',
            'menungguPembayaranCount',
            'perluDikirimCount',
            'pesananSelesaiCount',
            'stokRendah',
            'stokRendahCount',
            'pesananTerbaru'
        ));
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
     * Menampilkan Laporan Penjualan berdasarkan rentang tanggal yang valid
     */
    public function laporan(Request $request)
    {
        $defaultAwal = now()->startOfMonth()->format('Y-m-d');
        $defaultAkhir = now()->format('Y-m-d');

        if ($request->hasAny(['tanggal_awal', 'tanggal_akhir'])) {
            $validator = Validator::make($request->only(['tanggal_awal', 'tanggal_akhir']), [
                'tanggal_awal'  => 'required|date',
                'tanggal_akhir' => 'required|date|after_or_equal:tanggal_awal',
            ], [
                'tanggal_awal.required'        => 'Tanggal awal wajib diisi.',
                'tanggal_awal.date'            => 'Format tanggal awal tidak valid.',
                'tanggal_akhir.required'       => 'Tanggal akhir wajib diisi.',
                'tanggal_akhir.date'           => 'Format tanggal akhir tidak valid.',
                'tanggal_akhir.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
            ]);

            if ($validator->fails()) {
                return redirect()->route('admin.laporan')
                    ->withErrors($validator)
                    ->withInput();
            }

            $tanggalAwal = Carbon::parse($request->query('tanggal_awal'))->format('Y-m-d');
            $tanggalAkhir = Carbon::parse($request->query('tanggal_akhir'))->format('Y-m-d');
        } else {
            $tanggalAwal = $defaultAwal;
            $tanggalAkhir = $defaultAkhir;
        }

        $start = Carbon::parse($tanggalAwal)->startOfDay();
        $end = Carbon::parse($tanggalAkhir)->endOfDay();

        $orders = Order::with(['items', 'user'])
            ->where('status', 'selesai')
            ->whereBetween('created_at', [$start, $end])
            ->latest()
            ->get();

        $totalTransaksi = $orders->count();
        $totalPendapatan = (int) $orders->sum('total_harga');
        $totalBotol = (int) $orders->sum(fn (Order $order) => $order->items->sum('qty'));

        return view('pages.admin.laporan', compact(
            'orders',
            'tanggalAwal',
            'tanggalAkhir',
            'totalTransaksi',
            'totalPendapatan',
            'totalBotol'
        ));
    }
}
