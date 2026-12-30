<?php

namespace App\Http\Controllers\API\Kelola_landingpage\paket;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\KategoriPaket;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KategoriPaketController extends Controller
{
    public function index(Request $request)
    {
        $kategoris = KategoriPaket::orderBy('id', 'desc')->paginate(6);

        if ($request->is('api/*')) {
            return response()->json($kategoris, 200);
        }

        return view(
            'admin.layanan.KategoriPaket.index',
            compact('kategoris')
        );
    }

    public function show($id)
    {
        $data = KategoriPaket::find($id);

        if (!$data) {
            return response()->json([
                'message' => 'Data tidak ditemukan'
            ], 404);
        }

        return response()->json($data, 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kategori' => 'required|string|max:255',
            'tagline' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string',
            'gambar' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hero_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048'
        ]);

        if ($request->hasFile('gambar')) {
            $validated['gambar'] = $request->file('gambar')
                ->store('kategori_paket', 'public');
        }

        if ($request->hasFile('hero_image')) {
            $validated['hero_image'] = $request->file('hero_image')
                ->store('kategori_paket/hero', 'public');
        }

        $slug = Str::slug($request->nama_kategori);

        if (KategoriPaket::where('slug', $slug)->exists()) {
            $slug .= '-' . time();
        }

        $validated['slug'] = $slug;

        $data = KategoriPaket::create($validated);

        // Respons API
        if ($request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Kategori berhasil ditambahkan!',
                'data' => $data
            ], 201);
        }

        // Respons browser
        return redirect()
            ->route('admin.kategori-paket.index')
            ->with('success', 'Kategori berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $data = KategoriPaket::find($id);

        if (!$data) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak ditemukan'
                ], 404);
            }

            return redirect()
                ->route('admin.kategori-paket.index')
                ->with('error', 'Data tidak ditemukan');
        }

        $validated = $request->validate([
            'nama_kategori' => 'required|string|max:255',
            'tagline' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hero_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        foreach (['gambar', 'hero_image'] as $field) {
            if ($request->hasFile($field)) {
                if ($data->$field &&
                    Storage::disk('public')->exists($data->$field)) {
                    Storage::disk('public')->delete($data->$field);
                }

                $folder = $field === 'gambar'
                    ? 'kategori_paket'
                    : 'kategori_paket/hero';

                $validated[$field] = $request->file($field)
                    ->store($folder, 'public');
            } else {
                unset($validated[$field]);
            }
        }

        if ($data->nama_kategori !== $request->nama_kategori) {
            $slug = Str::slug($request->nama_kategori);

            if (KategoriPaket::where('slug', $slug)
                ->where('id', '!=', $id)
                ->exists()) {
                $slug .= '-' . time();
            }

            $validated['slug'] = $slug;
        }

        $data->update($validated);
        $data->refresh();

        if ($request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Kategori berhasil diperbarui!',
                'data' => $data
            ], 200);
        }

        return redirect()
            ->route('admin.kategori-paket.index')
            ->with('success', 'Kategori berhasil diperbarui!');
    }

    public function destroy(Request $request, $id)
    {
        $data = KategoriPaket::find($id);

        if (!$data) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak ditemukan'
                ], 404);
            }

            return redirect()
                ->route('admin.kategori-paket.index')
                ->with('error', 'Data tidak ditemukan');
        }

        foreach (['gambar', 'hero_image'] as $field) {
            if ($data->$field &&
                Storage::disk('public')->exists($data->$field)) {
                Storage::disk('public')->delete($data->$field);
            }
        }

        $data->delete();

        if ($request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Kategori berhasil dihapus!'
            ], 200);
        }

        return redirect()
            ->route('admin.kategori-paket.index')
            ->with('success', 'Kategori berhasil dihapus!');
    }
}
