<x-filament-panels::page>
    @php
        $items = $history[0]['items'] ?? [];
        $previous = $history[1]['items'] ?? [];
        $warnings = fn ($rows) => count(array_filter($rows, fn ($r) => !empty($r['issues'])));
        $stamp = fn ($ts) => (new DateTimeImmutable('@'.$ts))->setTimezone(new DateTimeZone('Europe/Sofia'))->format('d.m.Y H:i');
        $trend = array_reverse(array_slice($history, 0, 14));
    @endphp
    <x-filament::section>
        <x-slot name="heading">Google Search Console · taketwostudio1603.com</x-slot>
        @if (isset($gsc['warning']))
            <p role="status">{{ $gsc['warning'] }}</p>
        @endif
        @if (isset($gsc['at']))
            <p>{{ $gsc['startDate'] }} - {{ $gsc['endDate'] }} · последно обновяване {{ $stamp($gsc['at']) }}</p>
            <p class="text-sm">Уеб търсене · основен сайт и www без /ardes/ · обобщение по страници</p>
            @forelse ($gsc['total'] as $row)
                <p class="font-semibold">{{ $row['clicks'] }} клика · {{ $row['impressions'] }} импресии · CTR {{ round(100*$row['ctr'], 2) }}% · средна позиция {{ round($row['position'], 1) }}</p>
            @empty
                <p>Няма данни за периода.</p>
            @endforelse
            @foreach (['query'=>'Заявки','page'=>'Страници'] as $group=>$label)
                <details class="mt-3 overflow-x-auto">
                    <summary class="cursor-pointer">{{ $label }} · топ 10 по кликове</summary>
                    <table class="w-full text-left text-sm">
                        <thead><tr><th>{{ $label }}</th><th>Кликове</th><th>Импресии</th><th>CTR</th><th>Позиция</th></tr></thead>
                        <tbody>
                            @foreach ($gsc[$group] as $row)
                                <tr><td class="break-all">{{ $row['keys'][0] }}</td><td>{{ $row['clicks'] }}</td><td>{{ $row['impressions'] }}</td><td>{{ round(100*$row['ctr'],2) }}%</td><td>{{ round($row['position'],1) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </details>
            @endforeach
        @endif
    </x-filament::section>
    <x-filament::section>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <strong>Тестова среда · {{ request()->getHost() }}</strong>
                <p class="text-sm">{{ $history ? 'Последна проверка на '.$stamp($history[0]['time']).' ч.' : 'Все още няма записан отчет.' }}</p>
            </div>
            @if ($history)
                <x-filament::button color="gray" wire:click="downloadHistory">Изтегли историята (JSON)</x-filament::button>
            @endif
            <x-filament::button wire:click="scan" wire:loading.attr="disabled" wire:target="scan">
                <span wire:loading.remove wire:target="scan">Провери сега</span>
                <span wire:loading wire:target="scan">Проверявам адресите…</span>
            </x-filament::button>
        </div>
        <p role="status">{{ $failed ? 'Няма достъп до историята. Провери SQLite и правата за запис.' : $message }}</p>
    </x-filament::section>

    @if ($items)
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px">
            @foreach (['Проверени адреси' => count($items), 'HTTP 200' => count(array_filter($items, fn ($r) => $r['code'] === 200)), 'За преглед' => $warnings($items), 'Коригирани адреси' => count(array_filter($previous, fn ($r,$p) => $r['issues'] && isset($items[$p]) && !$items[$p]['issues'], ARRAY_FILTER_USE_BOTH))] as $label => $value)
                <x-filament::section>
                    <p class="text-sm">{{ $label }}</p>
                    <strong style="font-size:2rem">{{ $value }}</strong>
                </x-filament::section>
            @endforeach
        </div>
        <x-filament::section heading="Адреси за преглед · последни 14 проверки">
            <div style="display:flex;align-items:end;gap:12px;overflow:auto">
                @foreach ($trend as $point)
                    @php $n = $warnings($point['items']); @endphp
                    <div title="{{ $stamp($point['time']) }}" style="text-align:center;min-width:52px">
                        <strong>{{ $n }}</strong>
                        <div style="height:{{ 3 + round(85*$n/max(1,count($point['items']))) }}px;background:{{ $n ? '#d97706' : '#059669' }};border-radius:4px"></div>
                        <small>{{ substr($stamp($point['time']),0,5) }}</small>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
        <x-filament::section heading="Достъп на роботи според robots.txt">
            @forelse (($items['/robots.txt']['bots'] ?? []) as $bot => $state)
                <p><strong>{{ $bot }}</strong> · {{ $state }}</p>
            @empty
                <p>Липсват данни за правилата.</p>
            @endforelse
            <p class="text-sm mt-4">Проверяваме само общите забрани. Достъпът и наличието на llms.txt не доказват цитиране в AI отговори.</p>
        </x-filament::section>
        <x-filament::section heading="Резултати и препоръки">
            @foreach (collect($items)->sortByDesc(fn ($row) => count($row['issues'])) as $path => $row)
                @php $old = $previous[$path] ?? null; @endphp
                <details style="padding:12px 0;border-bottom:1px solid #8884" @if($row['issues']) open @endif>
                    <summary style="cursor:pointer;overflow-wrap:anywhere">
                        <strong>{{ $path }}</strong> · {{ $row['code'] ?: 'Без отговор' }} ·
                        {{ $row['issues'] ? 'За преглед' : 'OK' }}
                        @if ($old && $old !== $row) · Промяна @endif
                    </summary>
                    @foreach ($row['issues'] as $issue)
                        <p class="mt-2"><strong>{{ $issue }}</strong></p>
                    @endforeach
                    @foreach (['title'=>'Заглавие','description'=>'Описание','h1'=>'H1'] as $field=>$label)
                        @if (isset($row[$field]))
                            <p class="text-sm mt-2">{{ $label }} · {{ $row[$field] ?: 'Липсва' }}</p>
                        @endif
                    @endforeach
                    @if (isset($row['draft']))
                        <p class="mt-2"><strong>Чернова за преглед</strong></p>
                        @if (!$row['title']) <p>{{ $row['draft'] }}</p> @endif
                        @if (!$row['description']) <p>{{ $row['draft_description'] }}</p> @endif
                    @endif
                    @if ($old && $old !== $row)
                        <p class="text-sm mt-2">Преди · {{ $old['code'] }} · {{ implode(' ', $old['issues']) ?: 'OK' }}</p>
                    @endif
                </details>
            @endforeach
        </x-filament::section>
        <x-filament::section heading="История · последни 30 проверки" collapsible collapsed>
            @foreach ($history as $point)
                <p>{{ $stamp($point['time']) }} · {{ $warnings($point['items']) }} от {{ count($point['items']) }} адреса за преглед</p>
            @endforeach
        </x-filament::section>
    @endif
</x-filament-panels::page>
