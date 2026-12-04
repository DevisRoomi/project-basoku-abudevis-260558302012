<?php

namespace App\Livewire;

use App\Models\Material;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Component;

class MaterialCatalog extends Component
{
    /** Apakah papan harga disematkan di Beranda (menjaga CTA tetap mengarah ke #racikan-saya saat filter Livewire) */
    #[Locked]
    public bool $embedded = false;

    /** Filter pencarian nama bahan */
    public string $search = '';

    /** Filter kategori bahan aktif ('all', 'daging', 'tepung', 'bumbu', 'pelengkap') */
    public string $activeCategory = 'all';

    public function resetFilters(): void
    {
        $this->search = '';
        $this->activeCategory = 'all';
    }

    public function render()
    {
        try {
            $availableMaterials = Material::cachedAll()
                ->where('is_available', true)
                ->values();

            $filtered = $availableMaterials;
            $trimmedSearch = trim($this->search);

            if ($trimmedSearch !== '') {
                $needle = mb_strtolower($trimmedSearch);
                $filtered = $filtered->filter(
                    fn (Material $material) => str_contains(mb_strtolower((string) $material->name), $needle)
                );
            }

            if ($this->activeCategory !== 'all') {
                if ($this->activeCategory === 'pelengkap') {
                    $filtered = $filtered->filter(
                        fn (Material $material) => in_array(strtolower((string) $material->category), ['pengikat', 'tambahan', 'penyedap'], true)
                    );
                } else {
                    $filtered = $filtered->filter(
                        fn (Material $material) => strtolower((string) $material->category) === strtolower($this->activeCategory)
                    );
                }
            }

            $categoryOrder = [
                'daging' => 1,
                'tepung' => 2,
                'bumbu' => 3,
                'pelengkap' => 4,
            ];

            $groupedMaterials = $filtered
                ->groupBy(fn (Material $material) => in_array(strtolower((string) $material->category), ['pengikat', 'tambahan', 'penyedap'], true)
                    ? 'pelengkap'
                    : strtolower((string) $material->category))
                ->sortBy(fn ($items, string $cat) => $categoryOrder[$cat] ?? 99);
        } catch (\Throwable $e) {
            Log::error('MaterialCatalog::render gagal memuat daftar bahan baku.', [
                'error' => $e->getMessage(),
            ]);
            $groupedMaterials = collect();
        }

        return view('livewire.material-catalog', [
            'groupedMaterials' => $groupedMaterials,
        ]);
    }
}
