@extends('layouts.app')

@section('title', 'Audit & Rekonsiliasi Kas')
@section('page_title', 'Audit Kas Permanen & Rekonsiliasi Tutup Buku')

@section('content')
{{-- Ringkasan Posisi Kas untuk Audit --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="card p-3 border-start border-4 border-primary">
            <div class="text-muted small">Saldo Sistem (Buku Kas Umum Aktif)</div>
            <h4 class="fw-bold text-primary mb-0 mt-1">Rp {{ number_format($saldoSistem, 0, ',', '.') }}</h4>
            <small class="text-muted">Masuk: Rp {{ number_format($totalKasMasuk, 0, ',', '.') }} • Keluar: Rp {{ number_format($totalKasKeluar, 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card p-3 border-start border-4 border-dark">
            <div class="text-muted small">Transaksi Berstatus VOID</div>
            <h4 class="fw-bold text-dark mb-0 mt-1">{{ $jumlahTransaksiVoid }} Transaksi</h4>
            <small class="text-muted">Riwayat tersimpan permanen (No Hard Delete)</small>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card p-3 border-start border-4 border-success">
            <div class="text-muted small">Berita Acara Rekonsiliasi</div>
            <h4 class="fw-bold text-success mb-0 mt-1">{{ $riwayatRekonsiliasi->count() }} Catatan</h4>
            <small class="text-muted">Disahkan oleh Pengasuh / Auditor Internal</small>
        </div>
    </div>
</div>

{{-- Panel Rekonsiliasi Tutup Buku --}}
<div class="row g-3 mb-4">
    @if(auth()->user()->isPengasuh())
    <div class="col-12 col-lg-5">
        <div class="card p-3 p-md-4 h-100">
            <h6 class="fw-bold text-primary mb-1"><i class="bi bi-clipboard-check me-1"></i> Form Rekonsiliasi Tutup Buku (Pengasuh)</h6>
            <p class="small text-muted mb-3">Cocokkan <strong>Saldo Sistem</strong> dengan total uang aktual di brankas, mutasi Rekening 0111241767, dan settlement QRIS.</p>

            <form action="{{ route('audit.rekonsiliasi.store') }}" method="POST">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Label Periode Tutup Buku</label>
                    <input type="text" name="periode_label" class="form-control form-control-sm" value="Tutup Buku {{ date('F Y') }}" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">1. Uang Fisik Brankas / Cash Opname (Rp)</label>
                    <input type="number" name="uang_fisik_brankas" id="inBrankas" class="form-control form-control-sm calc-rekon" value="0" min="0" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">2. Saldo Mutasi Rekening 0111241767 (Rp)</label>
                    <input type="number" name="saldo_rekening_bank" id="inBank" class="form-control form-control-sm calc-rekon" value="0" min="0" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">3. Saldo Settlement QRIS Yayasan (Rp)</label>
                    <input type="number" name="saldo_settlement_qris" id="inQris" class="form-control form-control-sm calc-rekon" value="0" min="0" required>
                </div>

                <div class="alert alert-light border small mb-3" id="boxPreviewRekon">
                    <div class="d-flex justify-content-between">
                        <span>Total Saldo Aktual:</span>
                        <strong id="txtAktual">Rp 0</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Saldo Sistem:</span>
                        <strong>Rp {{ number_format($saldoSistem, 0, ',', '.') }}</strong>
                    </div>
                    <hr class="my-1">
                    <div class="d-flex justify-content-between">
                        <span>Selisih (Variance):</span>
                        <strong id="txtSelisih" class="text-danger">Rp {{ number_format($saldoSistem, 0, ',', '.') }}</strong>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Catatan Auditor / Pengasuh</label>
                    <textarea name="catatan_auditor" class="form-control form-control-sm" rows="2" placeholder="Contoh: Saldo kas brankas dan rekening telah diperiksa dan sesuai."></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                    <i class="bi bi-check2-circle me-1"></i> Sahkan & Simpan Berita Acara Rekonsiliasi
                </button>
            </form>
        </div>
    </div>
    @endif

    <div class="col-12 {{ auth()->user()->isPengasuh() ? 'col-lg-7' : '' }}">
        <div class="card p-3 p-md-4 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-journal-check me-1 text-success"></i> Riwayat Berita Acara Rekonsiliasi Kas</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu & Periode</th>
                            <th>Saldo Sistem</th>
                            <th>Saldo Aktual</th>
                            <th>Selisih</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($riwayatRekonsiliasi as $rekon)
                            @php $nb = $rekon->nilai_baru ?? []; @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold small">{{ $nb['periode'] ?? '-' }}</div>
                                    <small class="text-muted">{{ $rekon->created_at?->format('d/m/Y H:i') }} • {{ $rekon->user->name ?? '-' }}</small>
                                </td>
                                <td class="small">Rp {{ number_format($nb['saldo_sistem'] ?? 0, 0, ',', '.') }}</td>
                                <td class="small">
                                    Rp {{ number_format($nb['total_saldo_aktual'] ?? 0, 0, ',', '.') }}
                                    <div class="text-muted" style="font-size:0.72rem;">
                                        Tunai: {{ number_format($nb['uang_fisik_brankas'] ?? 0, 0, ',', '.') }} |
                                        Bank: {{ number_format($nb['saldo_rekening_bank_0111241767'] ?? 0, 0, ',', '.') }} |
                                        QRIS: {{ number_format($nb['saldo_settlement_qris'] ?? 0, 0, ',', '.') }}
                                    </div>
                                </td>
                                <td class="small fw-bold {{ ($nb['selisih_variance'] ?? 0) == 0 ? 'text-success' : 'text-danger' }}">
                                    Rp {{ number_format($nb['selisih_variance'] ?? 0, 0, ',', '.') }}
                                </td>
                                <td>
                                    <span class="badge {{ ($nb['selisih_variance'] ?? 0) == 0 ? 'text-bg-success' : 'text-bg-danger' }}">
                                        {{ ($nb['selisih_variance'] ?? 0) == 0 ? 'AKURAT' : 'SELISIH' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4 small">
                                    Belum ada berita acara rekonsiliasi tutup buku.
                                    @if(!auth()->user()->isPengasuh())
                                        Pengesahan rekonsiliasi hanya dapat dilakukan melalui akun <strong>Pengasuh</strong>.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Tabel Immutable Audit Trail --}}
<div class="card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h6 class="fw-bold mb-0"><i class="bi bi-shield-lock me-1 text-success"></i> Jejak Audit Permanen (Immutable Audit Trail)</h6>
            <small class="text-muted">Seluruh rekaman bersifat append-only (tidak dapat diubah maupun dihapus oleh peran mana pun).</small>
        </div>
        <form method="GET" action="{{ route('audit.index') }}" class="d-flex flex-wrap gap-2">
            <select name="nama_tabel" class="form-select form-select-sm" style="width:160px;">
                <option value="">Semua Tabel</option>
                <option value="pembayaran_spp" {{ request('nama_tabel') === 'pembayaran_spp' ? 'selected' : '' }}>pembayaran_spp</option>
                <option value="kas_operasional" {{ request('nama_tabel') === 'kas_operasional' ? 'selected' : '' }}>kas_operasional</option>
            </select>
            <select name="aksi" class="form-select form-select-sm" style="width:180px;">
                <option value="">Semua Aksi</option>
                @foreach($daftarAksi as $aksiOpt)
                    <option value="{{ $aksiOpt }}" {{ request('aksi') === $aksiOpt ? 'selected' : '' }}>{{ $aksiOpt }}</option>
                @endforeach
            </select>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari alasan/aktor..." style="width:170px;">
            <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-funnel"></i> Filter</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Waktu</th>
                    <th>Aktor & IP</th>
                    <th>Aksi & Target</th>
                    <th>Keterangan / Alasan</th>
                    <th>Perubahan Data</th>
                </tr>
            </thead>
            <tbody>
                @forelse($auditLogs as $log)
                <tr>
                    <td class="text-nowrap small">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                    <td class="small">
                        <div class="fw-semibold">{{ $log->user->name ?? 'Publik / Wali Santri' }}</div>
                        <small class="text-muted font-monospace">{{ $log->ip_address ?? '-' }}</small>
                    </td>
                    <td class="text-nowrap">
                        @php
                            $aksiWarna = str_contains($log->aksi, 'VOID') || str_contains($log->aksi, 'REJECT')
                                ? 'danger'
                                : (str_contains($log->aksi, 'REKONSILIASI') ? 'primary' : 'success');
                        @endphp
                        <span class="badge text-bg-{{ $aksiWarna }}">{{ $log->aksi }}</span>
                        <div class="small text-muted font-monospace">{{ $log->nama_tabel }} #{{ $log->record_id }}</div>
                    </td>
                    <td class="small">{{ $log->alasan ?? '-' }}</td>
                    <td class="small">
                        @if($log->nilai_lama || $log->nilai_baru)
                            <button class="btn btn-outline-secondary btn-sm py-0 px-2" data-bs-toggle="modal" data-bs-target="#modalLog{{ $log->id }}">
                                Detail JSON
                            </button>

                            <div class="modal fade" id="modalLog{{ $log->id }}" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h6 class="modal-title fw-bold">Detail Audit #{{ $log->id }} — {{ $log->aksi }}</h6>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body row g-3">
                                            <div class="col-md-6">
                                                <div class="small fw-bold text-muted mb-1">Nilai Lama (Before)</div>
                                                <pre class="bg-light p-2 rounded border small mb-0">{{ json_encode($log->nilai_lama, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="small fw-bold text-muted mb-1">Nilai Baru (After)</div>
                                                <pre class="bg-light p-2 rounded border small mb-0">{{ json_encode($log->nilai_baru, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada rekaman jejak audit.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $auditLogs->links() }}</div>
</div>
@endsection

@push('scripts')
@if(auth()->user()->isPengasuh())
<script>
    (function () {
        const saldoSistem = {{ (int) $saldoSistem }};
        const inputs = document.querySelectorAll('.calc-rekon');
        const txtAktual = document.getElementById('txtAktual');
        const txtSelisih = document.getElementById('txtSelisih');

        function formatRp(n) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(n);
        }

        function hitung() {
            const brankas = parseInt(document.getElementById('inBrankas').value || 0, 10);
            const bank = parseInt(document.getElementById('inBank').value || 0, 10);
            const qris = parseInt(document.getElementById('inQris').value || 0, 10);
            const aktual = brankas + bank + qris;
            const selisih = Math.abs(saldoSistem - aktual);

            txtAktual.textContent = formatRp(aktual);
            txtSelisih.textContent = formatRp(selisih);
            txtSelisih.className = selisih === 0 ? 'text-success' : 'text-danger';
        }

        inputs.forEach(el => el.addEventListener('input', hitung));
        hitung();
    })();
</script>
@endif
@endpush    