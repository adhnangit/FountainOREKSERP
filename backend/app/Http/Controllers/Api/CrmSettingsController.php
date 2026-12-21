<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrmBrochure;
use App\Models\CrmLookup;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CrmSettingsController extends Controller
{
    // ── Lookups (business types, lead sources) ─────────────────────────────

    public function lookups(): JsonResponse
    {
        return response()->json(CrmLookup::orderBy('type')->orderBy('sort_order')->orderBy('name')->get());
    }

    public function storeLookup(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(CrmLookup::TYPES)],
            'name' => ['required', 'string', 'max:100', Rule::unique('crm_lookups')->where('type', $request->type)],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $data['sort_order'] = (int) CrmLookup::where('type', $data['type'])->max('sort_order') + 1;

        return response()->json(CrmLookup::create($data), 201);
    }

    public function updateLookup(Request $request, CrmLookup $lookup): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100', Rule::unique('crm_lookups')->where('type', $lookup->type)->ignore($lookup->id)],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $lookup->update($data);

        return response()->json($lookup);
    }

    public function destroyLookup(CrmLookup $lookup): JsonResponse
    {
        // Leads store the name as text, so deleting a value never breaks old leads.
        $lookup->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    // ── Brochures ──────────────────────────────────────────────────────────

    public function brochures(): JsonResponse
    {
        return response()->json(CrmBrochure::orderBy('name')->get());
    }

    public function storeBrochure(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'machine_type' => 'nullable|in:vehicle,shop',
            'file' => 'required|file|max:20480|mimes:pdf,jpg,jpeg,png,webp',
        ]);
        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');

        $brochure = CrmBrochure::create([
            'name' => $data['name'],
            'machine_type' => $data['machine_type'] ?? null,
            'file_path' => $file->storeAs('crm/brochures', Str::random(40) . '.' . $ext, 'public'),
            'file_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        return response()->json($brochure, 201);
    }

    public function updateBrochure(Request $request, CrmBrochure $brochure): JsonResponse
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'machine_type' => 'nullable|in:vehicle,shop',
            'is_active' => 'nullable|boolean',
        ]);
        $brochure->update($data);

        return response()->json($brochure);
    }

    public function destroyBrochure(CrmBrochure $brochure): JsonResponse
    {
        Storage::disk('public')->delete($brochure->file_path);
        $brochure->delete();

        return response()->json(['message' => 'Brochure deleted.']);
    }

    // ── Sales person colours ───────────────────────────────────────────────

    public function saveRepColors(Request $request): JsonResponse
    {
        $data = $request->validate([
            'colors' => 'required|array',
            'colors.*' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'members' => 'sometimes|array',              // the sales team: user ids
            'members.*' => 'integer|exists:users,id',
        ]);
        $clean = collect($data['colors'])->filter(fn ($c, $id) => ctype_digit((string) $id))->all();
        SystemSetting::set('crm_rep_colors', json_encode($clean), null, 'crm');

        if (array_key_exists('members', $data)) {
            $ids = collect($data['members'])->map(fn ($id) => (int) $id)->unique()->values();
            SystemSetting::set('crm_sales_team', json_encode($ids), null, 'crm');
        }

        return response()->json(['message' => 'Sales team saved.']);
    }

    // ── WhatsApp message templates ─────────────────────────────────────────

    public function saveWhatsapp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'crm_wa_brochure' => 'required|string|max:2000',
            'crm_wa_quotation' => 'required|string|max:2000',
            'crm_wa_followup' => 'required|string|max:2000',
            // Customer link address — the site that forwards /q/ and /b/ links here.
            'crm_public_link_base' => ['nullable', 'string', 'max:255', 'regex:#^https?://[^\s/?\#]+/?$#i'],
        ], [
            'crm_public_link_base.regex' => 'Enter just the website address, e.g. https://oreksglobal.com — no path after it.',
        ]);
        $data['crm_public_link_base'] = rtrim((string) ($data['crm_public_link_base'] ?? ''), '/');
        foreach ($data as $key => $value) {
            SystemSetting::set($key, $value, null, 'crm');
        }

        return response()->json(['message' => 'WhatsApp messages saved.']);
    }
}
