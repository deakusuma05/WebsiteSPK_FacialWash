<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login Administrator — Cloudie Glow SPK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cloudie-hero flex items-center justify-center p-4">
    <div class="w-full max-w-md relative">
        <div class="absolute inset-0 translate-x-3 translate-y-3 rounded-[28px] bg-gradient-to-br from-[#C5E3FA] to-[#F8C8DC]" aria-hidden="true"></div>

        <div class="relative bg-white rounded-[28px] border-2 border-[#DECBE2] shadow-xl p-8 space-y-6">
            <div class="text-center space-y-2">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2">
                    <span class="font-editorial text-2xl font-bold text-deep-plum">
                        Cloudie <span class="text-signature-pink italic">Glow</span>
                    </span>
                </a>
                <p class="text-xs font-bold uppercase tracking-wider text-[#255075]">Portal Administrator SPK</p>
                <h1 class="font-editorial text-2xl font-bold text-deep-plum">Masuk ke Panel Admin</h1>
            </div>

            @if (session('status'))
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                    @foreach ($errors->all() as $err)
                        <p class="font-semibold">{{ $err }}</p>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('admin.login.submit') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-bold text-deep-plum mb-1.5">Email Administrator</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           placeholder="admin@cloudieglow.local"
                           class="w-full px-4 py-2.5 rounded-xl bg-[#FFF7FB] border border-[#DECBE2] text-sm focus:bg-white focus:border-signature-pink">
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-deep-plum mb-1.5">Kata Sandi</label>
                    <input id="password" type="password" name="password" required
                           placeholder="••••••••••••"
                           class="w-full px-4 py-2.5 rounded-xl bg-[#FFF7FB] border border-[#DECBE2] text-sm focus:bg-white focus:border-signature-pink">
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-berry-text cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-[#DECBE2] text-signature-pink">
                        <span>Ingat sesi saya</span>
                    </label>
                    <a href="{{ route('home') }}" class="font-semibold text-[#255075] hover:text-signature-pink">← Kembali ke Beranda</a>
                </div>

                <button type="submit"
                        onclick="this.disabled=true; this.textContent='Memverifikasi...'; this.form.submit();"
                        class="w-full py-3 rounded-full bg-signature-pink text-white text-sm font-bold hover:bg-[#d9629b] transition shadow-md">
                    Masuk Administrator
                </button>
            </form>
        </div>
    </div>
</body>
</html>
