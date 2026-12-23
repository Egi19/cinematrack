<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Akses Ditolak — CinemaTrack — Cinema Admission Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
    </style>
</head>
<body class="bg-[#F8FAFC] min-h-screen flex items-center justify-center p-4">
<div class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xl p-8 max-w-md w-full text-center">
    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 mb-4">
        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
        </svg>
    </div>
    <p class="text-xs font-extrabold uppercase tracking-widest text-rose-600">Error 403 • Forbidden</p>
    <h1 class="text-xl font-bold text-slate-900 mt-1">Akses Tidak Diizinkan</h1>
    <p class="text-sm text-slate-600 mt-2">
        {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka atau mengubah halaman ini.' }}
    </p>

    @auth
        @php
            $u = auth()->user();
        @endphp
        <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600">
            Login aktif: <strong class="text-slate-900">{{ $u->name }}</strong>
            <span class="ml-1 inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-bold {{ $u->isAdmin() ? 'bg-indigo-100 text-indigo-700' : 'bg-amber-100 text-amber-800' }}">
                {{ $u->role_label }}
            </span>
        </div>
        <div class="mt-6 flex items-center justify-center gap-2.5">
            <a href="{{ $u->isManajemen() ? route('dashboard') : route('rekaps.create') }}"
               class="rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white transition">
                Kembali ke Beranda
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700 transition">
                    Ganti Akun
                </button>
            </form>
        </div>
    @else
        <div class="mt-6">
            <a href="{{ route('login') }}"
               class="inline-block rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-5 py-2.5 text-sm font-semibold text-white transition">
                Masuk ke CinemaTrack
            </a>
        </div>
    @endauth
</div>
</body>
</html>
