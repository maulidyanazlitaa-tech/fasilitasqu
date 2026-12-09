<section class="panel">
    <div class="panel-body">
        <div class="table-scroll"><table class="data-table">
            <thead><tr><th>Laporan</th><th>Fasilitas</th><th>Status</th><th>Prioritas</th><th>Alasan</th><th>Petugas</th>@if (auth()->user()->role === 'admin')<th>Aksi</th>@endif</tr></thead>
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
                    @if (auth()->user()->role === 'admin')
                        <td>
                            @if ($report->status === 'terverifikasi' && !$report->assigned_to)
                                <form method="POST" action="{{ route('admin.reports.assign', $report) }}" class="stack-form">
                                    @csrf
                                    <div class="field">
                                        <label class="visually-hidden" for="priority-petugas-{{ $report->id }}">Pilih petugas</label>
                                        <div class="select-wrap">
                                            <select id="priority-petugas-{{ $report->id }}" name="assigned_to" required>
                                                <option value="">Pilih petugas</option>
                                                @foreach ($petugas as $person)
                                                    <option value="{{ $person->id }}">{{ $person->name }}</option>
                                                @endforeach
                                            </select>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
                                        </div>
                                    </div>
                                    <button class="button button--primary button--sm" type="submit" @disabled($petugas->isEmpty())>Tugaskan</button>
                                </form>
                            @elseif ($report->assignedTo)
                                <span class="muted">Sudah ditugaskan</span>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ auth()->user()->role === 'admin' ? 7 : 6 }}" class="text-center">Belum ada laporan yang memiliki prioritas manual.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        {{ $reports->links() }}
    </div>
</section>
