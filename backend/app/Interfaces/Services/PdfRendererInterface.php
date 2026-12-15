<?php

namespace App\Interfaces\Services;

interface PdfRendererInterface
{
    /**
     * Blade のビューから PDF のバイト列を作る（日本語は同梱の IPAex ゴシック）。
     * ビューには帳票に保存した値だけを渡す。`$watermark` を渡すと全ページに透かしを入れる。
     *
     * @param  array<string, mixed>  $data
     */
    public function render(string $view, array $data, ?string $watermark = null): string;
}
