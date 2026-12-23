<?php

namespace App\Http\Controllers;

use App\Models\Bioskop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BioskopController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $wilayah = trim((string) $request->query('wilayah', ''));
        $jaringan = (string) $request->query('jaringan', '');
        $zonaWaktu = strtoupper(trim((string) $request->query('zona_waktu', '')));

        $bioskops = Bioskop::withCount('rekaps')
            ->when($q !== '', function ($query) use ($q) {
                $like = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q);
                $query->where(function ($sub) use ($like) {
                    $sub->where('nama_bioskop', 'like', "%{$like}%")
                        ->orWhere('wilayah', 'like', "%{$like}%")
                        ->orWhere('provinsi', 'like', "%{$like}%");
                });
            })
            ->when($wilayah !== '', fn ($query) => $query->where('wilayah', $wilayah))
            ->when(in_array($jaringan, Bioskop::JARINGAN, true), fn ($query) => $query->where('jaringan', $jaringan))
            ->when(in_array($zonaWaktu, Bioskop::ZONA_WAKTU, true), fn ($query) => $query->where('zona_waktu', $zonaWaktu))
            ->orderByRaw("CASE zona_waktu WHEN 'WIT' THEN 1 WHEN 'WITA' THEN 2 ELSE 3 END")
            ->orderBy('wilayah')
            ->orderBy('nama_bioskop')
            ->paginate(20)
            ->withQueryString();

        $zonaCounts = Bioskop::query()
            ->selectRaw('zona_waktu, COUNT(*) as total')
            ->groupBy('zona_waktu')
            ->pluck('total', 'zona_waktu');

        return view('bioskops.index', [
            'bioskops' => $bioskops,
            'wilayahList' => Bioskop::query()->distinct()->orderBy('wilayah')->pluck('wilayah'),
            'jaringanList' => Bioskop::JARINGAN,
            'jaringanLabels' => Bioskop::JARINGAN_LABELS,
            'zonaCounts' => $zonaCounts,
            'totalMaster' => Bioskop::count(),
            'filters' => [
                'q' => $q,
                'wilayah' => $wilayah,
                'jaringan' => $jaringan,
                'zona_waktu' => $zonaWaktu,
            ],
        ]);
    }

    public function create(): View
    {
        return view('bioskops.create', [
            'jaringanList' => Bioskop::JARINGAN,
            'jaringanLabels' => Bioskop::JARINGAN_LABELS,
            'zonaList' => Bioskop::ZONA_WAKTU,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Bioskop::create($this->validated($request));

        return redirect()->route('bioskops.index')->with('success', 'Lokasi bioskop berhasil ditambahkan ke direktori.');
    }

    public function edit(Bioskop $bioskop): View
    {
        return view('bioskops.edit', [
            'bioskop' => $bioskop,
            'jaringanList' => Bioskop::JARINGAN,
            'jaringanLabels' => Bioskop::JARINGAN_LABELS,
            'zonaList' => Bioskop::ZONA_WAKTU,
        ]);
    }

    public function update(Request $request, Bioskop $bioskop): RedirectResponse
    {
        $bioskop->update($this->validated($request));

        return redirect()->route('bioskops.index')->with('success', 'Data bioskop berhasil diperbarui.');
    }

    public function destroy(Bioskop $bioskop): RedirectResponse
    {
        $bioskop->delete();

        return redirect()->route('bioskops.index')->with('success', 'Data bioskop berhasil dihapus dari direktori.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'nama_bioskop' => ['required', 'string', 'max:255'],
            'wilayah' => ['required', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'zona_waktu' => ['nullable', Rule::in(Bioskop::ZONA_WAKTU)],
            'jaringan' => ['required', Rule::in(Bioskop::JARINGAN)],
            'kapasitas_default' => ['nullable', 'integer', 'min:1', 'max:2000'],
        ]);

        if (empty($data['zona_waktu'])) {
            $data['zona_waktu'] = Bioskop::inferZonaWaktu($data['provinsi'] ?? null, $data['wilayah']);
        }

        return $data;
    }
}
