<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section heading="Leaderboard" description="Participants ranked by highest average score.">
            <div class="mb-4 max-w-md">
                <label class="mb-1 block text-sm font-medium text-gray-700">Event</label>
                <select wire:model.live="eventId" class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="">Select Event</option>
                    @foreach ($this->availableEvents()->get() as $event)
                        <option value="{{ $event->id }}">{{ $event->name }}</option>
                    @endforeach
                </select>
            </div>

            @if ($eventId)
                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left font-semibold">Rank</th>
                                <th class="px-4 py-2 text-left font-semibold">Participant</th>
                                <th class="px-4 py-2 text-left font-semibold">Judges</th>
                                <th class="px-4 py-2 text-left font-semibold">Judge Totals (Sum of Criteria)</th>
                                <th class="px-4 py-2 text-left font-semibold">Consolidated Average</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($this->leaderboard() as $index => $row)
                                <tr>
                                    <td class="px-4 py-2">{{ $index + 1 }}</td>
                                    <td class="px-4 py-2">{{ $row->number }} - {{ $row->name }}</td>
                                    <td class="px-4 py-2">{{ (int) $row->judges_count }}</td>
                                    <td class="px-4 py-2">{{ $row->judge_scores }}</td>
                                    <td class="px-4 py-2">{{ number_format((float) $row->average_score, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-3 text-center text-gray-500">No results yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
