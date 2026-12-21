<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CrmBrochure;
use App\Models\CrmQuotation;
use App\Models\SystemSetting;
use App\Support\CrmMedia;
use App\Support\CrmShortCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Unauthenticated endpoints behind the links sent to customers on WhatsApp.
 * Access is by an unguessable short code (oreksglobal.com/q/K7P2QXMA) or the
 * original 40-char token, so links sent before short codes still work. The customer
 * has no login, so the token itself is the credential.
 */
class CrmPublicController extends Controller
{
    /** 8-character links use the short code; 40-character ones the original token. */
    private static function keyColumn(string $key): string
    {
        return strlen($key) === CrmShortCode::LENGTH ? 'short_code' : 'share_token';
    }

    public function quotation(string $token)
    {
        $quotation = CrmQuotation::where(self::keyColumn($token), $token)->with(['items', 'lead.assignee', 'creator'])->firstOrFail();

        $company = [
            'name' => SystemSetting::get('company_name', null, config('app.name')),
            'email' => SystemSetting::get('company_email'),
            'phone' => SystemSetting::get('company_phone'),
            'address' => SystemSetting::get('company_address'),
            'city' => SystemSetting::get('city'),
        ];

        $logo = null;
        $head = Branch::where('is_head_office', true)->first() ?? Branch::orderBy('id')->first();
        if ($head?->logo_path && Storage::disk('public')->exists($head->logo_path)) {
            $abs = Storage::disk('public')->path($head->logo_path);
            $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif'], true)) {
                $logo = 'data:' . (CrmMedia::MIMES[$ext] ?? 'image/png') . ';base64,' . base64_encode(file_get_contents($abs));
            }
        }
        if (!$logo && file_exists(public_path('images/logo.png'))) {
            $logo = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/logo.png')));
        }

        $pdf = Pdf::loadView('pdf.crm-quotation', [
            'q' => $quotation,
            'company' => $company,
            'logo' => $logo,
            'cover' => CrmMedia::dataUri($quotation->cover_image),
            'images' => $quotation->items->mapWithKeys(fn ($i) => [$i->id => CrmMedia::dataUri($i->image)]),
        ])->setPaper('a4')->setOption('isFontSubsettingEnabled', true); // ~1 MB → small enough to send on WhatsApp

        $filename = "Quotation-{$quotation->quotation_no}.pdf";

        return request()->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function brochure(string $token)
    {
        $b = CrmBrochure::where(self::keyColumn($token), $token)->where('is_active', true)->firstOrFail();
        abort_unless(Storage::disk('public')->exists($b->file_path), 404);

        return response(Storage::disk('public')->get($b->file_path), 200, [
            'Content-Type' => $b->mime ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . addslashes($b->file_name) . '"',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function media(string $file)
    {
        $path = CrmMedia::DIR . '/' . $file;
        abort_unless(CrmMedia::isValidPath($path) && Storage::disk('public')->exists($path), 404);
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

        return response(Storage::disk('public')->get($path), 200, [
            'Content-Type' => CrmMedia::MIMES[$ext] ?? 'application/octet-stream',
            'Cache-Control' => 'public, max-age=604800, immutable',
        ]);
    }
}
