<?php

namespace App\Http\Controllers\API\Kelola_fasilitas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Fasilitas;
use Illuminate\Support\Facades\Storage;

class FasilitasController extends Controller
{

    // tampil semua fasilitas
    public function index(Request $request)
    {
        $data = Fasilitas::with('kategori')->get();

        if ($request->is('api/*')) {
            return response()->json($data, 200);
        }

        return view('admin.kelola_fasilitas.fasilitas', compact('data'));
    }


    // tampil detail fasilitas
    public function show($id)
    {
        $data = Fasilitas::with('kategori')->find($id);

        if (!$data) {
            return response()->json([
                'message' => 'Data tidak ditemukan'
            ], 404);
        }

        return response()->json($data, 200);
    }

    // tambah fasilitas

public function store(Request $request)
{
    $validated = $request->validate([
        'kategori_fasilitas_id' => 'nullable|exists:kategori_fasilitas,id',
        'nama_fasilitas' => 'required|string|max:255',
        'tipe_fasilitas' => 'required|in:informasi,paket,sewa',
        'harga' => 'nullable|numeric|min:0',
        'stok' => 'nullable|integer|min:0',
        'deskripsi' => 'nullable|string',
        'gambar' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        'status' => 'required|in:aktif,nonaktif'
    ]);

    if ($request->tipe_fasilitas == 'sewa') {
        if ($request->harga === null || $request->harga === '') {
            return $request->expectsJson()
                ? response()->json([
                    'message' => 'Harga wajib diisi untuk fasilitas sewa'
                ], 422)
                : redirect()->back()->withInput()->with('error', 'Harga wajib diisi untuk fasilitas sewa');
        }

        if ($request->stok === null || $request->stok === '') {
            return $request->expectsJson()
                ? response()->json([
                    'message' => 'Stok wajib diisi untuk fasilitas sewa'
                ], 422)
                : redirect()->back()->withInput()->with('error', 'Stok wajib diisi untuk fasilitas sewa');
        }
    }

    $path = null;

    if ($request->hasFile('gambar')) {
        $path = $request->file('gambar')->store('fasilitas', 'public');
    }

    $data = Fasilitas::create([
        'kategori_fasilitas_id' => $validated['kategori_fasilitas_id'] ?? null,
        'nama_fasilitas' => $validated['nama_fasilitas'],
        'tipe_fasilitas' => $validated['tipe_fasilitas'],
        'harga' => $validated['harga'] ?? null,
        'stok' => $validated['stok'] ?? null,
        'deskripsi' => $validated['deskripsi'] ?? null,
        'gambar' => $path,
        'status' => $validated['status']
    ]);

    if ($request->expectsJson() || $request->is('api/*')) {
        return response()->json([
            'success' => true,
            'message' => 'Fasilitas berhasil ditambahkan',
            'data' => $data
        ], 201);
    }

    return redirect()->back()->with('success', 'Fasilitas berhasil ditambahkan');
}


        public function indexPublic()
    {
        $data = Fasilitas::where('status', 'aktif')
            ->select(
                'nama_fasilitas',
                'stok',
                'harga',
            )
            ->get();

        // return response()->json($data, 200);

        return redirect()->back()->with('success', 'Fasilitas berhasil dihapus');
    }

    public function fasilitasBooking()
{
    $data = Fasilitas::where(
            'tipe_fasilitas',
            'sewa'
        )
        ->where(
            'status',
            'aktif'
        )
        ->where(
            'stok',
            '>',
            0
        )
        ->latest()
        ->get();

    return response()->json($data, 200);
}
}
