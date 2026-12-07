<section class="panel">
    <div class="panel-body">
        <div class="stats-grid">
            @foreach (['tinggi' => 'Tinggi', 'sedang' => 'Sedang', 'rendah' => 'Rendah'] as $key => $label)
                <div class="stat-card"><span>{{ $label }}</span><strong>{{ $counts[$key] ?? 0 }}</strong></div>
            @endforeach
        </div>
        <div class="table-scroll"><table class="data-table">
            <thead><tr><th>Laporan</th><th>Fasilitas</th><th>Status</th><th>Prioritas</th><th>Alasan</th><th>Petugas</th></tr></thead>
            <tbody>
            @forelse ($reports as $report)
                @php($level = $report->priority->priority_level)
                <tr>
                    <td><a href="{{ route('reports.show', $report) }}">#{{ $report->id }}</a></td>
                    <td>{{ $report->fasilitas?->name ?? 'Fasilitas tidak tersedia' }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', $report->status)) }}</td>
                    <td><span class="badge priority priority--{{ $level }}">{{ ucfirst($level) }}</span></td>
                    <td>{{ $report->priority->priority_reason }}</td>
                    <td>{{ $report->assignedTo?->name ?? 'Belum ditugaskan' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center">Belum ada laporan yang memiliki prioritas manual.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        {{ $reports->links() }}
    </div>
</section>
