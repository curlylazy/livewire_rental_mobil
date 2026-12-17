<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Table('faqs')]
#[Unguarded]
class FaqModel extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getPertanyaan(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if ($locale === 'en' && filled($this->pertanyaan_en)) {
            return $this->pertanyaan_en;
        }

        return $this->pertanyaan_id;
    }

    public function getJawaban(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if ($locale === 'en' && filled($this->jawaban_en)) {
            return $this->jawaban_en;
        }

        return $this->jawaban_id;
    }
}
