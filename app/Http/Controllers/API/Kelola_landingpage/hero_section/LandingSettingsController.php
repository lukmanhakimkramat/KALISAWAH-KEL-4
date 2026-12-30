<?php

namespace App\Http\Controllers\API\Kelola_landingpage\hero_section;

use App\Http\Controllers\Controller;
use App\Models\LandingSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LandingSettingsController extends Controller
{
    /**
     * Ambil landing setting
     */
    public function index(Request $request)
    {
        $setting = LandingSetting::first();

        if ($request->is('api/*')) {
            return response()->json([
                'success' => true,
                'data' => $setting
            ], 200);
        }

        return view('admin.kelola_halaman.landing', compact('setting'));
    }

    /**
     * Tambah landing setting
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'hero_title' => 'nullable|string|max:255',
            'hero_subtitle' => 'nullable|string',
            'hero_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hero_image_2' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hero_image_3' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $oldSetting = LandingSetting::first();

        // Hapus data dan gambar lama jika ada
        if ($oldSetting) {
            foreach ([
                $oldSetting->hero_image_path,
                $oldSetting->hero_image_path_2,
                $oldSetting->hero_image_path_3
            ] as $oldImage) {
                if ($oldImage && Storage::disk('public')->exists($oldImage)) {
                    Storage::disk('public')->delete($oldImage);
                }
            }

            $oldSetting->delete();
        }

        $setting = new LandingSetting();

        $setting->hero_title = $validated['hero_title'] ?? null;
        $setting->hero_subtitle = $validated['hero_subtitle'] ?? null;

        // Upload gambar pertama
        if ($request->hasFile('hero_image')) {
            $filename = Str::uuid() . '.' .
                $request->file('hero_image')->getClientOriginalExtension();

            $setting->hero_image_path = $request->file('hero_image')
                ->storeAs('landing', $filename, 'public');
        }

        // Upload gambar kedua
        if ($request->hasFile('hero_image_2')) {
            $filename = Str::uuid() . '.' .
                $request->file('hero_image_2')->getClientOriginalExtension();

            $setting->hero_image_path_2 = $request->file('hero_image_2')
                ->storeAs('landing', $filename, 'public');
        }

        // Upload gambar ketiga
        if ($request->hasFile('hero_image_3')) {
            $filename = Str::uuid() . '.' .
                $request->file('hero_image_3')->getClientOriginalExtension();

            $setting->hero_image_path_3 = $request->file('hero_image_3')
                ->storeAs('landing', $filename, 'public');
        }

        $setting->save();

        // Respons untuk API
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Landing setting berhasil ditambahkan',
                'data' => $setting
            ], 201);
        }

        // Respons untuk Web Admin
        return redirect()
            ->route('admin.landing-settings.index')
            ->with('success', 'Landing setting berhasil disimpan!');
    }

    /**
     * Update landing setting
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'hero_title' => 'nullable|string|max:255',
            'hero_subtitle' => 'nullable|string',
            'hero_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hero_image_2' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hero_image_3' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $setting = LandingSetting::findOrFail($id);

        if (array_key_exists('hero_title', $validated)) {
            $setting->hero_title = $validated['hero_title'];
        }

        if (array_key_exists('hero_subtitle', $validated)) {
            $setting->hero_subtitle = $validated['hero_subtitle'];
        }

        // Update gambar pertama
        if ($request->hasFile('hero_image')) {
            if ($setting->hero_image_path &&
                Storage::disk('public')->exists($setting->hero_image_path)) {
                Storage::disk('public')->delete($setting->hero_image_path);
            }

            $filename = Str::uuid() . '.' .
                $request->file('hero_image')->getClientOriginalExtension();

            $setting->hero_image_path = $request->file('hero_image')
                ->storeAs('landing', $filename, 'public');
        }

        // Update gambar kedua
        if ($request->hasFile('hero_image_2')) {
            if ($setting->hero_image_path_2 &&
                Storage::disk('public')->exists($setting->hero_image_path_2)) {
                Storage::disk('public')->delete($setting->hero_image_path_2);
            }

            $filename = Str::uuid() . '.' .
                $request->file('hero_image_2')->getClientOriginalExtension();

            $setting->hero_image_path_2 = $request->file('hero_image_2')
                ->storeAs('landing', $filename, 'public');
        }

        // Update gambar ketiga
        if ($request->hasFile('hero_image_3')) {
            if ($setting->hero_image_path_3 &&
                Storage::disk('public')->exists($setting->hero_image_path_3)) {
                Storage::disk('public')->delete($setting->hero_image_path_3);
            }

            $filename = Str::uuid() . '.' .
                $request->file('hero_image_3')->getClientOriginalExtension();

            $setting->hero_image_path_3 = $request->file('hero_image_3')
                ->storeAs('landing', $filename, 'public');
        }

        $setting->save();

        // Respons untuk API
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Landing setting berhasil diperbarui',
                'data' => $setting
            ], 200);
        }

        // Respons untuk Web Admin
        return redirect()
            ->route('admin.landing-settings.index')
            ->with('success', 'Landing setting berhasil diperbarui!');
    }
}
