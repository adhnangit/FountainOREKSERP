<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ImportSupplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The list of Indian companies machines are imported from. */
class ImportSupplierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $rows = ImportSupplier::query()
            ->when($request->boolean('active_only'), fn ($q) => $q->where('is_active', true))
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")
                ->orWhere('contact_person', 'like', "%{$s}%")
                ->orWhere('city', 'like', "%{$s}%")
                ->orWhere('phone', 'like', "%{$s}%")))
            ->withCount('orders')
            ->orderBy('name')
            ->get();

        return response()->json($rows);
    }

    private function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:40',
            'whatsapp' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'gst_no' => 'nullable|string|max:40',
            'website' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:2000',
            'bank_details' => 'nullable|string|max:3000',
            'notes' => 'nullable|string|max:5000',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $supplier = ImportSupplier::create($data + [
            'country' => $data['country'] ?? 'India',
            'is_active' => $data['is_active'] ?? true,
            'created_by' => $request->user()->id,
        ]);

        return response()->json($supplier, 201);
    }

    public function update(Request $request, ImportSupplier $supplier): JsonResponse
    {
        $data = $request->validate($this->rules());
        $data['country'] = $data['country'] ?? 'India';
        $supplier->update($data);

        return response()->json($supplier);
    }

    public function destroy(ImportSupplier $supplier): JsonResponse
    {
        // Soft delete: existing POs keep showing the company's name.
        $supplier->delete();

        return response()->json(['message' => 'Company removed.']);
    }
}
