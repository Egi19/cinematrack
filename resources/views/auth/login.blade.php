<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — CinemaTrack — Cinema Admission Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-[#0F172A] flex items-center justify-center p-4">
<div class="w-full max-w-md">
    <div class="text-center mb-7">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-indigo-700 text-white shadow-lg shadow-indigo-950/60 ring-1 ring-white/15 mb-4">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 4v16M17 4v16M3 8h4m10 0h4M3 12h18M3 16h4m10 0h4M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"/>
            </svg>
        </div>
        <h1 class="text-2xl font-extrabold tracking-tight text-white">CinemaTrack</h1>
        <p class="text-xs font-medium text-slate-400 mt-1">
            Sistem Pemantauan Penonton &bull; Cinema Admission Portal
        </p>
    </div>

    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200/80 p-7 sm:p-8">
        <div class="mb-6">
            <h2 class="text-lg font-bold text-slate-900">Masuk ke Portal Admission</h2>
            <p class="text-xs text-slate-500 mt-1">Gunakan akun operasional Anda untuk melanjutkan pemantauan.</p>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="username">Email / Username</label>
                <input id="username" name="username" value="{{ old('username') }}" required autofocus
                       placeholder="contoh: admin@cinematrack.id"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#4F46E5] focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 @error('username') border-rose-500 @enderror">
                @error('username')<p class="text-rose-600 text-xs font-medium mt-1.5">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="password">Password</label>
                <input id="password" type="password" name="password" required
                       placeholder="Masukkan password"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#4F46E5] focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                @error('password')<p class="text-rose-600 text-xs font-medium mt-1.5">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 text-xs font-medium text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#4F46E5] focus:ring-[#4F46E5]">
                <span>Tetap masuk pada perangkat ini</span>
            </label>
            <button type="submit"
                    class="w-full rounded-xl bg-[#4F46E5] hover:bg-indigo-700 text-white text-sm font-semibold py-2.5 shadow-sm shadow-indigo-600/25 transition">
                Masuk ke CinemaTrack
            </button>
        </form>
    </div>
</div>
</body>
</html>
