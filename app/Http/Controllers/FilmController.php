<?php

namespace App\Http\Controllers;

use App\Models\Film;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FilmController extends Controller
{
    public function index(): View
    {
        $films = Film::withCount(['bioskops', 'rekaps'])->orderBy('judul_film')->paginate(10);

        return view('films.index', compact('films'));
    }

    public function create(): View
    {
        return view('films.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Film::create($this->validated($request));

        return redirect()->route('films.index')->with('success', 'Film berhasil ditambahkan.');
    }

    public function edit(Film $film): View
    {
        return view('films.edit', compact('film'));
    }

    public function update(Request $request, Film $film): RedirectResponse
    {
        $film->update($this->validated($request));

        return redirect()->route('films.index')->with('success', 'Film berhasil diperbarui.');
    }

    public function destroy(Film $film): RedirectResponse
    {
        $film->delete(); // rekap terkait ikut terhapus (cascade)

        return redirect()->route('films.index')->with('success', 'Film berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'judul_film' => ['required', 'string', 'max:255'],
        ]);
    }
}
