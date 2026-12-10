@extends('layouts.app')

@section('title', 'Audit & Rekonsiliasi')
@section('page_title', 'Rekonsiliasi Tutup Buku & Audit Kas Permanen')
@section('page_subtitle', 'Pencocokan saldo sistem vs. kas fisik/bank/QRIS serta jejak audit immutable')

@section('content')
{{-- =====================================================================
     BAGIAN 1: REKONSILIASI TUTUP BUKU (GRID 5:7)
     ===================================================================== --}}
<div class="row g-3 mb-4">
    {{-- Kiri: Form Pengesahan Tutup Buku (Pengasuh) / Ringkasan Saldo Sistem --}}
    <div class="col-12 col-lg-5">
        <div class="ft-card h-100">
            <div class="ft-card-header">
                <div>
                    <h2 class="ft-section-title">Rekonsiliasi Tutup Buku</h2>
                    <div class="text-ft-secondary" style="font-size:0.76rem;">Bandingkan saldo sistem terhadap uang fisik &amp; bank</div>
                </div>
                <span class="badge-ft badge-ft-neutral"><i class="bi bi-lock-fill"></i> Pengasuh</span>
            </div>

            <div class="ft-card-body">
                {{-- Box Saldo Sistem --}}
                <div class="p-3 rounded-3 mb-3" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                    <div class="text-ft-secondary" style="font-size:0.76rem;">Saldo Kas Tercatat di Sistem Saat Ini</div>
                    <div class="fw-bold nominal mt-1" style="font-size:1.5rem;color:#047857;">
                        Rp {{ number_format($saldoSistem, 0, ',', '.') }}
                    </div>
                    <div class="d-flex justify-content-between text-ft-muted mt-2 pt-2 border-top" style="font-size:0.74rem;border-color:#E2E8F0 !important;">
                        <span class="nominal">Masuk: Rp {{ number_format($totalMasuk, 0, ',', '.') }}</span>
                        <span class="nominal">Keluar: Rp {{ number_format($totalKeluar, 0, ',', '.') }}</span>
                    </div>
                </div>

                @if(auth()->user()->isPengasuh())
                    <form action="{{ route('audit.rekonsiliasi.store') }}" method="POST" onsubmit="return confirm('Sahkan dan kunci Berita Acara Rekonsiliasi Tutup Buku ini secara permanen?')">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Nama Periode Tutup Buku</label>
                            <input type="text" name="periode" class="form-control form-control-sm" value="Tutup Buku {{ now()->translatedFormat('F Y') }}" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-12">
                                <label class="form-label">Uang Fisik di Brankas (Rp)</label>
                                <input type="number" name="uang_fisik" id="inpFisik" class="form-control form-control-sm nominal" min="0" value="0" required oninput="hitungSelisihRekon()">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Saldo Rek. 0111241767 (Rp)</label>
                                <input type="number" name="saldo_bank" id="inpBank" class="form-control form-control-sm nominal" min="0" value="0" required oninput="hitungSelisihRekon()">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Settlement QRIS (Rp)</label>
                                <input type="number" name="saldo_qris" id="inpQris" class="form-control form-control-sm nominal" min="0" value="0" required oninput="hitungSelisihRekon()">
                            </div>
                        </div>

                        {{-- Kalkulator Selisih Live --}}
                        <div class="p-3 rounded-3 mb-3" id="boxSelisihRekon" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                            <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:0.78rem;">
                                <span class="text-ft-secondary">Total Saldo Aktual</span>
                                <strong class="nominal" id="txtTotalAktual">Rp 0</strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center" style="font-size:0.82rem;">
                                <span class="text-ft-secondary">Selisih (Variance)</span>
                                <strong class="nominal" id="txtSelisih">Rp {{ number_format(0 - $saldoSistem, 0, ',', '.') }}</strong>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Catatan Pengesahan <span class="text-ft-muted">(opsional)</span></label>
                            <textarea name="catatan" class="form-control form-control-sm" rows="2" placeholder="Contoh: Saldo brankas & mutasi rekening telah dicocokkan."></textarea>
                        </div>

                        <button type="submit" class="btn btn-ft-primary w-100 fw-semibold">
                            <i class="bi bi-lock-fill me-1"></i> Sahkan &amp; Kunci Tutup Buku
                        </button>
                    </form>
                @else
                    <div class="alert alert-warning mb-0" style="font-size:0.8rem;">
                        <i class="bi bi-shield-lock me-1"></i>
                        <strong>Pemisahan Wewenang (Segregation of Duties):</strong> Formulir pengesahan &amp; penguncian rekonsiliasi tutup buku hanya dapat dieksekusi oleh akun <strong>Pengasuh</strong>.
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Kanan: Riwayat Periode Terkunci (Berita Acara Rekonsiliasi) --}}
    <div class="col-12 col-lg-7">
        <div class="ft-card h-100 d-flex flex-column">
            <div class="ft-card-header">
                <div>
                    <h2 class="ft-section-title">Riwayat Periode Terkunci</h2>
                    <div class="text-ft-secondary" style="font-size:0.76rem;">Arsip berita acara rekonsiliasi tutup buku yang telah disahkan</div>
                </div>
                <span class="badge-ft badge-ft-neutral">{{ $riwayatRekonsiliasi->count() }} Periode</span>
            </div>

            <div class="table-responsive flex-grow-1">
                <table class="table-ft">
                    <thead>
                        <tr>
                            <th>Periode &amp; Waktu</th>
                            <th>Pengesah</th>
                            <th class="text-end">Saldo Sistem</th>
                            <th class="text-end">Selisih</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($riwayatRekonsiliasi as $rekon)
                            @php
                                $val = is_array($rekon->nilai_baru) ? $rekon->nilai_baru : [];
                                $selisih = (int) ($val['selisih_variance'] ?? 0);
                                $sSistem = (int) ($val['saldo_sistem'] ?? 0);
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $val['periode'] ?? 'Tutup Buku' }}</div>
                                    <div class="text-ft-muted nominal" style="font-size:0.74rem;">{{ $rekon->created_at->format('d/m/Y H:i') }} WIB</div>
                                </td>
                                <td class="text-ft-secondary" style="font-size:0.82rem;">{{ $rekon->user->name ?? 'Pengasuh' }}</td>
                                <td class="text-end nominal">Rp {{ number_format($sSistem, 0, ',', '.') }}</td>
                                <td class="text-end fw-semibold nominal" style="color:{{ $selisih === 0 ? '#047857' : '#B91C1C' }};">
                                    Rp {{ number_format($selisih, 0, ',', '.') }}
                                </td>
                                <td>
                                    <span class="badge-ft {{ $selisih === 0 ? 'badge-ft-neutral' : 'badge-ft-warning' }}">
                                        <i class="bi bi-lock-fill"></i> {{ $selisih === 0 ? 'Terkunci' : 'Selisih' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-ft-secondary">
                                    <i class="bi bi-clipboard-check fs-3 d-block mb-2 text-ft-muted"></i>
                                    <div class="fw-medium text-dark mb-1">Belum ada periode tutup buku</div>
                                    <div style="font-size:0.78rem;">Berita acara rekonsiliasi yang disahkan Pengasuh akan tampil terkunci di sini.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- =====================================================================
     BAGIAN 2: TIMELINE AUDIT KAS PERMANEN (IMMUTABLE AUDIT TRAIL)
     ===================================================================== --}}
<div class="ft-card">
    <div class="ft-card-header">
        <div>
            <h2 class="ft-section-title">Audit Kas Permanen (Immutable Log)</h2>
            <div class="text-ft-secondary" style="font-size:0.76rem;">Catatan riwayat setiap aksi sistem yang tidak dapat diubah maupun dihapus</div>
        </div>
        <form method="GET" action="{{ route('audit.index') }}" class="d-flex flex-wrap gap-2">
            <select name="aksi" class="form-select form-select-sm" style="width:180px;">
                <option value="">Semua Jenis Aksi</option>
                @foreach($aksiList as $ak)
                    <option value="{{ $ak }}" {{ request('aksi') === $ak ? 'selected' : '' }}>{{ $ak }}</option>
                @endforeach
            </select>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari alasan / tabel..." style="width:180px;">
            <button type="submit" class="btn btn-ft-secondary btn-sm"><i class="bi bi-funnel"></i> Filter</button>
        </form>
    </div>

    <div class="ft-card-body">
        @if($logs->isEmpty())
            <div class="text-center py-4 text-ft-secondary">
                <i class="bi bi-shield-check fs-3 d-block mb-2 text-ft-muted"></i>
                Belum ada catatan log audit.
            </div>
        @else
            <div class="ft-timeline">
                @foreach($logs as $log)
                    @php
                        $aksiUpper = strtoupper($log->aksi);
                        $aksiBadge = match(true) {
                            str_contains($aksiUpper, 'VOID') || str_contains($aksiUpper, 'REJECT') => 'badge-ft-danger',
                            str_contains($aksiUpper, 'REKONSILIASI') => 'badge-ft-neutral',
                            str_contains($aksiUpper, 'VERIFY') || str_contains($aksiUpper, 'BAYAR') || str_contains($aksiUpper, 'SYNC') => 'badge-ft-success',
                            default => 'badge-ft-info',
                        };
                    @endphp
                    <div class="ft-timeline-item">
                        <span class="ft-timeline-dot"></span>
                        <div class="p-3 rounded-3" style="background:#FFFFFF;border:1px solid #F1F5F9;">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="badge-ft {{ $aksiBadge }}">{{ $log->aksi }}</span>
                                    <span class="font-monospace text-ft-secondary" style="font-size:0.75rem;">
                                        {{ $log->nama_tabel }}#{{ $log->record_id }}
                                    </span>
                                    <span class="text-ft-muted" style="font-size:0.75rem;">
                                        oleh <strong class="text-dark">{{ $log->user->name ?? 'Sistem' }}</strong>
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="text-ft-muted nominal" style="font-size:0.74rem;">
                                        {{ $log->created_at->format('d/m/Y H:i:s') }} WIB
                                    </span>
                                    <button type="button" class="btn btn-ft-secondary btn-sm py-0 px-2" style="font-size:0.74rem;" data-bs-toggle="modal" data-bs-target="#modalAudit{{ $log->id }}">
                                        Diff JSON
                                    </button>
                                </div>
                            </div>
                            <div class="text-ft-secondary" style="font-size:0.82rem;">
                                {{ $log->alasan ?: 'Aktivitas tercatat otomatis oleh sistem.' }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @if($logs->hasPages())
        <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-color:#F1F5F9 !important;">
            <div class="text-ft-secondary" style="font-size:0.78rem;">
                Menampilkan {{ $logs->firstItem() }}–{{ $logs->lastItem() }} dari {{ $logs->total() }} entri audit
            </div>
            <div>{{ $logs->links() }}</div>
        </div>
    @endif
</div>

{{-- Modal Detail Sebelum & Sesudah (Di Luar Timeline) --}}
@foreach($logs as $log)
<div class="modal fade" id="modalAudit{{ $log->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="text-ft-muted font-monospace" style="font-size:0.74rem;">{{ $log->nama_tabel }}#{{ $log->record_id }} &middot; IP {{ $log->ip_address ?? '-' }}</div>
                    <h6 class="modal-title fw-semibold">Detail Audit #{{ $log->id }} — {{ $log->aksi }}</h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="form-label fw-semibold">Nilai Sebelum (Old Value)</div>
                        <pre class="p-3 rounded-3 mb-0 font-monospace" style="background:#F8FAFC;border:1px solid #E2E8F0;font-size:0.76rem;white-space:pre-wrap;">{{ $log->nilai_lama ? json_encode($log->nilai_lama, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '— (Record baru)' }}</pre>
                    </div>
                    <div class="col-md-6">
                        <div class="form-label fw-semibold">Nilai Sesudah (New Value)</div>
                        <pre class="p-3 rounded-3 mb-0 font-monospace" style="background:#ECFDF5;border:1px solid #A7F3D0;font-size:0.76rem;white-space:pre-wrap;color:#065F46;">{{ $log->nilai_baru ? json_encode($log->nilai_baru, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '—' }}</pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endforeach
@endsection

@push('scripts')
<script>
    function hitungSelisihRekon() {
        const saldoSistem = {{ (int) $saldoSistem }};
        const fisik = parseInt(document.getElementById('inpFisik')?.value || 0, 10) || 0;
        const bank = parseInt(document.getElementById('inpBank')?.value || 0, 10) || 0;
        const qris = parseInt(document.getElementById('inpQris')?.value || 0, 10) || 0;
        const total = fisik + bank + qris;
        const selisih = total - saldoSistem;

        const fmt = (n) => (n < 0 ? '-Rp ' : 'Rp ') + new Intl.NumberFormat('id-ID').format(Math.abs(n));
        const elTotal = document.getElementById('txtTotalAktual');
        const elSelisih = document.getElementById('txtSelisih');
        const box = document.getElementById('boxSelisihRekon');

        if (elTotal) elTotal.textContent = fmt(total);
        if (elSelisih) {
            elSelisih.textContent = selisih === 0 ? 'Rp 0 (COCOK)' : fmt(selisih);
            elSelisih.style.color = selisih === 0 ? '#047857' : '#B91C1C';
        }
        if (box) {
            box.style.background = selisih === 0 ? '#ECFDF5' : '#FEF2F2';
            box.style.borderColor = selisih === 0 ? '#A7F3D0' : '#FECACA';
        }
    }
</script>
@endpush