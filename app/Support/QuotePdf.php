<?php

namespace App\Support;

use App\Models\Quotation;
use Dompdf\Dompdf;
use Dompdf\Options;

class QuotePdf
{
    public static function render(Quotation $quotation): string
    {
        $quotation->loadMissing('items');

        $options = new Options;
        $options->set('isRemoteEnabled', false);   // never fetch URLs while rendering
        $options->set('defaultFont', 'DejaVu Sans'); // has the ₹ sign
        $options->set('chroot', base_path());

        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('quote.pdf', [
            'q' => $quotation,
            'settings' => app(Settings::class),
            'logo' => self::logoDataUri(),
        ])->render());
        $pdf->setPaper('A4');
        $pdf->render();

        return $pdf->output();
    }

    public static function filename(Quotation $quotation): string
    {
        return 'Quotation-'.str_replace('/', '-', $quotation->number).'.pdf';
    }

    private static function logoDataUri(): ?string
    {
        $path = app(Settings::class)->get('logo');
        $file = $path ? public_path($path) : null;

        if (! $file || ! is_file($file) || ! str_starts_with(realpath($file), realpath(public_path('uploads')))) {
            return null;
        }

        return 'data:'.mime_content_type($file).';base64,'.base64_encode(file_get_contents($file));
    }
}
