<?php

namespace App\Services;

use App\Interfaces\Services\PdfRendererInterface;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class PdfRenderer implements PdfRendererInterface
{
    /** 同梱の日本語フォント（IPAex ゴシック）のファイル名と、mPDF に登録する名前 */
    private const FONT_FILE = 'ipaexg.ttf';

    private const FONT_NAME = 'ipaexg';

    /** 透かしの文字の濃さ（0〜1） */
    private const WATERMARK_ALPHA = 0.12;

    public function render(string $view, array $data, ?string $watermark = null): string
    {
        $mpdf = new Mpdf($this->config());

        if ($watermark !== null) {
            $mpdf->SetWatermarkText($watermark, self::WATERMARK_ALPHA);
            $mpdf->showWatermarkText = true;
        }

        $mpdf->WriteHTML(view($view, $data)->render());

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * @return array<string, mixed>
     */
    private function config(): array
    {
        $fontDirs = (new ConfigVariables)->getDefaults()['fontDir'];
        $fontData = (new FontVariables)->getDefaults()['fontdata'];

        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        return [
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => $tempDir,
            'fontDir' => [...$fontDirs, resource_path('fonts')],
            'fontdata' => [...$fontData, self::FONT_NAME => ['R' => self::FONT_FILE]],
            'default_font' => self::FONT_NAME,
            'watermark_font' => self::FONT_NAME,
        ];
    }
}
