<?php

namespace App\Http\Controllers;

use App\Models\Parfum;
use App\Models\ParfumPhoto;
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
        // Mengambil data parfum terbaru beserta galeri fotonya
        $parfums = Parfum::with('photos')->latest()->get();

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

            $parfumData = collect($validatedData)->except(['foto', 'fotos', 'delete_photos', 'primary_photo_id'])->all();
            $parfum = Parfum::create($parfumData);

            $this->syncParfumPhotos($parfum, $request);
        });

        return redirect()->route('admin.parfum')
            ->with('success', 'Produk wewangian "' . $validatedData['nama'] . '" berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir edit parfum
     */
    public function edit($id)
    {
        $parfum = Parfum::with('photos')->findOrFail($id);
        return view('pages.admin.parfum-form', compact('parfum', 'id'));
    }

    /**
     * Memperbarui data parfum yang sudah ada
     */
    public function update(Request $request, $id)
    {
        $parfum = Parfum::with('photos')->findOrFail($id);
        $validatedData = $this->validateParfum($request);

        $lockKey = $this->parfumLockKey($validatedData['nama'], $validatedData['kategori'], (int) $validatedData['volume']);

        Cache::lock($lockKey, 10)->block(5, function () use ($request, $parfum, &$validatedData) {
            $this->ensureUniqueParfum(
                $validatedData['nama'],
                $validatedData['kategori'],
                (int) $validatedData['volume'],
                $parfum->id
            );

            $parfumData = collect($validatedData)->except(['foto', 'fotos', 'delete_photos', 'primary_photo_id'])->all();
            $parfum->update($parfumData);

            $this->syncParfumPhotos($parfum, $request);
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
            'nama'             => 'required|string|max:255',
            'kategori'         => 'required|string',
            'volume'           => 'required|integer|min:1',
            'harga'            => 'required|numeric|min:0',
            'stok'             => 'required|integer|min:0',
            'deskripsi'        => 'nullable|string',
            'foto'             => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'fotos'            => 'nullable|array|max:8',
            'fotos.*'          => 'image|mimes:jpeg,png,jpg,webp|max:2048',
            'delete_photos'    => 'nullable|array',
            'delete_photos.*'  => 'integer',
            'primary_photo_id' => 'nullable|integer',
        ], [
            'nama.required'     => 'Nama parfum wajib diisi.',
            'kategori.required' => 'Pilih kategori wewangian.',
            'harga.required'    => 'Harga parfum wajib diisi.',
            'stok.required'     => 'Jumlah stok wajib diisi.',
            'fotos.max'         => 'Maksimal 8 foto produk dapat diunggah sekaligus.',
            'fotos.*.image'     => 'Semua file foto harus berupa gambar.',
            'fotos.*.mimes'     => 'Format foto harus JPG, PNG, atau WEBP.',
            'fotos.*.max'       => 'Ukuran tiap foto maksimal 2 MB.',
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
     * Sinkronkan multi-foto parfum: hapus foto terpilih, simpan unggahan baru, dan tetapkan foto utama.
     */
    private function syncParfumPhotos(Parfum $parfum, Request $request): void
    {
        $deleteIds = collect($request->input('delete_photos', []))
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->all();

        if (! empty($deleteIds)) {
            $toDelete = ParfumPhoto::where('parfum_id', $parfum->id)
                ->whereIn('id', $deleteIds)
                ->get();

            foreach ($toDelete as $photo) {
                $this->deletePhotoFileIfUnused($photo->path, $photo->id);
                $photo->delete();
            }
        }

        $files = [];
        if ($request->hasFile('fotos')) {
            foreach ($request->file('fotos') as $f) {
                if ($f) {
                    $files[] = $f;
                }
            }
        }
        if ($request->hasFile('foto')) {
            $files[] = $request->file('foto');
        }

        if (! empty($files)) {
            $destination = public_path('images/parfums');
            if (! file_exists($destination)) {
                mkdir($destination, 0755, true);
            }

            $nextOrder = (int) (ParfumPhoto::where('parfum_id', $parfum->id)->max('sort_order') ?? -1) + 1;

            foreach ($files as $file) {
                $safeName = time() . '_' . Str::random(6) . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
                $file->move($destination, $safeName);

                ParfumPhoto::create([
                    'parfum_id'  => $parfum->id,
                    'path'       => 'images/parfums/' . $safeName,
                    'sort_order' => $nextOrder++,
                    'is_primary' => false,
                ]);
            }
        }

        $remaining = ParfumPhoto::where('parfum_id', $parfum->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($remaining->isEmpty()) {
            $parfum->update(['foto' => null]);
            return;
        }

        $requestedPrimaryId = (int) $request->input('primary_photo_id', 0);
        $primaryPhoto = $remaining->firstWhere('id', $requestedPrimaryId)
            ?? $remaining->firstWhere('is_primary', true)
            ?? $remaining->first();

        ParfumPhoto::where('parfum_id', $parfum->id)->update(['is_primary' => false]);
        $primaryPhoto->update(['is_primary' => true]);

        $parfum->update(['foto' => $primaryPhoto->path]);
    }

    private function deletePhotoFileIfUnused(string $relativePath, int $ignorePhotoId): void
    {
        if (! str_starts_with($relativePath, 'images/parfums/')) {
            return;
        }

        $stillReferenced = ParfumPhoto::where('path', $relativePath)
            ->where('id', '!=', $ignorePhotoId)
            ->exists();

        if (! $stillReferenced) {
            $fullPath = public_path($relativePath);
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
    }

    /**
     * Menghapus produk parfum
     */
    public function destroy($id)
    {
        $parfum = Parfum::with('photos')->findOrFail($id);
        foreach ($parfum->photos as $photo) {
            $this->deletePhotoFileIfUnused($photo->path, $photo->id);
        }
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
