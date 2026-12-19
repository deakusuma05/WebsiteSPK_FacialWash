@extends('layouts.admin')

@section('title', 'Data Narasumber AHP — Admin Cloudie Glow')
@section('heading', '6. Data Narasumber & Status Konfirmasi Data Akademik')

@section('content')
    <div class="space-y-6">
        <div class="p-4 rounded-2xl bg-[#EEF7FE] border border-[#C5E3FA] text-xs text-[#255075] leading-relaxed">
            <strong>Catatan Data:</strong> Data pribadi narasumber disamarkan menjadi kode <code>N1</code> dan <code>N2</code> untuk menjaga privasi. Status ini digunakan untuk mengonfirmasi kesiapan dataset akademik sebelum perhitungan AHP–SAW diterbitkan.
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @foreach ($respondents as $respondent)
                <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs space-y-4">
                    <div class="flex items-center justify-between border-b border-soft-border pb-3">
                        <div>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#FCE8F2] text-signature-pink">{{ $respondent->code }}</span>
                            <h2 class="font-editorial text-xl font-bold text-deep-plum mt-1">{{ $respondent->label }}</h2>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $respondent->isConfirmed() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $respondent->isConfirmed() ? 'Terkonfirmasi' : 'Perlu Konfirmasi' }}
                        </span>
                    </div>

                    <form action="{{ route('admin.respondents.update', $respondent) }}" method="POST" class="space-y-3 text-xs">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block font-bold mb-1">Label Anonim *</label>
                            <input type="text" name="label" value="{{ $respondent->label }}" required class="w-full px-3.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2]">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Ringkasan Profil</label>
                            <input type="text" name="profile_summary" value="{{ $respondent->profile_summary }}" class="w-full px-3.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2]">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Status Konfirmasi Data Akademik *</label>
                            <select name="confirmation_status" class="w-full px-3.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2]">
                                <option value="pending_reconfirmation" @selected($respondent->confirmation_status === 'pending_reconfirmation')>Perlu Konfirmasi</option>
                                <option value="confirmed" @selected($respondent->confirmation_status === 'confirmed')>Terkonfirmasi</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Catatan Konfirmasi (Opsional)</label>
                            <textarea name="confirmation_evidence_note" rows="2" placeholder="Contoh: Dataset N2 telah diperiksa untuk kebutuhan simulasi akademik..."
                                      class="w-full px-3.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2]">{{ $respondent->confirmation_evidence_note }}</textarea>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Catatan Metodologi</label>
                            <textarea name="notes" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2]">{{ $respondent->notes }}</textarea>
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-full bg-signature-pink text-white font-bold hover:bg-[#d9629b] transition">
                            <span data-submit-label>Simpan Status {{ $respondent->code }}</span>
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
@endsection
