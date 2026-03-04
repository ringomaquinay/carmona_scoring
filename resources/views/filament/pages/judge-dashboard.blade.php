<x-filament-panels::page>
    <style>
        .judge-board {
            display: grid;
            gap: 1rem;
        }

        .judge-assignment {
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .judge-assignment-header {
            display: grid;
            gap: 1rem;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            padding: 14px 16px;
            border-bottom: 1px solid #f1f5f9;
            background: linear-gradient(90deg, #fff7ed 0%, #fffbeb 100%);
        }

        .judge-assignment-label {
            font-size: 11px;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #64748b;
            font-weight: 700;
            margin: 0 0 4px;
        }

        .judge-assignment-value {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: #111827;
        }

        .judge-grid {
            display: grid;
            gap: 12px;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            padding: 14px 16px 16px;
        }

        .judge-card {
            display: block;
            border: 1px solid #fde68a;
            border-radius: 12px;
            padding: 12px;
            background: #fffbeb;
            text-decoration: none;
            transition: transform 120ms ease, box-shadow 120ms ease;
        }

        .judge-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        }

        .judge-card.is-scored {
            border-color: #86efac;
            background: #f0fdf4;
        }

        .judge-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 8px;
        }

        .judge-number {
            margin: 0;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        .judge-name {
            margin: 0;
            color: #111827;
            font-size: 17px;
            font-weight: 800;
            line-height: 1.2;
        }

        .judge-badge {
            border-radius: 999px;
            padding: 3px 10px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .judge-badge.not-scored {
            background: #fef3c7;
            color: #92400e;
        }

        .judge-badge.scored {
            background: #dcfce7;
            color: #166534;
        }

        .judge-empty {
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            padding: 12px;
            color: #64748b;
            font-size: 14px;
        }
    </style>

    <div class="judge-board">
        <x-filament::section heading="Participant Scoring Dashboard" description="Click a participant to open scoring form.">
            @forelse ($this->assignments() as $assignment)
                <div class="judge-assignment">
                    <div class="judge-assignment-header">
                        <div>
                            <p class="judge-assignment-label">Event</p>
                            <p class="judge-assignment-value">{{ $assignment->event?->name }}</p>
                        </div>
                        <div>
                            <p class="judge-assignment-label">Round</p>
                            <p class="judge-assignment-value">{{ $assignment->round?->name }}</p>
                        </div>
                    </div>

                    <div class="judge-grid">
                        @forelse ($this->participantsForAssignment($assignment) as $participant)
                            @php($isScored = $this->isParticipantScored($assignment, $participant))
                            <a
                                href="{{ \App\Filament\Pages\JudgeScoring::getUrl() . '?event=' . $assignment->event_id . '&round=' . $assignment->round_id . '&participant=' . $participant->id }}"
                                class="judge-card {{ $isScored ? 'is-scored' : '' }}"
                            >
                                <div class="judge-card-top">
                                    <p class="judge-number">Participant #{{ $participant->number }}</p>
                                    <span class="judge-badge {{ $isScored ? 'scored' : 'not-scored' }}">
                                        {{ $isScored ? 'Scored' : 'Not Scored' }}
                                    </span>
                                </div>
                                <p class="judge-name">{{ $participant->name }}</p>
                            </a>
                        @empty
                            <div class="judge-empty">
                                No participants found for this event.
                            </div>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="judge-empty">
                    You do not have any assigned event rounds yet.
                </div>
            @endforelse
        </x-filament::section>
    </div>
</x-filament-panels::page>
