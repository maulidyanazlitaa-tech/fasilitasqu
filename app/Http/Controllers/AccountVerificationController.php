<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountVerificationController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'report_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $users = User::query()
            ->where('role', 'masyarakat')
            ->where('account_status', 'pending')
            ->latest()
            ->paginate(20);

        $search = trim($filters['search'] ?? '');
        $categoryId = $filters['category_id'] ?? null;
        $reportDate = $filters['report_date'] ?? null;

        $pendingReportCount = Laporan::query()
            ->where('status', 'menunggu_verifikasi')
            ->count();

        $pendingReportQuery = Laporan::query()
            ->with(['user:id,name', 'fasilitas.kategori'])
            ->where('status', 'menunggu_verifikasi')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    if (ctype_digit($search)) {
                        $query->whereKey((int) $search);
                    }

                    $query->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })->orWhereHas('fasilitas', function ($facilityQuery) use ($search) {
                        $facilityQuery->where('name', 'like', "%{$search}%");
                    });
                });
            })
            ->when($categoryId, function ($query) use ($categoryId) {
                $query->whereHas('fasilitas', function ($facilityQuery) use ($categoryId) {
                    $facilityQuery->where('category_id', $categoryId);
                });
            })
            ->when($reportDate, function ($query) use ($reportDate) {
                $query->whereDate('created_at', $reportDate);
            });

        $pendingReports = $pendingReportQuery
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = Kategori::query()
            ->whereHas('facilities.reports', function ($query) {
                $query->where('status', 'menunggu_verifikasi');
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        $reportDates = Laporan::query()
            ->where('status', 'menunggu_verifikasi')
            ->selectRaw('DATE(created_at) as report_date')
            ->distinct()
            ->orderByDesc('report_date')
            ->pluck('report_date');

        return view('admin.account-verifications.index', compact(
            'users',
            'pendingReports',
            'pendingReportCount',
            'categories',
            'reportDates',
            'search',
            'categoryId',
            'reportDate'
        ));
    }

    public function decide(Request $request, User $user)
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'rejection_reason' => [
                'nullable',
                'required_if:decision,rejected',
                'string',
                'min:5',
                'max:1000',
            ],
        ], [
            'rejection_reason.required_if' => 'Tuliskan alasan penolakan.',
            'rejection_reason.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        if ($user->role !== 'masyarakat') {
            abort(404);
        }

        DB::transaction(function () use ($user, $validated) {
            $lockedUser = User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedUser->account_status !== 'pending') {
                throw ValidationException::withMessages([
                    'decision' => 'Status akun ini sudah diproses.',
                ]);
            }

            $lockedUser->account_status = $validated['decision'];
            $lockedUser->account_rejection_reason =
                $validated['decision'] === 'rejected'
                    ? $validated['rejection_reason']
                    : null;
            $lockedUser->account_reviewed_at = now();
            $lockedUser->account_reviewed_by = Auth::id();
            $lockedUser->save();
        });

        $message = $validated['decision'] === 'approved'
            ? 'Akun pelapor berhasil disetujui.'
            : 'Akun pelapor berhasil ditolak.';

        return redirect()
            ->route('admin.account-verifications.index')
            ->with('success', $message);
    }
}
