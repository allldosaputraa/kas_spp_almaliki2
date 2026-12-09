<?php

namespace App\Http\Controllers;

use App\Models\TahunAjaran;
use Illuminate\Http\Request;

class TahunAjaranController extends Controller
{
    public function index()
    {
        $tahunAjaran = TahunAjaran::withCount('santri')->latest()->get();
        return view('master.tahun_ajaran.index', compact('tahunAjaran'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tahun' => ['required', 'string', 'max:20'],
            'nama_golongan' => ['required', 'string', 'max:50'],
            'nominal_spp' => ['required', 'integer', 'min:0'],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        $data['is_aktif'] = $request->boolean('is_aktif');

        TahunAjaran::create($data);

        return redirect()->route('tahun-ajaran.index')
            ->with('success', 'Data tahun ajaran & golongan SPP berhasil ditambahkan.');
    }

    public function update(Request $request, TahunAjaran $tahunAjaran)
    {
        $data = $request->validate([
            'tahun' => ['required', 'string', 'max:20'],
            'nama_golongan' => ['required', 'string', 'max:50'],
            'nominal_spp' => ['required', 'integer', 'min:0'],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        $data['is_aktif'] = $request->boolean('is_aktif');

        $tahunAjaran->update($data);

        return redirect()->route('tahun-ajaran.index')
            ->with('success', 'Data tahun ajaran berhasil diperbarui.');
    }

    public function destroy(TahunAjaran $tahunAjaran)
    {
        if ($tahunAjaran->santri()->exists()) {
            return back()->with('error', 'Tidak dapat dihapus karena masih digunakan oleh data santri.');
        }

        $tahunAjaran->delete();

        return redirect()->route('tahun-ajaran.index')
            ->with('success', 'Data tahun ajaran berhasil dihapus.');
    }
}