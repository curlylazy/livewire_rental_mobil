<?php

use App\Models\AppSettingModel;
use Flux\Flux;
use Livewire\Component;

new class extends Component
{
    public string $pageTitle = 'Pengaturan Sistem';

    public string $payment_mode = 'both';

    public string $dp_type = 'percentage';

    public int $dp_value = 30;

    public int $payment_hold_minutes = 60;

    public string $whatsapp_number = '6289652764880';

    public string $lepas_kunci_requirements_text = '';

    public string $terms_id = '';

    public string $terms_en = '';

    public function mount(): void
    {
        $this->payment_mode = (string) AppSettingModel::getVal('payment_mode', 'both');
        $this->dp_type = (string) AppSettingModel::getVal('dp_type', 'percentage');
        $this->dp_value = (int) AppSettingModel::getVal('dp_value', 30);
        $this->payment_hold_minutes = (int) AppSettingModel::getVal('payment_hold_minutes', 60);
        $this->whatsapp_number = (string) AppSettingModel::getVal('whatsapp_number', '6289652764880');
        $this->terms_id = (string) AppSettingModel::getVal('terms_id', '');
        $this->terms_en = (string) AppSettingModel::getVal('terms_en', '');

        $reqs = json_decode((string) AppSettingModel::getVal('lepas_kunci_requirements', '[]'), true);
        if (! is_array($reqs) || empty($reqs)) {
            $reqs = [
                'Wajib menunjukkan KTP asli & SIM A aktif saat serah terima kunci',
                'Bersedia difoto bersama unit saat serah terima',
            ];
        }
        $this->lepas_kunci_requirements_text = implode("\n", $reqs);
    }

    public function save(): void
    {
        $this->validate([
            'payment_mode' => 'required|in:both,dp_only,full_only',
            'dp_type' => 'required|in:percentage,fixed',
            'dp_value' => 'required|integer|min:1',
            'payment_hold_minutes' => 'required|integer|min:10|max:1440',
            'whatsapp_number' => 'required|string|max:25',
        ]);

        AppSettingModel::setVal('payment_mode', $this->payment_mode, 'payment');
        AppSettingModel::setVal('dp_type', $this->dp_type, 'payment');
        AppSettingModel::setVal('dp_value', $this->dp_value, 'payment');
        AppSettingModel::setVal('payment_hold_minutes', $this->payment_hold_minutes, 'booking');
        AppSettingModel::setVal('whatsapp_number', preg_replace('/\D+/', '', $this->whatsapp_number), 'general');

        $reqs = array_values(array_filter(array_map('trim', explode("\n", $this->lepas_kunci_requirements_text))));
        AppSettingModel::setVal('lepas_kunci_requirements', $reqs, 'booking');
        AppSettingModel::setVal('terms_id', $this->terms_id, 'legal');
        AppSettingModel::setVal('terms_en', $this->terms_en, 'legal');

        Flux::toast(heading: 'Berhasil', text: 'Pengaturan sistem disimpan.', variant: 'success');
    }

    public function render()
    {
        return $this->view()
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
        <flux:breadcrumbs.item>Pengaturan Sistem</flux:breadcrumbs.item>
    </flux:breadcrumbs>
    <flux:separator variant="subtle" class="mb-4" />

    <form wire:submit="save" class="max-w-2xl bg-white dark:bg-zinc-900 p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 space-y-5">
        <flux:heading size="lg">Kebijakan Pembayaran & Booking</flux:heading>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <flux:select wire:model="payment_mode" label="Mode Pembayaran di Web">
                <option value="both">Bisa Pilih DP atau Lunas</option>
                <option value="dp_only">Wajib DP Saja</option>
                <option value="full_only">Wajib Lunas 100%</option>
            </flux:select>

            <flux:select wire:model="dp_type" label="Tipe Perhitungan DP">
                <option value="percentage">Persentase (%)</option>
                <option value="fixed">Nominal Flat (Rp)</option>
            </flux:select>

            <flux:input type="number" wire:model="dp_value" label="Nilai DP (% atau Rp)" min="1" required />
            <flux:input type="number" wire:model="payment_hold_minutes" label="Durasi Hold Pembayaran (Menit)" min="10" max="1440" required />
        </div>

        <flux:separator variant="subtle" />

        <flux:input wire:model="whatsapp_number" label="Nomor WhatsApp Admin (format 628...)" required />

        <flux:textarea
            wire:model="lepas_kunci_requirements_text"
            label="Syarat Wajib Lepas Kunci (1 syarat per baris)"
            rows="4"
        />

        <flux:textarea
            wire:model="terms_id"
            label="Syarat & Ketentuan (Bahasa Indonesia)"
            rows="5"
        />

        <flux:textarea
            wire:model="terms_en"
            label="Terms & Conditions (English - Opsional)"
            rows="5"
        />

        <div class="pt-2">
            <flux:button type="submit" variant="primary">Simpan Pengaturan</flux:button>
        </div>
    </form>
</div>
