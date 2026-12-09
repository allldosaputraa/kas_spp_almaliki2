<?php

namespace App\Http\Controllers;

use App\Models\Santri;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;

class SantriController extends Controller
{
    public function index(Request $request)
    {
        $query = Santri::with('tahunAjaran')->latest();

        if ($request->filled('search')) {
            $keyword = $request->search;
            $query->where(function ($q) use ($keyword) {
                $q->where('nis', 'like', "%{$keyword}%")
                  ->orWhere('nama_santri', 'like', "%{$keyword}%")
                  ->orWhere('kamar_asrama', 'like', "%{$keyword}%")
                  ->orWhere('nama_wali', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status_santri')) {
            $query->where('status_santri', $request->status_santri);
        }

        $santri = $query->paginate(10)->withQueryString();
        $tahunAjaranList = TahunAjaran::where('is_aktif', true)->orderBy('tahun', 'desc')->get();

        return view('master.santri.index', compact('santri', 'tahunAjaranList'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajaran,id'],
            'nis' => ['required', 'string', 'max:30', 'unique:santri,nis'],
            'nama_santri' => ['required', 'string', 'max:120'],
            'kamar_asrama' => ['required', 'string', 'max:50'],
            'nama_wali' => ['required', 'string', 'max:120'],
            'no_wa_wali' => ['required', 'string', 'max:20'],
            'status_santri' => ['required', 'in:aktif,boyong,lulus'],
        ]);

        $data['no_wa_wali'] = $this->formatNomorWa($data['no_wa_wali']);

        Santri::create($data);

        return redirect()->route('santri.index')
            ->with('success', 'Data santri berhasil ditambahkan.');
    }

    public function update(Request $request, Santri $santri)
    {
        $data = $request->validate([
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajaran,id'],
            'nis' => ['required', 'string', 'max:30', 'unique:santri,nis,' . $santri->id],
            'nama_santri' => ['required', 'string', 'max:120'],
            'kamar_asrama' => ['required', 'string', 'max:50'],
            'nama_wali' => ['required', 'string', 'max:120'],
            'no_wa_wali' => ['required', 'string', 'max:20'],
            'status_santri' => ['required', 'in:aktif,boyong,lulus'],
        ]);

        $data['no_wa_wali'] = $this->formatNomorWa($data['no_wa_wali']);

        $santri->update($data);

        return redirect()->route('santri.index')
            ->with('success', 'Data santri berhasil diperbarui.');
    }

    public function destroy(Santri $santri)
    {
        if ($santri->pembayaranSpp()->exists()) {
            return back()->with('error', 'Santri tidak dapat dihapus karena sudah memiliki riwayat tagihan SPP. Ubah status menjadi Boyong atau Lulus.');
        }

        $santri->delete();

        return redirect()->route('santri.index')
            ->with('success', 'Data santri berhasil dihapus.');
    }

    private function formatNomorWa(string $nomor): string
    {
        $clean = preg_replace('/[^0-9]/', '', $nomor);

        if (str_starts_with($clean, '0')) {
            return '62' . substr($clean, 1);
        }

        return $clean;
    }
}