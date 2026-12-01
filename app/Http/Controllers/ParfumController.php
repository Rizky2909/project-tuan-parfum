<?php

namespace App\Http\Controllers;

use App\Models\Parfum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ParfumController extends Controller
{
    /**
     * Menampilkan daftar semua produk parfum untuk Admin
     */
    public function index()
    {
        // Mengambil data parfum terbaru dari database
        $parfums = Parfum::latest()->get();

        return view('pages.admin.parfum', compact('parfums'));
    }

    /**
     * Menampilkan formulir penambahan parfum baru
     */
    public function create()
    {
        return view('pages.admin.parfum-form');
    }

    /**
     * Menyimpan produk parfum baru ke dalam database
     * Ditulis mudah dipahami untuk level mahasiswa.
     */
    public function store(Request $request)
    {
        // 1. Validasi data input form
        $validatedData = $this->validateParfum($request);

        // 2. Kunci sementara kombinasi unik agar double-click / request paralel tidak membuat data ganda
        $lockKey = $this->parfumLockKey($validatedData['nama'], $validatedData['kategori'], (int) $validatedData['volume']);

        Cache::lock($lockKey, 10)->block(5, function () use ($request, &$validatedData) {
            $this->ensureUniqueParfum($validatedData['nama'], $validatedData['kategori'], (int) $validatedData['volume']);

            // Upload file foto jika admin mengunggahnya
            $validatedData['foto'] = $this->uploadFoto($request);

            // Simpan data ke tabel parfums
            Parfum::create($validatedData);
        });

        return redirect()->route('admin.parfum')
            ->with('success', 'Produk wewangian "' . $validatedData['nama'] . '" berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir edit parfum
     */
    public function edit($id)
    {
        $parfum = Parfum::findOrFail($id);
        return view('pages.admin.parfum-form', compact('parfum', 'id'));
    }

    /**
     * Memperbarui data parfum yang sudah ada
     */
    public function update(Request $request, $id)
    {
        $parfum = Parfum::findOrFail($id);
        $validatedData = $this->validateParfum($request);

        $lockKey = $this->parfumLockKey($validatedData['nama'], $validatedData['kategori'], (int) $validatedData['volume']);

        Cache::lock($lockKey, 10)->block(5, function () use ($request, $parfum, &$validatedData) {
            $this->ensureUniqueParfum(
                $validatedData['nama'],
                $validatedData['kategori'],
                (int) $validatedData['volume'],
                $parfum->id
            );

            $uploadedFoto = $this->uploadFoto($request);
            if ($uploadedFoto !== null) {
                $validatedData['foto'] = $uploadedFoto;
            }

            $parfum->update($validatedData);
        });

        return redirect()->route('admin.parfum')
            ->with('success', 'Data parfum berhasil diperbarui.');
    }

    /**
     * Validasi dan normalisasi input parfum.
     */
    private function validateParfum(Request $request): array
    {
        $validatedData = $request->validate([
            'nama'      => 'required|string|max:255',
            'kategori'  => 'required|string',
            'volume'    => 'required|integer|min:1',
            'harga'     => 'required|numeric|min:0',
            'stok'      => 'required|integer|min:0',
            'deskripsi' => 'nullable|string',
            'foto'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'nama.required'     => 'Nama parfum wajib diisi.',
            'kategori.required' => 'Pilih kategori wewangian.',
            'harga.required'    => 'Harga parfum wajib diisi.',
            'stok.required'     => 'Jumlah stok wajib diisi.',
        ]);

        $validatedData['nama'] = trim($validatedData['nama']);
        $validatedData['kategori'] = trim($validatedData['kategori']);

        return $validatedData;
    }

    /**
     * Pastikan tidak ada parfum duplikat dengan nama, kategori, dan volume yang sama.
     */
    private function ensureUniqueParfum(string $nama, string $kategori, int $volume, ?int $ignoreId = null): void
    {
        $normalizedName = Str::lower(trim($nama));

        $exists = Parfum::query()
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('kategori', $kategori)
            ->where('volume', $volume)
            ->get(['id', 'nama'])
            ->contains(fn (Parfum $item) => Str::lower(trim($item->nama)) === $normalizedName);

        if ($exists) {
            throw ValidationException::withMessages([
                'nama' => 'Parfum "' . $nama . '" (' . $kategori . ', ' . $volume . ' ml) sudah terdaftar di katalog.',
            ]);
        }
    }

    /**
     * Kunci cache untuk mencegah race condition saat menyimpan parfum yang sama bersamaan.
     */
    private function parfumLockKey(string $nama, string $kategori, int $volume): string
    {
        return 'parfum-write:' . sha1(Str::lower(trim($nama)) . '|' . $kategori . '|' . $volume);
    }

    /**
     * Unggah foto parfum jika ada pada request.
     */
    private function uploadFoto(Request $request): ?string
    {
        if (! $request->hasFile('foto')) {
            return null;
        }

        $file = $request->file('foto');
        $fileName = time() . '_' . $file->getClientOriginalName();
        $file->move(public_path('images/parfums'), $fileName);

        return 'images/parfums/' . $fileName;
    }

    /**
     * Menghapus produk parfum
     */
    public function destroy($id)
    {
        $parfum = Parfum::findOrFail($id);
        $parfum->delete();

        return redirect()->route('admin.parfum')
            ->with('success', 'Produk parfum telah dihapus.');
    }

    /**
     * Menampilkan halaman Manajemen Stok yang terhubung langsung dengan tabel parfums
     */
    public function stok(Request $request)
    {
        $query = Parfum::query();

        if ($request->filled('q')) {
            $q = trim($request->query('q'));
            $query->where(function ($w) use ($q) {
                $w->where('nama', 'like', "%{$q}%")
                  ->orWhere('kategori', 'like', "%{$q}%");
            });
        }

        $parfums = $query->latest()->get();

        return view('pages.admin.stok', compact('parfums'));
    }

    /**
     * Menyimpan penyesuaian stok (+/-) untuk satu atau beberapa varian parfum
     */
    public function updateStok(Request $request)
    {
        $validated = $request->validate([
            'adjustments'   => 'required|array',
            'adjustments.*' => 'nullable|integer',
        ], [
            'adjustments.required'  => 'Tidak ada data penyesuaian stok yang dikirim.',
            'adjustments.*.integer' => 'Nilai penyesuaian stok harus berupa angka bulat.',
        ]);

        $adjustments = $validated['adjustments'];

        $updatedCount = DB::transaction(function () use ($adjustments) {
            $ids = array_keys($adjustments);
            $parfums = Parfum::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
            $changed = 0;

            foreach ($adjustments as $parfumId => $deltaRaw) {
                $delta = (int) ($deltaRaw ?? 0);
                if ($delta === 0) {
                    continue;
                }

                $parfum = $parfums->get((int) $parfumId);
                if (! $parfum) {
                    continue;
                }

                $newStok = $parfum->stok + $delta;
                if ($newStok < 0) {
                    throw ValidationException::withMessages([
                        'adjustments.' . $parfumId => 'Stok akhir untuk "' . $parfum->nama . '" tidak boleh kurang dari 0 (stok saat ini: ' . $parfum->stok . ' botol).',
                    ]);
                }

                $parfum->stok = $newStok;
                $parfum->save();
                $changed++;
            }

            return $changed;
        });

        if ($updatedCount === 0) {
            return redirect()->route('admin.stok')
                ->with('info', 'Tidak ada perubahan stok yang disimpan (semua nilai penyesuaian 0).');
        }

        return redirect()->route('admin.stok')
            ->with('success', "Penyesuaian stok berhasil disimpan untuk {$updatedCount} varian parfum.");
    }
}
