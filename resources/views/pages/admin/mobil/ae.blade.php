<?php

use App\Models\MobilModel;
use App\Models\MobilTarifModel;
use App\Models\MobilUnitModel;
use Flux\Flux;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $pageTitle = 'Tambah Master Mobil';

    public bool $isEdit = false;

    public string $id = '';

    // Master Mobil fields
    public string $kode_mobil = '';

    public string $tipe_mobil = 'MPV';

    public string $merk = '';

    public string $nama_mobil = '';

    public int $kapasitas_penumpang = 7;

    public string $transmisi = 'AT';

    public string $bahan_bakar = 'Bensin';

    public string $fasilitas_text = 'AC Dingin, Audio Bluetooth, Charger';

    public string $deskripsi_id = '';

    public string $deskripsi_en = '';

    public bool $is_active = true;

    public $gambar_utama_upload;

    public ?string $gambar_utama_existing = null;

    // Unit Fisik form
    public ?string $editing_unit_id = null;

    public string $unit_plat_nomor = '';

    public string $unit_warna = '';

    public ?int $unit_tahun = null;

    public string $unit_status = 'ready';

    public string $unit_catatan = '';

    // Variasi Tarif form
    public ?string $editing_tarif_id = null;

    public string $tarif_nama_paket = '';

    public string $tarif_jenis_layanan = 'lepas_kunci';

    public int $tarif_durasi_jam = 24;

    public int $tarif_harga_per_hari = 0;

    public int $tarif_overtime_per_jam = 0;

    public string $tarif_include_text = '';

    public string $tarif_exclude_text = '';

    public function mount(?string $id = null): void
    {
        if (! empty($id)) {
            $this->isEdit = true;
            $this->pageTitle = 'Edit Master Mobil';
            $this->id = $id;
            $mobil = MobilModel::findOrFail($id);
            $this->kode_mobil = $mobil->kode_mobil;
            $this->tipe_mobil = $mobil->tipe_mobil;
            $this->merk = $mobil->merk;
            $this->nama_mobil = $mobil->nama_mobil;
            $this->kapasitas_penumpang = (int) $mobil->kapasitas_penumpang;
            $this->transmisi = $mobil->transmisi;
            $this->bahan_bakar = $mobil->bahan_bakar;
            $this->fasilitas_text = implode(', ', $mobil->fasilitas ?? []);
            $this->deskripsi_id = (string) ($mobil->deskripsi_id ?? '');
            $this->deskripsi_en = (string) ($mobil->deskripsi_en ?? '');
            $this->is_active = (bool) $mobil->is_active;
            $this->gambar_utama_existing = $mobil->gambar_utama;
        } else {
            $this->kode_mobil = 'MBL-'.strtoupper(Str::random(5));
            $this->unit_tahun = (int) date('Y');
        }
    }

    public function save(): void
    {
        $this->validate([
            'kode_mobil' => 'required|string|max:50',
            'tipe_mobil' => 'required|string|max:50',
            'merk' => 'required|string|max:80',
            'nama_mobil' => 'required|string|max:120',
            'kapasitas_penumpang' => 'required|integer|min:1|max:50',
            'transmisi' => 'required|in:AT,MT',
            'bahan_bakar' => 'required|string|max:40',
        ]);

        try {
            $gambarPath = $this->gambar_utama_existing;
            if ($this->gambar_utama_upload) {
                $gambarPath = $this->gambar_utama_upload->store('mobils', 'public');
            }

            $fasilitas = array_values(array_filter(array_map('trim', explode(',', $this->fasilitas_text))));
            $slug = Str::slug($this->merk.'-'.$this->nama_mobil.'-'.$this->kode_mobil);

            $payload = [
                'kode_mobil' => $this->kode_mobil,
                'slug' => $slug,
                'tipe_mobil' => $this->tipe_mobil,
                'merk' => $this->merk,
                'nama_mobil' => $this->nama_mobil,
                'kapasitas_penumpang' => $this->kapasitas_penumpang,
                'transmisi' => $this->transmisi,
                'bahan_bakar' => $this->bahan_bakar,
                'gambar_utama' => $gambarPath,
                'fasilitas' => $fasilitas,
                'deskripsi_id' => $this->deskripsi_id ?: null,
                'deskripsi_en' => $this->deskripsi_en ?: null,
                'is_active' => $this->is_active,
            ];

            if ($this->isEdit) {
                MobilModel::where('id', $this->id)->update($payload);
                Flux::toast(heading: 'Berhasil', text: 'Data Master Mobil diperbarui.', variant: 'success');
            } else {
                $created = MobilModel::create($payload);

                if (trim($this->unit_plat_nomor) !== '') {
                    MobilUnitModel::create([
                        'mobil_id' => $created->id,
                        'plat_nomor' => strtoupper(trim($this->unit_plat_nomor)),
                        'warna' => $this->unit_warna ?: null,
                        'tahun' => $this->unit_tahun ?: null,
                        'status' => $this->unit_status ?: 'ready',
                        'catatan' => $this->unit_catatan ?: null,
                    ]);
                }

                if (trim($this->tarif_nama_paket) !== '') {
                    $isDriver = in_array($this->tarif_jenis_layanan, ['dengan_sopir', 'all_in'], true);
                    $isFuel = $this->tarif_jenis_layanan === 'all_in';

                    MobilTarifModel::create([
                        'mobil_id' => $created->id,
                        'nama_paket' => trim($this->tarif_nama_paket),
                        'jenis_layanan' => $this->tarif_jenis_layanan,
                        'durasi_jam' => $this->tarif_durasi_jam,
                        'harga_per_hari' => $this->tarif_harga_per_hari,
                        'biaya_overtime_per_jam' => $this->tarif_overtime_per_jam,
                        'is_driver' => $isDriver,
                        'is_fuel' => $isFuel,
                        'include_items' => array_values(array_filter(array_map('trim', explode(',', $this->tarif_include_text)))),
                        'exclude_items' => array_values(array_filter(array_map('trim', explode(',', $this->tarif_exclude_text)))),
                        'is_active' => true,
                    ]);
                }

                Flux::toast(heading: 'Berhasil', text: 'Master Mobil beserta unit & tarif awal berhasil ditambahkan.', variant: 'success');
                $this->redirect('/admin/mobil/edit/'.$created->id, navigate: true);
            }
        } catch (\Exception $e) {
            Flux::toast(heading: 'Kesalahan', text: $e->getMessage(), variant: 'danger');
        }
    }

    public function editUnit(string $unitId): void
    {
        $unit = MobilUnitModel::where('id', $unitId)->where('mobil_id', $this->id)->firstOrFail();
        $this->editing_unit_id = $unit->id;
        $this->unit_plat_nomor = $unit->plat_nomor;
        $this->unit_warna = (string) ($unit->warna ?? '');
        $this->unit_tahun = $unit->tahun;
        $this->unit_status = $unit->status;
        $this->unit_catatan = (string) ($unit->catatan ?? '');
    }

    public function cancelEditUnit(): void
    {
        $this->reset(['editing_unit_id', 'unit_plat_nomor', 'unit_warna', 'unit_catatan']);
        $this->unit_status = 'ready';
    }

    public function addUnit(): void
    {
        if (! $this->isEdit) {
            return;
        }

        $uniqueRule = $this->editing_unit_id
            ? 'unique:mobil_units,plat_nomor,'.$this->editing_unit_id.',id'
            : 'unique:mobil_units,plat_nomor';

        $this->validate([
            'unit_plat_nomor' => 'required|string|max:25|'.$uniqueRule,
            'unit_status' => 'required|in:ready,maintenance,nonaktif',
        ]);

        $payload = [
            'plat_nomor' => strtoupper(trim($this->unit_plat_nomor)),
            'warna' => $this->unit_warna ?: null,
            'tahun' => $this->unit_tahun ?: null,
            'status' => $this->unit_status,
            'catatan' => $this->unit_catatan ?: null,
        ];

        if ($this->editing_unit_id) {
            MobilUnitModel::where('id', $this->editing_unit_id)->where('mobil_id', $this->id)->update($payload);
            Flux::toast(heading: 'Berhasil', text: 'Unit fisik diperbarui.', variant: 'success');
        } else {
            MobilUnitModel::create(array_merge($payload, ['mobil_id' => $this->id]));
            Flux::toast(heading: 'Berhasil', text: 'Unit fisik ditambahkan.', variant: 'success');
        }

        $this->cancelEditUnit();
    }

    public function updateUnitStatus(string $unitId, string $status): void
    {
        MobilUnitModel::where('id', $unitId)->where('mobil_id', $this->id)->update(['status' => $status]);
        Flux::toast(heading: 'Berhasil', text: 'Status unit diperbarui.', variant: 'success');
    }

    public function deleteUnit(string $unitId): void
    {
        MobilUnitModel::where('id', $unitId)->where('mobil_id', $this->id)->delete();
        Flux::toast(heading: 'Berhasil', text: 'Unit fisik dihapus.', variant: 'success');
    }

    public function editTarif(string $tarifId): void
    {
        $tarif = MobilTarifModel::where('id', $tarifId)->where('mobil_id', $this->id)->firstOrFail();
        $this->editing_tarif_id = $tarif->id;
        $this->tarif_nama_paket = $tarif->nama_paket;
        $this->tarif_jenis_layanan = $tarif->jenis_layanan;
        $this->tarif_durasi_jam = (int) $tarif->durasi_jam;
        $this->tarif_harga_per_hari = (int) $tarif->harga_per_hari;
        $this->tarif_overtime_per_jam = (int) $tarif->biaya_overtime_per_jam;
        $this->tarif_include_text = implode(', ', $tarif->include_items ?? []);
        $this->tarif_exclude_text = implode(', ', $tarif->exclude_items ?? []);
    }

    public function cancelEditTarif(): void
    {
        $this->reset(['editing_tarif_id', 'tarif_nama_paket', 'tarif_harga_per_hari', 'tarif_overtime_per_jam', 'tarif_include_text', 'tarif_exclude_text']);
        $this->tarif_jenis_layanan = 'lepas_kunci';
        $this->tarif_durasi_jam = 24;
    }

    public function addTarif(): void
    {
        if (! $this->isEdit) {
            return;
        }

        $this->validate([
            'tarif_nama_paket' => 'required|string|max:120',
            'tarif_jenis_layanan' => 'required|in:lepas_kunci,dengan_sopir,all_in',
            'tarif_durasi_jam' => 'required|integer|min:1|max:24',
            'tarif_harga_per_hari' => 'required|integer|min:0',
            'tarif_overtime_per_jam' => 'required|integer|min:0',
        ]);

        $isDriver = in_array($this->tarif_jenis_layanan, ['dengan_sopir', 'all_in'], true);
        $isFuel = $this->tarif_jenis_layanan === 'all_in';

        $payload = [
            'nama_paket' => $this->tarif_nama_paket,
            'jenis_layanan' => $this->tarif_jenis_layanan,
            'durasi_jam' => $this->tarif_durasi_jam,
            'harga_per_hari' => $this->tarif_harga_per_hari,
            'biaya_overtime_per_jam' => $this->tarif_overtime_per_jam,
            'is_driver' => $isDriver,
            'is_fuel' => $isFuel,
            'include_items' => array_values(array_filter(array_map('trim', explode(',', $this->tarif_include_text)))),
            'exclude_items' => array_values(array_filter(array_map('trim', explode(',', $this->tarif_exclude_text)))),
            'is_active' => true,
        ];

        if ($this->editing_tarif_id) {
            MobilTarifModel::where('id', $this->editing_tarif_id)->where('mobil_id', $this->id)->update($payload);
            Flux::toast(heading: 'Berhasil', text: 'Variasi tarif diperbarui.', variant: 'success');
        } else {
            MobilTarifModel::create(array_merge($payload, ['mobil_id' => $this->id]));
            Flux::toast(heading: 'Berhasil', text: 'Variasi tarif ditambahkan.', variant: 'success');
        }

        $this->cancelEditTarif();
    }

    public function deleteTarif(string $tarifId): void
    {
        MobilTarifModel::where('id', $tarifId)->where('mobil_id', $this->id)->delete();
        Flux::toast(heading: 'Berhasil', text: 'Variasi tarif dihapus.', variant: 'success');
    }

    public function render()
    {
        $units = $this->isEdit ? MobilUnitModel::where('mobil_id', $this->id)->orderBy('plat_nomor')->get() : collect();
        $tarifs = $this->isEdit ? MobilTarifModel::where('mobil_id', $this->id)->orderBy('harga_per_hari')->get() : collect();

        return $this->view([
            'units' => $units,
            'tarifs' => $tarifs,
        ])
            ->layout('layouts.admin')
            ->title("{$this->pageTitle} | ".config('app.webname'));
    }
};

?>

<div>
    <x-partials.loader />

    <flux:heading size="xl" level="1">{{ $pageTitle }}</flux:heading>
    <flux:breadcrumbs class="mt-2 mb-2">
        <flux:breadcrumbs.item href="/admin/dashboard" wire:navigate>Dashboard</flux:breadcrumbs.item>
        <flux:breadcrumbs.item href="/admin/mobil" wire:navigate>Master Mobil</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ $isEdit ? 'Edit' : 'Tambah' }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>
    <flux:separator variant="subtle" class="mb-4" />

    <form wire:submit="save" class="bg-white dark:bg-zinc-900 p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 space-y-4 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <flux:input wire:model="kode_mobil" label="Kode Mobil" required />
            <flux:input wire:model="merk" label="Merk (mis. Toyota)" required />
            <flux:input wire:model="nama_mobil" label="Nama Mobil (mis. Innova Zenix)" required />
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <flux:select wire:model="tipe_mobil" label="Tipe Mobil">
                <option value="MPV">MPV</option>
                <option value="SUV">SUV</option>
                <option value="City Car">City Car</option>
                <option value="Luxury">Luxury</option>
                <option value="Minibus">Minibus (HiAce/Elf)</option>
            </flux:select>
            <flux:input type="number" wire:model="kapasitas_penumpang" label="Kapasitas Penumpang" min="1" max="50" required />
            <flux:select wire:model="transmisi" label="Transmisi">
                <option value="AT">Automatic (AT)</option>
                <option value="MT">Manual (MT)</option>
            </flux:select>
            <flux:input wire:model="bahan_bakar" label="Bahan Bakar" required />
        </div>

        <flux:input wire:model="fasilitas_text" label="Fasilitas (pisahkan dengan koma)" placeholder="AC Dingin, Bluetooth, Charger" />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <flux:textarea wire:model="deskripsi_id" label="Deskripsi (Indonesia)" rows="3" />
            <flux:textarea wire:model="deskripsi_en" label="Description (English)" rows="3" />
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
            <flux:input type="file" wire:model="gambar_utama_upload" label="Foto Utama Mobil" accept="image/*" />
            <flux:checkbox wire:model="is_active" label="Tampilkan di Katalog Website" />
        </div>

        @if (! $isEdit)
            <flux:separator variant="subtle" />

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-2">
                <div class="space-y-3 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4">
                    <flux:heading size="md">Unit Fisik Awal (Opsional)</flux:heading>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <flux:input wire:model="unit_plat_nomor" label="Plat Nomor" placeholder="DK 1234 AB" />
                        <flux:input wire:model="unit_warna" label="Warna" placeholder="Hitam" />
                        <flux:input type="number" wire:model="unit_tahun" label="Tahun" placeholder="2024" />
                        <flux:select wire:model="unit_status" label="Status">
                            <option value="ready">Ready</option>
                            <option value="maintenance">Maintenance</option>
                            <option value="nonaktif">Nonaktif</option>
                        </flux:select>
                    </div>
                </div>

                <div class="space-y-3 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4">
                    <flux:heading size="md">Variasi Tarif Awal (Opsional)</flux:heading>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <flux:input wire:model="tarif_nama_paket" label="Nama Paket" placeholder="Lepas Kunci 24 Jam" />
                        <flux:select wire:model="tarif_jenis_layanan" label="Jenis Layanan">
                            <option value="lepas_kunci">Lepas Kunci</option>
                            <option value="dengan_sopir">Dengan Sopir</option>
                            <option value="all_in">All-in (Sopir + BBM)</option>
                        </flux:select>
                        <flux:input type="number" wire:model="tarif_durasi_jam" label="Durasi (Jam/Hari)" min="1" max="24" />
                        <flux:input type="number" wire:model="tarif_harga_per_hari" label="Harga / Hari (Rp)" min="0" />
                        <flux:input type="number" wire:model="tarif_overtime_per_jam" label="Overtime / Jam (Rp)" min="0" />
                    </div>
                    <flux:input wire:model="tarif_include_text" label="Include (pisah koma)" placeholder="Asuransi, Unit Bersih" />
                    <flux:input wire:model="tarif_exclude_text" label="Exclude (pisah koma)" placeholder="BBM, Tol, Parkir" />
                </div>
            </div>
        @endif

        <div class="flex items-center gap-2 pt-2">
            <flux:button type="submit" variant="primary">Simpan Master Mobil</flux:button>
            <flux:button href="/admin/mobil" variant="ghost" wire:navigate>Kembali</flux:button>
        </div>
    </form>

    @if ($isEdit)
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Unit Fisik (Plat Nomor) --}}
            <div class="bg-white dark:bg-zinc-900 p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 space-y-4">
                <flux:heading size="lg">Unit Fisik (Plat Nomor)</flux:heading>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <flux:input wire:model="unit_plat_nomor" label="Plat Nomor" placeholder="DK 1234 AB" />
                    <flux:input wire:model="unit_warna" label="Warna" placeholder="Hitam" />
                    <flux:input type="number" wire:model="unit_tahun" label="Tahun" placeholder="2024" />
                    <flux:select wire:model="unit_status" label="Status">
                        <option value="ready">Ready</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="nonaktif">Nonaktif</option>
                    </flux:select>
                </div>
                <div class="flex items-center gap-2">
                    <flux:button wire:click="addUnit" variant="primary" size="sm" icon="{{ $editing_unit_id ? 'check' : 'plus' }}">
                        {{ $editing_unit_id ? 'Simpan Perubahan Unit' : 'Tambah Unit' }}
                    </flux:button>
                    @if ($editing_unit_id)
                        <flux:button wire:click="cancelEditUnit" variant="ghost" size="sm">Batal</flux:button>
                    @endif
                </div>

                <div class="divide-y divide-zinc-200 dark:divide-zinc-700 pt-2">
                    @forelse ($units as $unit)
                        <div class="py-2.5 flex items-center justify-between gap-2 text-sm">
                            <div>
                                <span class="font-mono font-semibold">{{ $unit->plat_nomor }}</span>
                                <span class="text-xs text-zinc-500 ml-2">Warna: {{ $unit->warna ?: '-' }} • Tahun: {{ $unit->tahun ?: '-' }}</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <select
                                    class="text-xs rounded border border-zinc-300 dark:border-zinc-600 bg-transparent px-2 py-1"
                                    wire:change="updateUnitStatus('{{ $unit->id }}', $event.target.value)"
                                >
                                    <option value="ready" @selected($unit->status === 'ready')>Ready</option>
                                    <option value="maintenance" @selected($unit->status === 'maintenance')>Maintenance</option>
                                    <option value="nonaktif" @selected($unit->status === 'nonaktif')>Nonaktif</option>
                                </select>
                                <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="editUnit('{{ $unit->id }}')" />
                                <flux:button size="xs" variant="ghost" icon="trash" class="text-red-600" wire:click="deleteUnit('{{ $unit->id }}')" wire:confirm="Hapus unit {{ $unit->plat_nomor }}?" />
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-zinc-500 py-2">Belum ada unit fisik terdaftar.</p>
                    @endforelse
                </div>
            </div>

            {{-- Variasi Tarif --}}
            <div class="bg-white dark:bg-zinc-900 p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 space-y-4">
                <flux:heading size="lg">Variasi Tarif</flux:heading>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <flux:input wire:model="tarif_nama_paket" label="Nama Paket" placeholder="Lepas Kunci 24 Jam" />
                    <flux:select wire:model="tarif_jenis_layanan" label="Jenis Layanan">
                        <option value="lepas_kunci">Lepas Kunci</option>
                        <option value="dengan_sopir">Dengan Sopir</option>
                        <option value="all_in">All-in (Sopir + BBM)</option>
                    </flux:select>
                    <flux:input type="number" wire:model="tarif_durasi_jam" label="Durasi (Jam/Hari)" min="1" max="24" />
                    <flux:input type="number" wire:model="tarif_harga_per_hari" label="Harga / Hari (Rp)" min="0" />
                    <flux:input type="number" wire:model="tarif_overtime_per_jam" label="Overtime / Jam (Rp)" min="0" />
                </div>
                <flux:input wire:model="tarif_include_text" label="Include (pisah koma)" placeholder="Asuransi, Unit Bersih" />
                <flux:input wire:model="tarif_exclude_text" label="Exclude (pisah koma)" placeholder="BBM, Tol, Parkir" />
                <div class="flex items-center gap-2">
                    <flux:button wire:click="addTarif" variant="primary" size="sm" icon="{{ $editing_tarif_id ? 'check' : 'plus' }}">
                        {{ $editing_tarif_id ? 'Simpan Perubahan Tarif' : 'Tambah Tarif' }}
                    </flux:button>
                    @if ($editing_tarif_id)
                        <flux:button wire:click="cancelEditTarif" variant="ghost" size="sm">Batal</flux:button>
                    @endif
                </div>

                <div class="divide-y divide-zinc-200 dark:divide-zinc-700 pt-2">
                    @forelse ($tarifs as $tarif)
                        <div class="py-2.5 flex items-center justify-between gap-2 text-sm">
                            <div>
                                <div class="font-semibold">{{ $tarif->nama_paket }}</div>
                                <div class="text-xs text-zinc-500">
                                    Rp {{ number_format($tarif->harga_per_hari, 0, ',', '.') }}/hari • {{ $tarif->durasi_jam }} jam • OT: {{ $tarif->biaya_overtime_per_jam > 0 ? 'Rp ' . number_format($tarif->biaya_overtime_per_jam, 0, ',', '.') . '/jam' : '-' }}
                                </div>
                                <div class="text-[11px] text-zinc-500">
                                    Include: {{ ! empty($tarif->include_items) ? implode(', ', $tarif->include_items) : '-' }} |
                                    Exclude: {{ ! empty($tarif->exclude_items) ? implode(', ', $tarif->exclude_items) : '-' }}
                                </div>
                            </div>
                            <div class="flex items-center gap-1">
                                <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="editTarif('{{ $tarif->id }}')" />
                                <flux:button size="xs" variant="ghost" icon="trash" class="text-red-600" wire:click="deleteTarif('{{ $tarif->id }}')" wire:confirm="Hapus tarif {{ $tarif->nama_paket }}?" />
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-zinc-500 py-2">Belum ada variasi tarif.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
