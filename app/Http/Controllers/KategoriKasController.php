<?php

namespace App\Http\Controllers;

use App\Models\KategoriKas;
use Illuminate\Http\Request;

class KategoriKasController extends Controller
{
    public function index()
    {
        $kategoriKas = KategoriKas::withCount('kasOperasional')
            ->orderBy('jenis')
            ->orderBy('kode_kategori')
            ->get();

        return view('master.kategori_kas.index', compact('kategoriKas'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode_kategori' => ['required', 'string', 'max:20', 'unique:kategori_kas,kode_kategori'],
            'nama_kategori' => ['required', 'string', 'max:100'],
            'jenis' => ['required', 'in:masuk,keluar'],
            'keterangan' => ['nullable', 'string'],
        ]);

        KategoriKas::create($data);

        return redirect()->route('kategori-kas.index')
            ->with('success', 'Kategori kas berhasil ditambahkan.');
    }

    public function update(Request $request, KategoriKas $kategoriKa)
    {
        $data = $request->validate([
            'kode_kategori' => ['required', 'string', 'max:20', 'unique:kategori_kas,kode_kategori,' . $kategoriKa->id],
            'nama_kategori' => ['required', 'string', 'max:100'],
            'jenis' => ['required', 'in:masuk,keluar'],
            'keterangan' => ['nullable', 'string'],
        ]);

        // Kunci permanen kode dan jenis pada kategori sistem KM-01 agar sinkronisasi otomatis SPP tidak rusak
        if ($kategoriKa->kode_kategori === 'KM-01') {
            $data['kode_kategori'] = 'KM-01';
            $data['jenis'] = 'masuk';
        }

        $kategoriKa->update($data);

        return redirect()->route('kategori-kas.index')
            ->with('success', 'Kategori kas berhasil diperbarui.');
    }

    public function destroy(KategoriKas $kategoriKa)
    {
        if ($kategoriKa->kode_kategori === 'KM-01') {
            return back()->with('error', 'Kategori default KM-01 (Pembayaran SPP Santri) tidak boleh dihapus karena digunakan untuk sinkronisasi otomatis.');
        }

        if ($kategoriKa->kasOperasional()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena sudah dipakai pada transaksi kas operasional.');
        }

        $kategoriKa->delete();

        return redirect()->route('kategori-kas.index')
            ->with('success', 'Kategori kas berhasil dihapus.');
    }
}