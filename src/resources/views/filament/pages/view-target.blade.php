<x-filament-panels::page>
    @if (! $target)
        {{-- The page redirects when no target is available. --}}
    @else
        @php
            $statusColor = match ($target->status->value) {
                'offer', 'accepted', 'ready_to_apply' => 'success',
                'rejected', 'withdrawn' => 'danger',
                'on_hold' => 'gray',
                default => 'warning',
            };

            $requirements = $target->requirements()->with(['skill', 'gap'])->orderByRaw("case when type = 'must_have' then 0 when type = 'implicit' then 1 else 2 end")->get();
            $researchReports = $target->researchReports()->withCount('findings')->latest()->get();
            $plan = $target->prepPlans()->with(['phases.tasks', 'versions'])->latest('version')->first();
            $applications = $target->applications()->with('rounds')->latest()->get();
            $materials = $target->applicationMaterials()->latest()->get();
            $questions = $target->interviewQuestions()->latest()->get();
            $verdicts = $target->periodVerdicts()->latest('period_key')->limit(20)->get();
            $stories = auth()->user()->stories()->count();
            $mocks = auth()->user()->mockInterviews()->where('target_id', $target->id)->count();
            $phaseNames = $this->getTemplatePhaseNames();
            $daysLeft = $this->getDaysLeft();
        @endphp

        <style>
            [x-cloak] { display: none !important; }
            .gmtj-tabs { display: flex; gap: .35rem; flex-wrap: wrap; padding: .3rem; border: 1px solid var(--gray-200); border-radius: .75rem; background: var(--gray-50); margin-bottom: 1rem; }
            .gmtj-tab { border: 0; background: transparent; padding: .5rem .85rem; border-radius: .5rem; font-size: .85rem; font-weight: 600; color: var(--gray-600); cursor: pointer; }
            .gmtj-tab-active { background: white; color: var(--gray-950); box-shadow: 0 1px 2px rgba(0,0,0,.08); }
            .gmtj-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .75rem; }
            .gmtj-stat { padding: .85rem 1rem; border: 1px solid var(--gray-200); border-radius: .75rem; background: var(--gray-50); }
            .gmtj-label { display: block; font-size: .72rem; color: var(--gray-500); margin-bottom: .2rem; }
            .gmtj-value { font-size: 1rem; font-weight: 650; }
            .gmtj-table { width: 100%; border-collapse: collapse; font-size: .82rem; }
            .gmtj-table th, .gmtj-table td { text-align: left; padding: .55rem .6rem; border-bottom: 1px solid var(--gray-200); vertical-align: top; }
            .gmtj-table th { color: var(--gray-500); font-size: .72rem; text-transform: uppercase; letter-spacing: .03em; }
            .gmtj-list { display: grid; gap: .55rem; }
            .gmtj-item { padding: .7rem .85rem; border: 1px solid var(--gray-200); border-radius: .65rem; background: white; }
            .gmtj-pre { white-space: pre-wrap; font-size: .82rem; line-height: 1.45; color: var(--gray-700); max-height: 22rem; overflow: auto; }
            .dark .gmtj-tabs, .dark .gmtj-stat { background: var(--gray-900); border-color: var(--gray-700); }
            .dark .gmtj-tab-active, .dark .gmtj-item { background: var(--gray-800); }
            .dark .gmtj-value { color: var(--gray-100); }
            @media (max-width: 900px) { .gmtj-grid { grid-template-columns: repeat(2, minmax(0,1fr)); } }
        </style>

        <div
            x-data="{ tab: 'summary' }"
        >
            <nav class="gmtj-tabs" role="tablist">
                @foreach (['summary','research','requirements','roadmap','interviews','application','history'] as $key)
                    <button
                        type="button"
                        class="gmtj-tab"
                        :class="tab === '{{ $key }}' ? 'gmtj-tab-active' : ''"
                        @click="tab = '{{ $key }}'"
                    >
                        {{ __('targets.tabs.'.$key) }}
                    </button>
                @endforeach
            </nav>

            <div x-show="tab === 'summary'" x-cloak>
                <div class="gmtj-grid" style="margin-bottom: 1rem;">
                    <div class="gmtj-stat">
                        <span class="gmtj-label">{{ __('targets.fields.status') }}</span>
                        <span class="gmtj-value"><x-filament::badge :color="$statusColor">{{ $target->status->getLabel() }}</x-filament::badge></span>
                    </div>
                    <div class="gmtj-stat">
                        <span class="gmtj-label">{{ __('targets.stats.readiness') }}</span>
                        <span class="gmtj-value">{{ $target->readiness_index !== null ? number_format($target->readiness_index, 0).' %' : '—' }}</span>
                    </div>
                    <div class="gmtj-stat">
                        <span class="gmtj-label">{{ __('targets.stats.days_left') }}</span>
                        <span class="gmtj-value">{{ $daysLeft !== null ? __('targets.stats.days_value', ['days' => $daysLeft]) : '—' }}</span>
                    </div>
                    <div class="gmtj-stat">
                        <span class="gmtj-label">{{ __('targets.fields.weekly_hours') }}</span>
                        <span class="gmtj-value">{{ $target->weekly_hours !== null ? number_format($target->weekly_hours, 1).' h' : '—' }}</span>
                    </div>
                </div>

                <x-filament::section :heading="__('targets.summary.role')" :description="__('targets.summary.role_description')">
                    <div style="display: grid; gap: .35rem; font-size: .85rem;">
                        <div><strong>{{ __('targets.fields.company_name') }}:</strong> {{ $target->company_name }}</div>
                        <div><strong>{{ __('targets.fields.candidate_profile') }}:</strong> {{ $target->candidateProfile?->name ?? '—' }}</div>
                        <div><strong>{{ __('targets.fields.location') }}:</strong> {{ $target->location ?? '—' }} · {{ $target->work_mode->getLabel() }}</div>
                        <div><strong>{{ __('targets.fields.seniority') }}:</strong> {{ $target->seniority?->getLabel() ?? '—' }} · {{ $target->role_family->getLabel() }}</div>
                        <div><strong>{{ __('targets.fields.process_language') }}:</strong> {{ strtoupper($target->process_language) }}</div>
                        <div><strong>{{ __('targets.fields.target_ready_date') }}:</strong> {{ $target->target_ready_date?->toDateString() ?? '—' }} · <strong>{{ __('targets.fields.application_deadline') }}:</strong> {{ $target->application_deadline?->toDateString() ?? '—' }}</div>
                        <div><strong>{{ __('targets.fields.salary_range') }}:</strong> {{ $target->salary_range ?? '—' }}</div>
                    </div>
                </x-filament::section>

                <x-filament::section :heading="__('targets.summary.job_description')" :description="__('targets.summary.job_description_description')">
                    <div class="gmtj-pre">{{ $target->job_description }}</div>
                </x-filament::section>

                @if (filled($target->known_company_notes))
                    <x-filament::section :heading="__('targets.summary.notes')" :description="__('targets.summary.notes_description')">
                        <div class="gmtj-pre">{{ $target->known_company_notes }}</div>
                    </x-filament::section>
                @endif
            </div>

            <div x-show="tab === 'research'" x-cloak>
                <x-filament::section :heading="__('targets.research.heading')" :description="__('targets.research.description')">
                    @if ($researchReports->isEmpty())
                        <x-filament::empty-state
                            :heading="__('targets.research.empty')"
                            :description="__('targets.research.empty_description')"
                            icon="heroicon-o-magnifying-glass"
                        />
                    @else
                        <div class="gmtj-list">
                            @foreach ($researchReports as $report)
                                <div class="gmtj-item">
                                    <div style="display: flex; justify-content: space-between; gap: .75rem; align-items: flex-start;">
                                        <div>
                                            <div style="font-weight: 650; font-size: .9rem;">{{ $report->kind->getLabel() }}</div>
                                            <div style="font-size: .76rem; color: var(--gray-500);">{{ $report->generated_at?->toDateTimeString() }} · {{ __('targets.research.findings_count', ['count' => $report->findings_count]) }}</div>
                                        </div>
                                        <x-filament::badge :color="$report->status->value === 'reviewed' ? 'success' : 'warning'" size="sm">{{ $report->status->getLabel() }}</x-filament::badge>
                                    </div>
                                    <div class="gmtj-pre" style="margin-top: .45rem; max-height: 8rem;">{{ $report->summary }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-filament::section>
            </div>

            <div x-show="tab === 'requirements'" x-cloak>
                <x-filament::section :heading="__('targets.requirements.heading')" :description="__('targets.requirements.description')">
                    @if ($requirements->isEmpty())
                        <x-filament::empty-state
                            :heading="__('targets.requirements.empty')"
                            :description="__('targets.requirements.empty_description')"
                            icon="heroicon-o-clipboard-document-list"
                        />
                        <div style="margin-top: 1rem; font-size: .82rem; color: var(--gray-500);">{{ __('targets.requirements.next_step') }}</div>
                    @else
                        <table class="gmtj-table">
                            <thead>
                                <tr>
                                    <th>{{ __('targets.requirements.requirement') }}</th>
                                    <th>{{ __('targets.requirements.type') }}</th>
                                    <th>{{ __('targets.requirements.level') }}</th>
                                    <th>{{ __('targets.requirements.gap') }}</th>
                                    <th>{{ __('targets.requirements.strategy') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($requirements as $requirement)
                                    <tr>
                                        <td>{{ $requirement->description }}</td>
                                        <td>{{ $requirement->type->getLabel() }}</td>
                                        <td>{{ $requirement->current_level ?? 0 }} → {{ $requirement->target_level }}</td>
                                        <td>{{ $requirement->gap?->gap_score !== null ? number_format((float) $requirement->gap?->gap_score, 1) : '—' }}</td>
                                        <td>{{ $requirement->gap?->strategy?->getLabel() ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </x-filament::section>
            </div>

            <div x-show="tab === 'roadmap'" x-cloak>
                <x-filament::section :heading="__('targets.roadmap.heading')" :description="__('targets.roadmap.description')">
                    @if ($plan === null)
                        <x-filament::empty-state
                            :heading="__('targets.roadmap.empty')"
                            :description="__('targets.roadmap.empty_description')"
                            icon="heroicon-o-map"
                        />
                        @if ($phaseNames !== [])
                            <div style="margin-top: 1rem; font-size: .82rem; color: var(--gray-600);">
                                <strong>{{ __('targets.roadmap.template_phases') }}:</strong> {{ implode(' · ', $phaseNames) }}
                            </div>
                        @endif
                    @else
                        <div style="font-size: .82rem; color: var(--gray-600); margin-bottom: .7rem;">
                            {{ __('targets.roadmap.version', ['version' => $plan->version]) }} · {{ $plan->status->getLabel() }} · {{ __('targets.roadmap.hours', ['hours' => number_format((float) $plan->weekly_hours, 1)]) }}
                        </div>
                        <div class="gmtj-list">
                            @foreach ($plan->phases->sortBy('order') as $phase)
                                <div class="gmtj-item">
                                    <div style="display: flex; justify-content: space-between; gap: .75rem;">
                                        <div style="font-weight: 650; font-size: .9rem;">{{ $phase->order }}. {{ $phase->name }}</div>
                                        <div style="font-size: .76rem; color: var(--gray-500);">{{ $phase->start_date?->toDateString() }} → {{ $phase->end_date?->toDateString() }}</div>
                                    </div>
                                    <div style="font-size: .78rem; color: var(--gray-600); margin-top: .25rem;">{{ $phase->focus }}</div>
                                    <div style="font-size: .74rem; color: var(--gray-500); margin-top: .3rem;">{{ __('targets.roadmap.tasks_count', ['count' => $phase->tasks->count()]) }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-filament::section>
            </div>

            <div x-show="tab === 'interviews'" x-cloak>
                <div class="gmtj-grid" style="margin-bottom: 1rem;">
                    <div class="gmtj-stat"><span class="gmtj-label">{{ __('targets.interviews.questions') }}</span><span class="gmtj-value">{{ $questions->count() }}</span></div>
                    <div class="gmtj-stat"><span class="gmtj-label">{{ __('targets.interviews.stories') }}</span><span class="gmtj-value">{{ $stories }}</span></div>
                    <div class="gmtj-stat"><span class="gmtj-label">{{ __('targets.interviews.mocks') }}</span><span class="gmtj-value">{{ $mocks }}</span></div>
                    <div class="gmtj-stat"><span class="gmtj-label">{{ __('targets.interviews.coverage') }}</span><span class="gmtj-value">—</span></div>
                </div>
                <x-filament::section :heading="__('targets.interviews.heading')" :description="__('targets.interviews.description')">
                    @if ($questions->isEmpty())
                        <x-filament::empty-state
                            :heading="__('targets.interviews.empty')"
                            :description="__('targets.interviews.empty_description')"
                            icon="heroicon-o-chat-bubble-left-right"
                        />
                    @else
                        <div class="gmtj-list">
                            @foreach ($questions as $question)
                                <div class="gmtj-item">
                                    <div style="font-weight: 600; font-size: .85rem;">{{ $question->question }}</div>
                                    <div style="font-size: .75rem; color: var(--gray-500); margin-top: .2rem;">{{ $question->category->getLabel() }} · {{ $question->difficulty->getLabel() }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-filament::section>
            </div>

            <div x-show="tab === 'application'" x-cloak>
                <x-filament::section :heading="__('targets.application.heading')" :description="__('targets.application.description')">
                    @if ($applications->isEmpty() && $materials->isEmpty())
                        <x-filament::empty-state
                            :heading="__('targets.application.empty')"
                            :description="__('targets.application.empty_description')"
                            icon="heroicon-o-paper-airplane"
                        />
                    @else
                        <div class="gmtj-list">
                            @foreach ($applications as $application)
                                <div class="gmtj-item">
                                    <div style="font-weight: 600;">{{ $application->status->getLabel() }}</div>
                                    <div style="font-size: .75rem; color: var(--gray-500);">{{ __('targets.application.rounds', ['count' => $application->rounds->count()]) }}</div>
                                </div>
                            @endforeach
                            @foreach ($materials as $material)
                                <div class="gmtj-item">
                                    <div style="font-weight: 600;">{{ $material->type->getLabel() }} · v{{ $material->version }}</div>
                                    <div style="font-size: .75rem; color: var(--gray-500);">{{ strtoupper($material->language) }} · {{ $material->status }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-filament::section>
            </div>

            <div x-show="tab === 'history'" x-cloak>
                @if (is_array($target->retrospective))
                    <x-filament::section :heading="__('targets.closure.heading')" :description="__('targets.closure.description')">
                        <div style="display: grid; gap: .6rem; font-size: .82rem;">
                            @if (filled($target->retrospective['what_worked'] ?? null))
                                <div><strong>{{ __('targets.closure.what_worked') }}:</strong> {{ $target->retrospective['what_worked'] }}</div>
                            @endif
                            @if (filled($target->retrospective['what_failed'] ?? null))
                                <div><strong>{{ __('targets.closure.what_failed') }}:</strong> {{ $target->retrospective['what_failed'] }}</div>
                            @endif
                            @if (($target->retrospective['gaps'] ?? []) !== [])
                                <div><strong>{{ __('targets.closure.gaps') }}:</strong> {{ implode(', ', $target->retrospective['gaps']) }}</div>
                            @endif
                            @if (filled($target->retrospective['lessons'] ?? null))
                                <div><strong>{{ __('targets.closure.lessons') }}:</strong> {{ $target->retrospective['lessons'] }}</div>
                            @endif
                        </div>
                    </x-filament::section>
                @endif

                <x-filament::section :heading="__('targets.history.heading')" :description="__('targets.history.description')">
                    @if ($verdicts->isEmpty())
                        <x-filament::empty-state
                            :heading="__('targets.history.empty')"
                            :description="__('targets.history.empty_description')"
                            icon="heroicon-o-clock"
                        />
                    @else
                        <table class="gmtj-table">
                            <thead>
                                <tr>
                                    <th>{{ __('targets.history.period') }}</th>
                                    <th>{{ __('targets.history.verdict') }}</th>
                                    <th>{{ __('targets.history.score') }}</th>
                                    <th>{{ __('targets.history.closed') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($verdicts as $verdict)
                                    <tr>
                                        <td>{{ $verdict->period_type->getLabel() }} · {{ $verdict->period_key }}</td>
                                        <td>{{ $verdict->verdict->getLabel() }}</td>
                                        <td>{{ number_format($verdict->score, 2) }}</td>
                                        <td>{{ $verdict->closed_at?->toDateTimeString() ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </x-filament::section>
            </div>
        </div>
    @endif
</x-filament-panels::page>
