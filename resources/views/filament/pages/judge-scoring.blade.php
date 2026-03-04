<x-filament-panels::page>
    <style>
        .score-wrap { display: grid; gap: 16px; }
        .score-card {
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }
        .score-header {
            padding: 16px;
            border-bottom: 1px solid #f1f5f9;
            background: linear-gradient(90deg, #fff7ed 0%, #fffbeb 100%);
        }
        .score-title { margin: 0; font-size: 20px; font-weight: 800; color: #111827; }
        .score-subtitle { margin: 4px 0 0; font-size: 14px; color: #64748b; }
        .score-body { padding: 16px; display: grid; gap: 16px; }
        .meta-grid { display: grid; gap: 12px; grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .meta-box { border: 1px solid #d1d5db; border-radius: 10px; background: #fff; padding: 10px 12px; }
        .meta-label { margin: 0 0 4px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; font-weight: 700; }
        .meta-value { margin: 0; font-size: 16px; color: #111827; font-weight: 700; }
        .sheet-wrap { border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; background: #fff; }
        .sheet-row { display: grid; grid-template-columns: minmax(260px, 1fr) 110px 140px; align-items: center; gap: 12px; padding: 11px 12px; border-bottom: 1px solid #f1f5f9; }
        .sheet-row.header { background: #f8fafc; font-size: 12px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; font-weight: 700; }
        .sheet-row.total { background: #fffbeb; font-weight: 800; color: #1f2937; }
        .sheet-cell-max, .sheet-cell-score { text-align: center; font-weight: 700; color: #374151; }
        .sheet-cell-criteria { font-size: 15px; font-weight: 700; color: #111827; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .score-input {
            width: 120px;
            height: 42px;
            border-radius: 10px;
            border: 2px solid #f59e0b;
            background: #fff7ed;
            text-align: center;
            font-size: 18px;
            font-weight: 800;
            color: #111827;
            outline: none;
            margin: 0 auto;
            display: block;
        }
        .score-input:focus {
            border-color: #d97706;
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.2);
        }
        .score-error { margin-top: 4px; text-align: center; font-size: 12px; color: #dc2626; font-weight: 600; }
        .score-footer {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .score-summary {
            border: 1px solid #fcd34d;
            background: #fffbeb;
            color: #92400e;
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 14px;
            font-weight: 700;
        }
        .score-actions { display: flex; gap: 8px; }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            border: 1px solid transparent;
            cursor: pointer;
        }
        .btn-secondary { border-color: #d1d5db; background: #fff; color: #374151; }
        .btn-primary { border-color: #d97706; background: #f59e0b; color: #111827; }
        .no-context {
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            color: #64748b;
            padding: 12px;
            font-size: 14px;
        }
        @media (max-width: 900px) {
            .meta-grid { grid-template-columns: 1fr; }
            .sheet-wrap { overflow-x: auto; }
            .sheet-row { min-width: 560px; }
        }
    </style>

    <div class="score-wrap">
        <div class="score-card">
            <div class="score-header">
                <p class="score-title">Judge Scoring Sheet</p>
                <p class="score-subtitle">Tabular judging interface optimized for live scoring.</p>
            </div>

            <div class="score-body">
                <form wire:submit="submitScores" class="score-wrap">
                    <div class="meta-grid">
                        <div class="meta-box">
                            <p class="meta-label">Event</p>
                            <p class="meta-value">{{ $this->currentEventName() }}</p>
                        </div>
                        <div class="meta-box">
                            <p class="meta-label">Round</p>
                            <p class="meta-value">{{ $this->currentRoundName() }}</p>
                        </div>
                        <div class="meta-box">
                            <p class="meta-label">Participant</p>
                            <p class="meta-value">{{ $this->currentParticipantLabel() }}</p>
                        </div>
                    </div>

                    @if ($roundId && $participantId)
                        <div class="sheet-wrap">
                            <div class="sheet-row header">
                                <div>Criteria</div>
                                <div class="sheet-cell-max">Max</div>
                                <div class="sheet-cell-score">Judge Score</div>
                            </div>

                            @php($maxTotal = 0)
                            @foreach ($this->roundCriteria() as $criterion)
                                @php($maxTotal += (float) $criterion->max_score)
                                <div class="sheet-row">
                                    <div class="sheet-cell-criteria">{{ $criterion->name }}</div>
                                    <div class="sheet-cell-max">{{ number_format((float) $criterion->max_score, 2) }}</div>
                                    <div>
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="{{ $criterion->max_score }}"
                                            wire:model.defer="criteriaScores.{{ $criterion->id }}"
                                            class="score-input"
                                        >
                                        @error('criteriaScores.' . $criterion->id)
                                            <p class="score-error">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            @endforeach

                            <div class="sheet-row total">
                                <div>TOTAL</div>
                                <div class="sheet-cell-max">{{ number_format($maxTotal, 2) }}</div>
                                <div class="sheet-cell-score">{{ number_format(collect($criteriaScores)->sum(fn ($value) => (float) ($value ?: 0)), 2) }}</div>
                            </div>
                        </div>

                        <div class="score-footer">
                            <div class="score-summary">
                                Judge Score (sum of all criteria): {{ number_format($this->judgeTotalForCurrentSelection(), 2) }}
                            </div>

                            <div class="score-actions">
                                <a href="{{ \App\Filament\Pages\JudgeDashboard::getUrl() }}" class="btn btn-secondary">Back to Dashboard</a>
                                <button type="submit" class="btn btn-primary">Submit Scores</button>
                            </div>
                        </div>
                    @else
                        <div class="no-context">
                            No participant context found. Go back to dashboard and choose a participant card.
                        </div>
                        <div>
                            <a href="{{ \App\Filament\Pages\JudgeDashboard::getUrl() }}" class="btn btn-secondary">Back to Dashboard</a>
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>
</x-filament-panels::page>
