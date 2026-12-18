<section id="sensitivitas" style="scroll-margin-top: 8rem" class="cloudie-frame rounded-[28px] p-6 sm:p-9 space-y-6 text-sm text-deep-plum">
    <h2 class="font-editorial text-2xl sm:text-3xl font-bold">Analisis Sensitivitas</h2>
    @if (!$analysis)
        <p>Data SAW untuk sesi ini belum tersedia. Pilih skenario SAW lain untuk mencoba simulasi.</p>
    @else
        @php
            $all = $analysis['all'];
            $percentages = $analysis['percentages'];
            $target = $analysis['target'];
            $change = $analysis['change'];
            $signed = fn ($value) => ($value > 0 ? '+' : '') . $value . '%';
        @endphp
        <p class="text-berry-text">
            {{ $activeSawSession->name }} · {{ $analysis['version'] }} · {{ count($rankings) }} produk
        </p>
        <nav class="flex flex-wrap gap-2" aria-label="Mode analisis sensitivitas">
            @foreach (['single' => 'Satu Kriteria', 'all' => 'Semua Kriteria'] as $mode => $label)
                <a href="{{ route('saw.calculations', ['scenario' => $selectedScenario, 'mode' => $mode]) }}#sensitivitas"
                   aria-current="{{ $all === ($mode === 'all') ? 'page' : 'false' }}"
                   class="px-4 py-2 rounded-full font-bold border {{ $all === ($mode === 'all') ? 'bg-signature-pink text-white border-signature-pink' : 'bg-white border-soft-border text-deep-plum' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <form @if ($all) x-data="{
            values: @js($percentages),
            get total() { return Object.values(this.values).reduce((sum, v) => sum + Math.round(Number(v) * 100), 0) },
            get valid() { return this.total === 10000 && Object.values(this.values).every(v => /^\d{1,3}(?:[.]\d{1,2})?$/.test(v) && Number(v) <= 100) },
            format(n) { return (n / 100).toLocaleString('id-ID', { minimumFractionDigits: 2 }) + '%' }
        }" @endif action="{{ route('saw.calculations') }}#sensitivitas" method="get" class="space-y-4 bg-[#FFF7FB] rounded-2xl p-5">
            <input type="hidden" name="scenario" value="{{ $selectedScenario }}">
            @if ($all)
                <input type="hidden" name="mode" value="all">
                <p>Atur bobot baru setiap kriteria hingga totalnya 100%. Bobot awal AHP dan rasio konsistensi tetap. Pembulatan dua desimal pada isian awal disesuaikan pada bobot terbesar.</p>
                @foreach ($analysis['criteria'] as $code => $criterion)
                    <div class="flex flex-wrap items-center gap-4 border-b border-soft-border pb-4">
                        <label for="weight-{{ $code }}" class="w-full md:w-1/3">
                            <strong>{{ $code }} ? {{ $criterion['name'] }}</strong>
                            <span class="block text-xs text-berry-text">Bobot AHP {{ number_format($analysis['weights'][$code] * 100, 4, ',', '.') }}%</span>
                        </label>
                        <input type="range" min="0" max="100" step="0.01" aria-label="Geser bobot {{ $criterion['name'] }}"
                            class="flex-1 accent-signature-pink" x-model="values[@js($code)]" value="{{ $percentages[$code] }}">
                        <div class="flex items-center gap-2">
                            <input type="number" required min="0" max="100" step="0.01" id="weight-{{ $code }}"
                                name="weights[{{ $code }}]" value="{{ $percentages[$code] }}" x-model="values[@js($code)]"
                                class="w-24 rounded-xl border border-soft-border bg-white p-3 text-right font-bold">%
                        </div>
                    </div>
                @endforeach
                <p aria-live="polite" class="font-bold" :class="valid ? 'text-emerald-700' : 'text-rose-700'">
                    Total bobot <span x-text="format(total)"></span>
                    <span x-text="valid ? '?' : total === 10000 ? 'Periksa isian bobot' : (total > 10000 ? ' ? Kelebihan ' : ' ? Kekurangan ') + format(Math.abs(total - 10000))"></span>
                </p>
            @else
            <div class="grid md:grid-cols-2 gap-7">
                <label class="font-bold">Kriteria
                    <select name="criterion" class="block w-full mt-2 rounded-xl bg-white p-3 border border-soft-border">
                        @foreach ($analysis['criteria'] as $code => $criterion)
                            <option value="{{ $code }}" @selected($target === $code)>{{ $code }} · {{ $criterion['name'] }}</option>
                        @endforeach
                    </select>
                </label>
                <div>
                    <label for="change" class="font-bold">Perubahan relatif</label>
                    <output for="change" class="float-right font-bold text-signature-pink" id="change-label">{{ $signed($change) }}</output>
                    <input class="block w-full mt-3 accent-signature-pink" type="range" id="change" name="change" min="-20" max="20" value="{{ $change }}"
                        oninput="document.getElementById('change-label').textContent = (this.value > 0 ? '+' : '') + this.value + '%'">
                    <div class="flex justify-between text-xs"><span>−20%</span><span>0%</span><span>+20%</span></div>
                </div>
            </div>
            <p class="text-berry-text">Kenaikan 10% mengubah bobot 20% menjadi 22%. Bobot lain disesuaikan secara proporsional agar total tetap 100%. Hanya skor dan peringkat SAW yang dihitung ulang. Bobot asli AHP dan rasio konsistensi (CR) tetap.</p>
            @endif
            @if ($analysis['error'])
                <p role="alert">{{ $analysis['error'] }}</p>
            @endif
            <button @if ($all) :disabled="!valid" :style="valid ? '' : 'opacity:0.5;cursor:not-allowed'" @endif class="bg-signature-pink text-white font-bold px-4 py-3 rounded-full">Jalankan simulasi</button>
            <a class="px-4 font-bold" href="{{ route('saw.calculations', ['scenario' => $selectedScenario, 'mode' => $all ? 'all' : 'single']) }}#sensitivitas">Reset</a>
        </form>
    @endif
</section>
