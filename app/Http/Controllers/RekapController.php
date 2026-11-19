<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Throwable;

class RekapController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        $ym   = Fmt::ym($request->query('bulan'));
        $year = (int) substr($ym, 0, 4);

        return view('rekap.index', [
            'ym'     => $ym,
            'year'   => $year,
            'report' => $reports->month($ym),
            'months' => $reports->year($year),
        ]);
    }

    /** Unduh rekap bulanan sebagai PDF (data saja, bukan tangkapan halaman). Butuh paket mpdf/mpdf. */
    public function pdf(Request $request, ReportService $reports)
    {
        $ym   = Fmt::ym($request->query('bulan'));
        $back = redirect()->route('rekap.index', ['bulan' => $ym]);

        if (! class_exists(\Mpdf\Mpdf::class)) {
            return $back->withErrors(['pdf' => 'Library PDF (mpdf/mpdf) belum terpasang di server. Jalankan "composer require mpdf/mpdf", atau pakai tombol Cetak.']);
        }

        try {
            $year = (int) substr($ym, 0, 4);
            $logo = 'data:image/png;base64,' . base64_encode((string) file_get_contents(public_path('img/tiros-club.png')));

            $html = view('rekap.pdf', [
                'ym'        => $ym,
                'year'      => $year,
                'report'    => $reports->month($ym),
                'months'    => $reports->year($year),
                'logo'      => $logo,
                'printedAt' => now()->format('d/m/Y H:i'),
                'printedBy' => $request->user()->name,
            ])->render();

            $tmp = storage_path('app/mpdf');
            if (! is_dir($tmp)) {
                @mkdir($tmp, 0775, true);
            }

            $pdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8', 'format' => 'A4',
                'margin_left' => 14, 'margin_right' => 14, 'margin_top' => 14, 'margin_bottom' => 18, 'margin_footer' => 8,
                'default_font' => 'dejavusans', 'default_font_size' => 9,
                'tempDir' => $tmp,
            ]);
            $pdf->SetTitle("Rekap Keuangan " . Fmt::monthLabel($ym));
            $pdf->SetAuthor("Tiro's Gym");
            $pdf->SetHTMLFooter('<table width="100%" style="font-size:8pt;color:#6b6b76;border-top:1px solid #dcdce2;"><tr>'
                . '<td>Tiro\'s Gym / Rekap ' . e(Fmt::monthLabel($ym)) . '</td>'
                . '<td align="right">Halaman {PAGENO} dari {nbpg}</td></tr></table>');
            $pdf->WriteHTML($html);

            return response($pdf->Output('', 'S'), 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="Rekap-Tiros-' . $ym . '.pdf"',
            ]);
        } catch (Throwable $e) {
            report($e);

            return $back->withErrors(['pdf' => 'PDF gagal dibuat. Cek storage/logs/laravel.log (biasanya memori PHP kurang atau folder storage/app/mpdf tidak bisa ditulis).']);
        }
    }
}
