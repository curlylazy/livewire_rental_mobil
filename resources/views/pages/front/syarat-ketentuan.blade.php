<?php

use App\Lib\MetaTag;
use App\Models\AppSettingModel;
use Livewire\Component;

new class extends Component {
    public function render()
    {
        $meta = new MetaTag;
        $meta->title = __('Syarat & Ketentuan - Bli Catra Transport');
        $meta->description = __('Syarat dan ketentuan penyewaan mobil di Bli Catra Transport Bali.');
        $meta->genMetaTag();

        $locale = app()->getLocale();
        $termsId = (string) AppSettingModel::getVal('terms_id', 'Syarat dan ketentuan sewa mobil belum diatur oleh admin.');
        $termsEn = (string) AppSettingModel::getVal('terms_en', '');

        $content = ($locale === 'en' && filled($termsEn)) ? $termsEn : $termsId;

        return $this->view(compact('content'))
            ->layout('layouts.front');
    }
}; ?>

<div class="bg-white text-zinc-900 min-h-[70vh] py-16">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl sm:text-4xl font-semibold tracking-tight">{{ __('Syarat & Ketentuan') }}</h1>
        <p class="mt-2 text-sm text-black/60">{{ __('Mohon baca dengan saksama sebelum melakukan pemesanan.') }}</p>

        <div class="mt-8 rounded-2xl border border-black/10 bg-zinc-50/60 p-6 sm:p-8 text-sm sm:text-base leading-relaxed text-black/80 whitespace-pre-line">
            {{ $content }}
        </div>
    </div>
</div>
