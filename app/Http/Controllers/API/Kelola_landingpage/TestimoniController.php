<?php

namespace App\Http\Controllers\API\Kelola_landingpage;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Testimoni;
use Illuminate\Support\Str;

class TestimoniController extends Controller
{
    // Menampilkan halaman form review bagi pengunjung
    public function create()
    {
        return view('pengunjung.landing-page.testimoni.review');
    }

    // Menyimpan ulasan pengunjung
    public function store(Request $request)
    {
        // 1. Validasi input
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'instansi' => 'required|string|max:255',
            'rating' => 'required|integer|between:1,5',
            'ulasan' => 'required|string|max:2000',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // 2. Normalisasi teks untuk pemeriksaan duplikat
        $nama = Str::lower(trim($validated['nama']));
        $ulasan = Str::lower(
            preg_replace('/\s+/', ' ', trim($validated['ulasan']))
        );

        // 3. Ambil testimoni yang memiliki nama dan rating sama
        $testimonis = Testimoni::whereRaw(
            'LOWER(TRIM(nama)) = ?',
            [$nama]
        )
        ->where('rating', $validated['rating'])
        ->get();

        // 4. Periksa kemiripan isi ulasan
        foreach ($testimonis as $existing) {

            $ulasanLama = Str::lower(
                preg_replace('/\s+/', ' ', trim($existing->ulasan))
            );

            similar_text(
                $ulasan,
                $ulasanLama,
                $persentase
            );

            // Jika kemiripan mencapai 85%, dianggap duplikat
            if ($persentase >= 85) {

                $message = 'Ulasan yang kamu kirim terlalu mirip dengan ulasan sebelumnya. Silakan tulis ulasan yang berbeda.';

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message
                    ], 422);
                }

                return redirect()->back()
                    ->withInput()
                    ->withErrors(['ulasan' => $message]);
            }
        }

        // 5. Simpan data jika tidak terdeteksi duplikat
        $testimoni = new Testimoni();

        $testimoni->nama = $validated['nama'];
        $testimoni->instansi = $validated['instansi'];
        $testimoni->rating = $validated['rating'];
        $testimoni->ulasan = $validated['ulasan'];

        // Upload foto jika pengunjung menyertakan foto
        if ($request->hasFile('foto')) {
            $file = $request->file('foto');

            $filename = Str::uuid() . '.' .
                $file->getClientOriginalExtension();

            $path = $file->storeAs(
                'testimonials',
                $filename,
                'public'
            );

            $testimoni->foto_path = $path;
        }

        $testimoni->save();

        // 6. Respons JSON untuk AJAX
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Review berhasil dikirim dan ditampilkan.',
                'data' => $testimoni
            ], 201);
        }

        // 7. Respons untuk pengiriman form biasa
        return redirect()->back()->with(
            'success',
            'Review berhasil dikirim dan ditampilkan.'
        );
    }
}
