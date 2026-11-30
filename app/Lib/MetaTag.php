<?php

namespace App\Lib;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Laravel\Head\Facades\Head;

class MetaTag
{
    public $title;

    public $description;

    public $url;

    public $canonical;

    public $creator;

    public $image;

    public $favIcon;

    public Collection $keywords;

    public $rowsPaginate;

    public function __construct()
    {
        $this->keywords = collect();
    }

    public function addKeyword($val): void
    {
        $this->keywords->push($val);
    }

    public function addKeywordArray($val): void
    {
        foreach ($val as $value) {
            $this->addKeyword($value);
        }
    }

    public function setPaginate($rows): void
    {
        $this->rowsPaginate = $rows;
    }

    public function genMetaTag(): void
    {
        $webname = config('app.webname', config('app.name'));

        if (empty($this->title)) {
            $this->title = $webname;
        }

        if (empty($this->url)) {
            $this->url = config('app.weburl', config('app.url'));
        }

        if (empty($this->description)) {
            $this->description = config('app.og-description', config('app.desc', ''));
        }

        if (empty($this->creator)) {
            $this->creator = config('app.webcreator', $webname);
        }

        if (empty($this->image)) {
            $this->image = asset('images/banner.png');
        }

        if (empty($this->canonical)) {
            $this->canonical = $this->url;
        }

        if (empty($this->favIcon)) {
            $this->favIcon = asset('favicon.ico');
        }

        $cleanDescription = (string) Str::of((string) $this->description)->stripTags()->squish();
        $fullTitle = $this->title === $webname
            ? $webname
            : "{$this->title} - {$webname}";

        Head::title($fullTitle, exact: true)
            ->description($cleanDescription)
            ->meta('author', (string) $this->creator)
            ->favicon($this->favIcon)
            ->canonical($this->canonical)
            ->og(
                type: 'website',
                title: $fullTitle,
                description: $cleanDescription,
                url: $this->url,
                image: $this->image,
                siteName: $webname,
            )
            ->twitter(
                card: 'summary_large_image',
                site: $webname,
                creator: (string) $this->creator,
                title: $fullTitle,
                description: $cleanDescription,
                image: $this->image,
            );

        if ($this->keywords->isNotEmpty()) {
            Head::meta('keywords', $this->keywords->implode(', '));
        }

        if (! empty($this->rowsPaginate)) {
            Head::paginate($this->rowsPaginate);
        }
    }
}
