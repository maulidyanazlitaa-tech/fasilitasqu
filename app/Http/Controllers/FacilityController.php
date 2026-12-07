<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFacilityRequest;
use App\Http\Requests\UpdateFacilityRequest;
use App\Models\Fasilitas;
use App\Models\Kategori;
use App\Services\FacilityService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class FacilityController extends Controller
{
    public function __construct(
        private readonly FacilityService $facilityService
    ) {}

    public function index(Request $request)
    {
        $facilities = $this->facilityService->getAllFacilities(
            $request->only([
                'search',
                'category_id',
                'condition_status',
            ])
        );

        $categories = Kategori::orderBy('name')->get();

        return view('admin.facilities.index', compact(
            'facilities',
            'categories'
        ));
    }

    public function reporterIndex(Request $request)
    {
        $facilities = $this->reporterFacilityQuery($request)
            ->paginate(12)
            ->withQueryString();

        $categories = Kategori::orderBy('name')->get();
        $buildings = Fasilitas::query()
            ->select('building')
            ->distinct()
            ->orderBy('building')
            ->pluck('building');

        return view('facilities.reporter-index', compact(
            'facilities',
            'categories',
            'buildings'
        ));
    }

    public function reporterMap(Request $request)
    {
        $facilities = $this->reporterFacilityQuery($request)->get();
        $categories = Kategori::orderBy('name')->get();
        $buildings = Fasilitas::query()
            ->select('building')
            ->distinct()
            ->orderBy('building')
            ->pluck('building');
        $selectedFacility = $facilities->firstWhere(
            'id',
            (int) $request->query('facility_id')
        );

        return view('facilities.reporter-map', compact(
            'facilities',
            'categories',
            'buildings',
            'selectedFacility'
        ));
    }

    public function reporterShow(Request $request, Fasilitas $facility)
    {
        $facility->load('kategori');
        $reports = $facility->reports()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('facilities.reporter-show', compact(
            'facility',
            'reports'
        ));
    }

    private function reporterFacilityQuery(Request $request): Builder
    {
        return Fasilitas::with('kategori')
            ->when($request->filled('search'), function (Builder $query) use ($request) {
                $search = $request->string('search')->trim()->toString();
                $query->where(function (Builder $query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('building', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('category_id'), fn (Builder $query) => $query
                ->where('category_id', $request->input('category_id')))
            ->when($request->filled('building'), fn (Builder $query) => $query
                ->where('building', $request->input('building')))
            ->when($request->filled('condition_status'), fn (Builder $query) => $query
                ->where('condition_status', $request->input('condition_status')))
            ->orderBy('name');
    }

    public function create()
    {
        $categories = Kategori::orderBy('name')->get();

        return view('facilities.create', compact('categories'));
    }

    public function show(Fasilitas $facility)
    {
        $facility->load('kategori');

        return view('facilities.show', compact('facility'));
    }

    public function store(StoreFacilityRequest $request)
    {
        $this->facilityService->createFacility(
            $request->validated()
        );

        return redirect()
            ->route('admin.facilities.index')
            ->with('success', 'Fasilitas berhasil ditambahkan.');
    }

    public function edit(Fasilitas $facility)
    {
        $facility = $this->facilityService->getFacilityById(
            $facility->id
        );

        $categories = Kategori::orderBy('name')->get();

        return view('facilities.edit', compact(
            'facility',
            'categories'
        ));
    }

    public function update(
        UpdateFacilityRequest $request,
        Fasilitas $facility
    ) {
        $this->facilityService->updateFacility(
            $facility,
            $request->validated()
        );

        return redirect()
            ->route('admin.facilities.index')
            ->with('success', 'Data fasilitas berhasil diperbarui.');
    }

    public function destroy(Fasilitas $facility)
    {
        $this->facilityService->deleteFacility($facility);

        return redirect()
            ->route('admin.facilities.index')
            ->with('success', 'Fasilitas berhasil dihapus.');
    }
}
