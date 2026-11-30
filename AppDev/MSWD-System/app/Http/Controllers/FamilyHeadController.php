<?php

namespace App\Http\Controllers;

use App\Models\Beneficiary;
use App\Models\TransactionLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FamilyHeadController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'barangay_id' => ['nullable', 'integer', 'exists:barangays,id'],
            'sex' => ['nullable', 'in:Male,Female'],
            'status' => ['nullable', 'in:Verified,Pending,Needs Correction,Rejected'],
        ]);

        $familyHeads = Beneficiary::query()
            ->with(['barangay', 'familyHead'])
            ->where('is_familyhead', true)
            ->when($validated['search'] ?? null, function ($query, string $search) {
                $term = '%'.trim($search).'%';
                $query->where(function ($query) use ($term) {
                    $query->where('first_name', 'like', $term)
                        ->orWhere('middle_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('suffix', 'like', $term)
                        ->orWhere('contact_number', 'like', $term)
                        ->orWhere('purok', 'like', $term)
                        ->orWhereRaw("id = CAST(? AS INTEGER)", [preg_replace('/\D/', '', $term) ?: 0]);
                });
            })
            ->when($validated['barangay_id'] ?? null, fn ($query, $id) => $query->where('barangay_id', $id))
            ->when($validated['sex'] ?? null, fn ($query, $sex) => $query->where('sex', $sex))
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('verification_status', $status))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        $barangays = DB::table('barangays')->orderBy('name')->get(['id', 'name']);

        return view('family-heads.index', compact('familyHeads', 'barangays'));
    }

    public function show(Beneficiary $beneficiary)
    {
        abort_unless((bool) $beneficiary->is_familyhead, 404);
        $beneficiary->load(['barangay', 'familyHead']);
        $registrationStaffName = TransactionLog::query()
            ->where('subject_type', 'Beneficiary')
            ->where('subject_id', $beneficiary->id)
            ->whereIn('action', ['Family head registered', 'Beneficiary registered'])
            ->value('staff_name');

        return view('family-heads.show', compact('beneficiary', 'registrationStaffName'));
    }

    public function edit(Beneficiary $beneficiary)
    {
        abort_unless((bool) $beneficiary->is_familyhead, 404);
        return redirect()->route('beneficiaries.edit', $beneficiary);
    }

    public function destroy(Request $request, Beneficiary $beneficiary): RedirectResponse
    {
        abort_unless((bool) $beneficiary->is_familyhead, 404);

        if (DB::table('payouts')->where('beneficiary_id', $beneficiary->id)->exists()) {
            return redirect()
                ->route('family-heads.index')
                ->withErrors(['family_head' => 'This family head cannot be removed because payout records are linked to the beneficiary record.']);
        }

        DB::transaction(function () use ($request, $beneficiary): void {
            $beneficiary->familyHead()->delete();
            $beneficiary->update(['is_familyhead' => false]);
            TransactionLog::record(
                $request->user()->name,
                'Family head removed',
                'Beneficiary',
                $beneficiary->id
            );
        });

        return redirect()
            ->route('family-heads.index')
            ->with('status', 'Family head removed. The beneficiary record was preserved.');
    }

    public function export(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'barangay_id' => ['nullable', 'integer', 'exists:barangays,id'],
            'sex' => ['nullable', 'in:Male,Female'],
            'status' => ['nullable', 'in:Verified,Pending,Needs Correction,Rejected'],
        ]);

        $query = Beneficiary::query()
            ->with(['barangay', 'familyHead'])
            ->where('is_familyhead', true)
            ->when($validated['barangay_id'] ?? null, fn ($query, $id) => $query->where('barangay_id', $id))
            ->when($validated['sex'] ?? null, fn ($query, $sex) => $query->where('sex', $sex))
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('verification_status', $status))
            ->when($validated['search'] ?? null, function ($query, string $search) {
                $term = '%'.trim($search).'%';
                $query->where(function ($query) use ($term) {
                    $query->where('first_name', 'like', $term)
                        ->orWhere('middle_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('suffix', 'like', $term)
                        ->orWhere('contact_number', 'like', $term)
                        ->orWhere('purok', 'like', $term);
                });
            })
            ->orderBy('last_name');

        $familyHeads = $query->get();

        return response()->streamDownload(function () use ($familyHeads): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new RuntimeException('The family-head CSV stream could not be opened.');
            }
            fputcsv($output, [
                'family_head_id', 'first_name', 'middle_name', 'last_name', 'suffix', 'date_of_birth', 'sex',
                'civil_status', 'contact_number', 'purok', 'barangay', 'sector', 'verification_status',
                'household_members', 'dependents', 'children', 'senior_citizens', 'pwd_members',
                'occupation', 'source_of_income', 'monthly_estimated_income', 'employment_status',
            ], escape: '');
            foreach ($familyHeads as $beneficiary) {
                $household = $beneficiary->familyHead;
                fputcsv($output, array_map(fn ($value) => $this->safeCsvValue($value), [
                    'BEN-'.str_pad((string) $beneficiary->id, 6, '0', STR_PAD_LEFT),
                    $beneficiary->first_name, $beneficiary->middle_name, $beneficiary->last_name, $beneficiary->suffix,
                    $beneficiary->date_of_birth->format('Y-m-d'), $beneficiary->sex, $beneficiary->civil_status,
                    $beneficiary->contact_number, $beneficiary->purok, $beneficiary->barangay->name,
                    $beneficiary->sector, $beneficiary->verification_status,
                    $household?->household_members, $household?->dependents, $household?->children,
                    $household?->senior_citizens, $household?->pwd_members, $household?->occupation,
                    $household?->source_of_income, $household?->monthly_estimated_income,
                    $household?->employment_status,
                ]), escape: '');
            }
            fclose($output);
        }, 'family-heads.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safeCsvValue(mixed $value): mixed
    {
        if (! is_string($value) || preg_match('/^[\s]*[=+\-@]/', $value) !== 1) {
            return $value;
        }
        return "'".$value;
    }
}
