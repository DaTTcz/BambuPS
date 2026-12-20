<div class="space-y-4">

    {{-- Detail vybrané podložky --}}
    @if($currentPlate)
        <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-2">
                {{-- Levý sloupec: náhled + rychlé akce --}}
                <div>
                {{-- Náhled --}}
                <div class="bg-gray-50 overflow-hidden" style="height: 360px;">
                    @if(!empty($currentPlate['thumbnail_path']))
                        <img src="{{ route('file.plate.thumbnail', ['id' => $file->id, 'plateIndex' => $currentPlate['index']]) }}"
                            class="w-full h-full object-contain p-3"
                            alt="Podložka {{ $currentPlate['index'] }}">
                    @else
			<div class="w-full h-full flex items-center justify-center bg-gray-50">
                            @if(str_ends_with(strtolower($file->original_name), '.gcode'))
                                <img src="/images/gcode-placeholder.png" class="w-full h-full object-contain p-6 opacity-90">
                            @else
                                <span class="text-6xl">🗂️</span>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Rychlé akce se souborem --}}
                <div class="flex items-center justify-center gap-2 px-4 py-3 border-t border-gray-100 dark:border-bambu-dark-4">
                    <a href="{{ route('file.download', $file->id) }}"
                        class="flex items-center space-x-1.5 px-3 py-1.5 text-sm bg-gray-100 dark:bg-bambu-dark-3 hover:bg-gray-200 dark:hover:bg-bambu-dark-4 text-gray-700 dark:text-bambu-text rounded-lg">
                        <span>⬇️</span><span>Stáhnout</span>
                    </a>
                    <button wire:click="reparseCurrentFile" wire:loading.attr="disabled" wire:target="reparseCurrentFile"
                        class="flex items-center space-x-1.5 px-3 py-1.5 text-sm bg-gray-100 dark:bg-bambu-dark-3 hover:bg-gray-200 dark:hover:bg-bambu-dark-4 text-gray-700 dark:text-bambu-text rounded-lg disabled:opacity-50">
                        <span wire:loading.remove wire:target="reparseCurrentFile">🔄</span>
                        <span wire:loading wire:target="reparseCurrentFile" class="animate-spin">⏳</span>
                        <span>Přeparsovat</span>
                    </button>
                    <button wire:click="startRename"
                        class="flex items-center space-x-1.5 px-3 py-1.5 text-sm bg-gray-100 dark:bg-bambu-dark-3 hover:bg-gray-200 dark:hover:bg-bambu-dark-4 text-gray-700 dark:text-bambu-text rounded-lg">
                        <span>✏️</span><span>Přejmenovat</span>
                    </button>
                    <button wire:click="$set('showMoveModal', true)"
                        class="flex items-center space-x-1.5 px-3 py-1.5 text-sm bg-gray-100 dark:bg-bambu-dark-3 hover:bg-gray-200 dark:hover:bg-bambu-dark-4 text-gray-700 dark:text-bambu-text rounded-lg">
                        <span>📂</span><span>Přesunout</span>
                    </button>
                    <button wire:click="$set('showDeleteModal', true)"
                        class="flex items-center space-x-1.5 px-3 py-1.5 text-sm bg-red-100 dark:bg-red-900/30 hover:bg-red-200 text-red-700 dark:text-red-400 rounded-lg">
                        <span>🗑️</span><span>Smazat</span>
                    </button>
                </div>
                </div>

                {{-- Info --}}
                <div class="p-6 flex flex-col justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">{{ $file->original_name }}</h2>
                        <p class="text-sm text-gray-500 mb-4">
                            Podložka #{{ $currentPlate['index'] }}
                            @if(!empty($currentPlate['objects']))
                                {{-- Stejné objekty sloučit: "A.stl ×8" / "A.stl ×2, B.stl ×3" --}}
                                · {{ collect($currentPlate['objects'])->countBy()->map(fn ($n, $name) => $n > 1 ? "{$name} ×{$n}" : $name)->implode(', ') }}
                            @endif
                        </p>

			<div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
                            @if(!empty($currentPlate['print_time_seconds']))
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-400">Čas tisku</p>
                                    <p class="text-sm font-semibold text-gray-700 mt-0.5">⏱ {{ gmdate('H:i:s', $currentPlate['print_time_seconds']) }}</p>
                                </div>
                            @endif
                            @if(!empty($currentPlate['filament_used_g']))
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-400">Filament</p>
                                    <p class="text-sm font-semibold text-gray-700 mt-0.5">🧵 {{ $currentPlate['filament_used_g'] }}g · {{ $currentPlate['filament_used_m'] }}m</p>
                                    @if(!empty($currentPlate['filament_changes']))
                                        @php $wasteG = round(($currentPlate['waste_flush_g'] ?? 0) + ($currentPlate['waste_tower_g'] ?? 0)); @endphp
                                        <p class="text-xs text-gray-400 mt-0.5"
                                            title="Proplach {{ $currentPlate['waste_flush_g'] ?? 0 }} g · čistící věž {{ $currentPlate['waste_tower_g'] ?? 0 }} g">
                                            🔄 {{ $currentPlate['filament_changes'] }} výměn · odpad ~{{ $wasteG }} g
                                            ({{ $currentPlate['filament_used_g'] > 0 ? round($wasteG / $currentPlate['filament_used_g'] * 100) : 0 }} %)
                                        </p>
                                    @endif
                                </div>
                            @endif
                            @if(!empty($currentPlate['nozzle_diameter']))
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-400">Tryska</p>
                                    <p class="text-sm font-semibold text-gray-700 mt-0.5">⌀ {{ $currentPlate['nozzle_diameter'] }}mm</p>
                                </div>
                            @endif
			    @if(!empty($currentPlate['layer_height']))
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-400">Výška vrstvy</p>
				    <p class="text-sm font-semibold text-gray-700 mt-0.5">📏 {{ $file->metadata['layer_height'] ?? $currentPlate['layer_height'] }}mm
                                        <span class="text-xs text-gray-400 font-normal">/ první vrstva {{ $currentPlate['layer_height'] }}mm</span>
                                    </p>
                                </div>
                            @endif
                            @if(!empty($currentPlate['total_layer_num']))
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-400">Počet vrstev</p>
                                    <p class="text-sm font-semibold text-gray-700 mt-0.5">🔢 {{ $currentPlate['total_layer_num'] }}</p>
                                </div>
                            @endif
                            @php
                                $sizeX = $currentPlate['size_x'] ?? $file->metadata['size_x'] ?? null;
                                $sizeY = $currentPlate['size_y'] ?? $file->metadata['size_y'] ?? null;
                                $sizeZ = $currentPlate['max_z_height'] ?? $file->metadata['max_z_height'] ?? null;
                                $mm    = fn ($v) => rtrim(rtrim(number_format((float) $v, 1, ',', ''), '0'), ',');
                            @endphp
                            @if($sizeX && $sizeY && $sizeZ)
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-400">Rozměry (X × Y × Z)</p>
                                    <p class="text-sm font-semibold text-gray-700 mt-0.5">📦 {{ $mm($sizeX) }} × {{ $mm($sizeY) }} × {{ $mm($sizeZ) }} mm</p>
                                </div>
                            @elseif($sizeZ)
                                {{-- .bgcode: půdorys neznáme, jen výšku --}}
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-400">Výška modelu</p>
                                    <p class="text-sm font-semibold text-gray-700 mt-0.5">📦 {{ $mm($sizeZ) }} mm</p>
                                </div>
                            @endif
                            @php
                                $nzTemp    = $currentPlate['nozzle_temp'] ?? $file->metadata['nozzle_temp'] ?? null;
                                $nzInitial = $currentPlate['nozzle_temp_initial_layer'] ?? $file->metadata['nozzle_temp_initial_layer'] ?? null;
                            @endphp
                            @if(!empty($nzTemp))
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-400">Teplota trysky</p>
                                    <p class="text-sm font-semibold text-gray-700 mt-0.5">🌡️ {{ $nzTemp }}°C
                                        @if(!empty($nzInitial))
                                            <span class="text-xs text-gray-400 font-normal">/ první vrstva {{ $nzInitial }}°C</span>
                                        @endif
                                    </p>
                                </div>
                            @endif
                            @if(!empty($file->metadata['bed_temp']))
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-400">Teplota podložky</p>
                                    <p class="text-sm font-semibold text-gray-700 mt-0.5">🟠 {{ $file->metadata['bed_temp'] }}°C
                                        <span class="text-xs text-gray-400 font-normal">/ první vrstva {{ $file->metadata['bed_temp_initial_layer'] ?? $file->metadata['bed_temp'] }}°C</span>
                                    </p>
                                </div>
                            @endif
                            @if(!empty($file->metadata['infill_density']))
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-400">Výplň</p>
                                    <p class="text-sm font-semibold text-gray-700 mt-0.5">◼ {{ $file->metadata['infill_density'] }}
                                        @if(!empty($file->metadata['infill_pattern'])) · {{ $file->metadata['infill_pattern'] }}@endif
                                    </p>
                                </div>
                            @endif
                            @if(!empty($file->metadata['slicer']))
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-400">Slicer</p>
                                    <p class="text-sm font-semibold text-gray-700 mt-0.5 truncate" title="{{ $file->metadata['slicer'] }}">🧩 {{ $file->metadata['slicer'] }}</p>
                                </div>
                            @endif
                            @if(!empty($file->metadata['print_profile']))
                                <div class="bg-gray-50 rounded-lg p-3 col-span-2">
                                    <p class="text-xs text-gray-400">Profil tisku</p>
                                    <p class="text-sm font-semibold text-gray-700 mt-0.5 truncate">{{ $file->metadata['print_profile'] }}</p>
                                </div>
                            @endif

			    @if(!empty($file->metadata['printer_model']))
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-400">Tiskárna</p>
                                    <p class="text-sm font-semibold text-gray-700 mt-0.5 truncate">{{ $file->metadata['printer_model'] }}</p>
                                </div>
                            @endif
			    @if(!empty($file->metadata['spiral_mode']) && $file->metadata['spiral_mode'])
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-400">Režim tisku</p>
                                    <p class="text-sm font-semibold text-gray-700 mt-0.5">🏺 Vázový režim</p>
                                </div>
                            @endif
                            @if(!empty($currentPlate['support_used']) && $currentPlate['support_used'])
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-400">Podpory</p>
                                    <p class="text-sm font-semibold text-gray-700 mt-0.5">🏗️ {{ $file->metadata['support_type'] ?? 'Ano' }}</p>
                                </div>
                            @endif

                        </div>

                        @if(!empty($currentPlate['filaments']))
                            <div class="mb-4">
                                @php
                                    $plateWaste = round(($currentPlate['waste_flush_g'] ?? 0) + ($currentPlate['waste_tower_g'] ?? 0), 1);
                                    $plateTotal = (float) ($currentPlate['filament_used_g'] ?? 0);
                                    $g = fn ($v) => rtrim(rtrim(number_format((float) $v, 1, ',', ' '), '0'), ',');
                                @endphp
                                <div class="flex items-baseline justify-between gap-2 mb-2">
                                    <p class="text-xs text-gray-400">Filamenty</p>
                                    @if($plateWaste > 0 && $plateTotal > 0)
                                        <p class="text-xs text-gray-500 text-right">
                                            celkem {{ $g($plateTotal) }} g =
                                            <span class="text-gray-700 font-medium">model {{ $g(max(0, $plateTotal - $plateWaste)) }} g</span>
                                            + <span class="text-amber-600 font-medium" title="Proplach {{ $g($currentPlate['waste_flush_g'] ?? 0) }} g · čistící věž {{ $g($currentPlate['waste_tower_g'] ?? 0) }} g">odpad {{ $g($plateWaste) }} g</span>
                                        </p>
                                    @endif
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($currentPlate['filaments'] as $filament)
                                        <div class="flex items-center space-x-1.5 bg-gray-50 rounded-lg px-2 py-1">
                                            <div class="w-4 h-4 rounded-full border border-gray-200 shrink-0"
                                                style="background-color: {{ $filament['color'] }}"></div>
                                            <span class="text-xs text-gray-500">
                                                {{ $filament['type'] }} · {{ $filament['used_g'] }}g
                                                @if(!empty($filament['used_m'])) · {{ $filament['used_m'] }}m @endif
                                                @if(!empty($filament['waste_g']) && !empty($filament['used_g']))
                                                    {{-- Barvy jako v souhrnu: celkem šedě, model zvýrazněně, odpad oranžově --}}
                                                    <span class="block">
                                                        <span class="text-gray-700 font-medium">model {{ $g(max(0, $filament['used_g'] - $filament['waste_g'])) }} g</span>
                                                        <span class="text-gray-400">·</span>
                                                        <span class="text-amber-600 font-medium">odpad {{ $g($filament['waste_g']) }} g</span>
                                                    </span>
                                                @endif
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

		    {{-- Tlačítka --}}
                    <div class="space-y-2">
                        @if(!empty($currentPlate['has_gcode']) && $currentPlate['has_gcode'])
                            @foreach($printers as $printer)
                                <div class="flex space-x-2">
                                    <a href="{{ route('file.download', $file->id) }}"
                                        title="Stáhnout soubor do počítače"
                                        class="flex-1 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-xl transition-colors flex items-center justify-center">
                                        ⬇️ Stáhnout
                                    </a>
                                    <button wire:click="uploadToPrinter({{ $printer->id }})"
                                        title="Odeslat soubor do tiskárny bez spuštění tisku"
                                        class="flex-1 py-2.5 bg-blue-100 hover:bg-blue-200 text-blue-700 font-medium rounded-xl transition-colors">
                                        📤Odeslat
                                    </button>
                                    <button wire:click="openPrintDialog({{ $printer->id }})"
                                        title="Odeslat soubor a spustit tisk na {{ $printer->name }}"
                                        class="flex-1 py-2.5 bg-green-600 hover:bg-green-700 text-white font-medium rounded-xl transition-colors">
                                        🖨 Tisknout
                                    </button>
                                </div>
                            @endforeach
                        @else
                            <div class="w-full py-2.5 bg-gray-100 text-gray-400 font-medium rounded-xl text-center text-sm">
                                Bez G-code
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Výběr podložky --}}
    @if(count($plates) > 1)
        <div>
            <p class="text-xs text-gray-400 mb-2">Vyberte podložku</p>
            <div class="flex flex-wrap gap-2">
                @foreach($plates as $plate)
                    <button wire:click="selectPlate({{ $plate['index'] }})"
                        class="relative rounded-xl overflow-hidden border-2 transition-all
                            {{ $selectedPlate === $plate['index'] ? 'border-blue-500 shadow-md' : 'border-gray-200 hover:border-gray-300' }}"
                        style="width: 110px; height: 110px;">
                        @if(!empty($plate['thumbnail_path']))
                            <img src="{{ route('file.plate.thumbnail', ['id' => $file->id, 'plateIndex' => $plate['index']]) }}"
                                class="w-full h-full object-contain bg-gray-50"
                                alt="Podložka {{ $plate['index'] }}">
                        @else
                            <div class="w-full h-full bg-gray-50 flex items-center justify-center">
                                <span class="text-2xl">🗂️</span>
                            </div>
                        @endif
                        <div class="absolute bottom-0 left-0 right-0 bg-black bg-opacity-40 text-white text-xs text-center py-0.5">
                            #{{ $plate['index'] }}
                        </div>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Historie tisku tohoto souboru --}}
    @php $ph = $this->printHistory; @endphp
    <div class="bg-white dark:bg-bambu-dark-2 border border-gray-200 dark:border-bambu-dark-4 rounded-xl overflow-hidden">
        <div class="px-4 py-3 flex items-center justify-between gap-3 border-b border-gray-100 dark:border-bambu-dark-4">
            <div class="flex items-center flex-wrap gap-x-3 gap-y-1">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-bambu-text">🕘 Historie tisku</h3>
                @if($ph['total'] > 0)
                    <span class="text-xs text-gray-500 dark:text-bambu-text-dim">
                        Vytištěno <strong class="text-gray-700 dark:text-bambu-text">{{ $ph['total'] }}×</strong>
                        – ✅ {{ $ph['finished'] }} · ❌ {{ $ph['failed'] }} · ⏹ {{ $ph['cancelled'] }}
                        @if($ph['running'] > 0) · <span class="text-blue-600 dark:text-blue-300">● právě se tiskne</span>@endif
                    </span>
                @endif
            </div>
            @if($ph['total'] > 5)
                <a href="{{ route('history', ['soubor' => $file->id, 'obdobi' => 'all']) }}"
                    class="text-xs font-medium text-green-700 dark:text-bambu-green hover:underline shrink-0">Zobrazit vše →</a>
            @endif
        </div>

        @if($ph['total'] === 0)
            <p class="px-4 py-4 text-sm text-gray-400 dark:text-bambu-text-dim">Tenhle soubor se zatím netiskl.</p>
        @else
            <div class="divide-y divide-gray-100 dark:divide-bambu-dark-4">
                @foreach($ph['recent'] as $job)
                    @php
                        $badge = match ($job->status) {
                            'finished'  => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-bambu-green',
                            'failed'    => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
                            'running'   => 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300',
                            default     => 'bg-gray-100 dark:bg-bambu-dark-3 text-gray-600 dark:text-bambu-text-dim',
                        };
                    @endphp
                    <div wire:key="fph-{{ $job->id }}" class="px-4 py-2 flex items-center gap-3 text-xs">
                        @if($job->snapshot_path)
                            <a href="{{ route('history.snapshot', $job->id) }}" target="_blank" class="w-10 h-8 shrink-0 rounded overflow-hidden bg-gray-100 dark:bg-bambu-dark-3 cursor-zoom-in"
                                x-data x-on:click="if (!$event.ctrlKey && !$event.metaKey) { $event.preventDefault(); $dispatch('open-lightbox', { src: @js(route('history.snapshot', $job->id)), title: @js($job->started_at?->local()->format('d.m.Y H:i') . ' · ' . ($job->printer?->name ?? $job->printer_name ?? '')) }) }">
                                <img src="{{ route('history.snapshot', $job->id) }}" loading="lazy" class="w-full h-full object-cover" alt="snímek">
                            </a>
                        @else
                            <span class="w-10 h-8 shrink-0 rounded bg-gray-100 dark:bg-bambu-dark-3 flex items-center justify-center">🖨️</span>
                        @endif
                        <span class="text-gray-700 dark:text-bambu-text w-28 shrink-0">{{ $job->started_at?->local()->format('d.m.Y H:i') ?? '–' }}</span>
                        <span class="text-gray-500 dark:text-bambu-text-dim truncate flex-1 min-w-0">
                            {{ $job->printer?->name ?? $job->printer_name ?? '–' }}
                            @if($job->plate_index && count($plates) > 1) · deska {{ $job->plate_index }} @endif
                            @if($job->overrides)
                                <span class="block truncate text-amber-600 dark:text-amber-400" title="{{ implode(' | ', $job->overrides) }}">✏️ {{ implode(' · ', $job->overrides) }}</span>
                            @endif
                        </span>
                        <span class="text-gray-500 dark:text-bambu-text-dim shrink-0 hidden sm:inline">
                            ⏱ {{ \App\Models\PrintJob::formatSeconds($job->duration) }}
                            @if($job->status !== 'finished' && $job->progress !== null) · {{ $job->progress }} % @endif
                        </span>
                        <span class="shrink-0 px-2 py-0.5 rounded-full font-medium {{ $badge }}">{{ $job->status_label }}</span>
                        @if($job->printer_id && !$job->isOpen())
                            <button type="button" wire:click="reprint({{ $job->id }})" title="Tisknout znovu se stejným nastavením"
                                class="shrink-0 px-2 py-0.5 rounded-lg bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-bambu-green hover:bg-green-100 dark:hover:bg-green-900/40 font-medium">🔁 Znovu</button>
                        @else
                            <span class="shrink-0 w-16"></span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Dialog tisku --}}
    @if($showPrintDialog && $dialogPrinter)
        <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
	    <div class="bg-white rounded-xl shadow-xl mx-4 overflow-y-auto" style="max-height: 90vh; width: 580px; max-width: calc(100vw - 32px);">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-semibold text-gray-900">🖨 Nastavení tisku</h3>
                        <p class="text-xs text-gray-400 mt-0.5">{{ $dialogPrinter->name }} · Podložka #{{ $selectedPlate }}</p>
                    </div>
                    <button wire:click="closePrintDialog" class="text-gray-400 hover:text-gray-600 text-xl">✕</button>
                </div>

                <div class="p-6 space-y-5">

                    {{-- AMS mapování --}}
                    @if(!empty($amsMapping))
                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Mapování filamentů → AMS</p>
                            <div class="space-y-2">
                                @foreach($amsMapping as $i => $mapping)
                                    @php
                                        $plates       = $file->metadata['plates'] ?? [];
                                        $plate        = collect($plates)->firstWhere('index', $selectedPlate);
                                        $filament     = $plate['filaments'][$i] ?? null;
                                        $amsUnits     = $dialogPrinter->status['ams']['ams'] ?? [];
                                        $selectedTray = null;
                                        $selectedAu   = null;
                                        foreach ($amsUnits as $au) {
                                            foreach ($au['tray'] as $t) {
                                                if ($au['id'] == $mapping['ams'] && $t['id'] == $mapping['slot']) {
                                                    $selectedTray = $t;
                                                    $selectedAu   = $au;
                                                }
                                            }
                                        }
                                    @endphp
                                    @if($filament)
                                        <div class="space-y-1">
                                            {{-- Řádek filametu --}}
                                            <div class="flex items-center space-x-2">
                                                <div class="flex items-center space-x-1.5 w-24 shrink-0">
                                                    <div class="w-5 h-5 rounded-full border border-gray-200 shrink-0"
                                                        style="background-color: {{ $filament['color'] }}"></div>
                                                    <span class="text-xs text-gray-600 truncate">{{ $filament['type'] }}</span>
                                                </div>
                                                <span class="text-gray-300 text-xs">→</span>
                                                @if($selectedTray)
                                                    <div class="flex items-center space-x-1.5 flex-1">
                                                        <div class="w-5 h-5 rounded-full border border-gray-200 shrink-0"
                                                            style="background-color: #{{ substr($selectedTray['tray_color'], 0, 6) }}"></div>
                                                        <span class="text-xs text-gray-600">
                                                            AMS{{ (int)$selectedAu['id']+1 }} / Slot {{ (int)$selectedTray['id']+1 }}
                                                            – {{ $selectedTray['tray_type'] ?: 'PLA' }}
                                                        </span>
                                                    </div>
                                                @endif
                                                <div class="flex space-x-1 ml-auto">
                                                    @foreach($amsUnits as $amsUnit)
                                                        <button wire:click="selectAmsFor({{ $i }}, {{ $amsUnit['id'] }})"
                                                            class="px-2 py-1 text-xs rounded-lg font-medium transition-colors
                                                                {{ $selectingAmsForFilament === $i && $selectingAmsUnit === (int)$amsUnit['id'] ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                                                            AMS{{ (int)$amsUnit['id']+1 }}
                                                        </button>
                                                    @endforeach
                                                </div>
                                            </div>

                                            {{-- Popup výběr slotu --}}
                                            @if($selectingAmsForFilament === $i && $selectingAmsUnit !== null)
                                                <div class="bg-gray-50 rounded-xl p-3 border border-gray-200 mt-1">
                                                    @foreach($amsUnits as $amsUnit)
                                                        @if((int)$amsUnit['id'] === $selectingAmsUnit)
							    <div style="display: inline-flex; flex-wrap: wrap; gap: 8px; max-width: 100%;">
                                                                @foreach($amsUnit['tray'] as $tray)
                                                                    @php
                                                                        $trayColor  = $tray['tray_color'] ?? '00000000';
                                                                        $isEmpty    = $trayColor === '00000000';
                                                                        $colorHex   = '#' . substr($trayColor, 0, 6);
                                                                        $isSelected = $mapping['ams'] == $amsUnit['id'] && $mapping['slot'] == $tray['id'];
                                                                    @endphp
								    @if(!$isEmpty)
                                                                        <button wire:click="setAmsSlot({{ $i }}, {{ $amsUnit['id'] }}, {{ $tray['id'] }})"
                                                                            style="width: 120px; display: flex; align-items: center; gap: 6px; padding: 6px 10px; border-radius: 8px; border: 2px solid {{ $isSelected ? '#1DB954' : '#4B5563' }}; background: {{ $isSelected ? '#162420' : '#374151' }}; font-size: 12px; cursor: pointer; color: #E6EDF3;">
                                                                            <div style="width: 16px; height: 16px; border-radius: 50%; border: 1px solid #6B7280; background-color: {{ $colorHex }}; flex-shrink: 0;"></div>
                                                                            <span>Slot {{ (int)$tray['id']+1 }}</span>
                                                                            <span style="color: #9ca3af;">{{ $tray['tray_type'] ?: '?' }}</span>
                                                                            @if($isSelected)<span style="color: #1DB954;">✓</span>@endif
                                                                        </button>
                                                                    @else
                                                                        <div style="width: 120px; display: flex; align-items: center; gap: 6px; padding: 6px 10px; border-radius: 8px; border: 2px solid #374151; font-size: 12px; color: #6B7280; background: #2D3748;">
                                                                            <div style="width: 16px; height: 16px; border-radius: 50%; background: #4B5563; border: 1px solid #6B7280; flex-shrink: 0;"></div>
                                                                            <span>Slot {{ (int)$tray['id']+1 }}</span>
                                                                        </div>
                                                                    @endif
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            @endif

                                            {{-- Varování o materiálu --}}
                                            @if(!empty($mapping['material_warning']))
                                                <div class="mt-1 text-xs text-orange-600 flex items-center space-x-1">
                                                    <span>⚠️</span>
                                                    <span>V AMS nebyl nalezen slot s materiálem {{ $filament['type'] ?? '' }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Objekty na desce - vynechání před tiskem --}}
                    @php
                        $dlgObjects = $this->plateObjects;
                        $dlgCanSkip = $dlgObjects && \App\Models\Printer::find($printPrinterId)?->supports(\App\Printers\Capability::SKIP_OBJECTS);
                    @endphp
                    @if($dlgCanSkip)
                        {{-- Sbalené, ať zbytečně nenatahuje okno; otevřené, když už je něco vynechané --}}
                        <div class="mb-5 rounded-lg border border-gray-200 dark:border-bambu-dark-4"
                            x-data="{ open: {{ $skipObjects ? 'true' : 'false' }} }">
                            <button type="button" x-on:click="open = !open" class="w-full px-3 py-2 flex items-center justify-between text-left">
                                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Objekty na desce</span>
                                <span class="text-xs {{ $skipObjects ? 'text-amber-600 font-medium' : 'text-gray-400' }}">
                                    Tisknout {{ count($dlgObjects) - count($skipObjects) }} z {{ count($dlgObjects) }}
                                    <span class="ml-1 text-gray-400" x-text="open ? '▲' : '▼'"></span>
                                </span>
                            </button>
                            <div x-show="open" x-cloak class="px-3 pb-3">
                                @include('livewire.partials.object-map', [
                                    'objects' => $dlgObjects,
                                    'bed'     => $file->metadata['bed_size'] ?? [256, 256],
                                    'skipped' => $skipObjects,
                                    'action'  => 'toggleSkipObject',
                                ])
                                <p class="text-xs text-gray-400 mt-1">Kliknutím na objekt ho vynecháš. Do tiskárny se pošle upravená kopie souboru bez vynechaných objektů, originál zůstane beze změny.</p>
                            </div>
                        </div>
                    @endif

                    {{-- Nastavení tisku --}}
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Volby tisku</p>
                            <button wire:click="saveAsDefaults"
                                class="text-xs text-blue-600 hover:text-blue-800 px-2 py-1 bg-blue-50 rounded-lg">
                                💾 Uložit jako výchozí
                            </button>
                        </div>

                        @if(!empty($file->metadata['bed_temp_options']))
                            <div class="bg-gray-50 rounded-lg px-3 py-2 mb-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-600">Typ podložky</span>
                                    <select wire:model.live="selectedBedPlate" class="border border-gray-300 rounded-lg px-2 py-1 text-sm bg-white">
                                        @foreach($file->metadata['bed_temp_options'] as $plateLabel => $temps)
                                            <option value="{{ $plateLabel }}">{{ $plateLabel }} ({{ $temps['initial'] }}°C)</option>
                                        @endforeach
                                    </select>
                                </div>
                                @if($selectedBedPlate !== ($file->metadata['bed_type_canonical'] ?? $file->metadata['bed_type'] ?? ''))
                                    <p class="text-xs text-amber-600 mt-1">
                                        @php
                                            $fromTex = stripos($file->metadata['bed_type_canonical'] ?? $file->metadata['bed_type'] ?? '', 'textured') !== false;
                                            $toTex   = stripos($selectedBedPlate, 'textured') !== false;
                                        @endphp
                                        ⚠️ Jiná podložka, než pro kterou byl soubor naslicovaný ({{ $file->metadata['bed_type'] ?? '?' }}) - appka v kopii souboru změní teplotu podložky{{ $toTex && !$fromTex ? ', přidá pevnou korekci výšky pro Textured PEI (stejnou jako Bambu)' : '' }}{{ $fromTex && !$toTex ? ', odebere korekci výšky pro Textured PEI' : '' }} a před tiskem podložku změří.
                                    </p>
                                @endif
                            </div>
                        @endif

                        {{-- Teplota trysky --}}
                        @if(!empty($nozzleTemps))
                            @php
                                $dlgPlate     = collect($file->metadata['plates'] ?? [])->firstWhere('index', $selectedPlate);
                                $dlgFilaments = array_values($dlgPlate['filaments'] ?? []);
                            @endphp
                            <div class="bg-gray-50 rounded-lg px-3 py-2 mb-2 space-y-1.5">
                                @foreach($nozzleTemps as $i => $t)
                                    @php
                                        $f       = $dlgFilaments[$i] ?? null;
                                        $changed = (int) $t['new_initial'] !== (int) $t['initial'] || (int) $t['new_other'] !== (int) $t['other'];
                                    @endphp
                                    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1" wire:key="nozzle-{{ $i }}">
                                        <span class="text-sm text-gray-600 flex items-center gap-1.5 min-w-0">
                                            🌡️ Tryska
                                            @if(count($nozzleTemps) > 1 && $f)
                                                <span class="w-3.5 h-3.5 rounded-full border border-gray-200 shrink-0" style="background-color: {{ $f['color'] }}"></span>
                                                <span class="text-xs text-gray-500 truncate">{{ $f['type'] }}</span>
                                            @endif
                                        </span>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <label class="text-xs text-gray-500">1. vrstva</label>
                                            <input type="number" min="150" max="350" step="1"
                                                wire:model.live.debounce.400ms="nozzleTemps.{{ $i }}.new_initial"
                                                class="w-16 border border-gray-300 rounded-lg px-2 py-1 text-sm bg-white text-right">
                                            <label class="text-xs text-gray-500 ml-1">další</label>
                                            <input type="number" min="150" max="350" step="1"
                                                wire:model.live.debounce.400ms="nozzleTemps.{{ $i }}.new_other"
                                                class="w-16 border border-gray-300 rounded-lg px-2 py-1 text-sm bg-white text-right">
                                            <span class="text-sm text-gray-500">°C</span>
                                            @if($changed)
                                                <button type="button"
                                                    wire:click="resetNozzle({{ $i }})"
                                                    title="Vrátit teploty ze souboru" class="text-xs text-gray-400 hover:text-gray-700">↺</button>
                                            @endif
                                        </div>
                                    </div>
                                    @if($changed)
                                        <p class="text-xs text-amber-600">
                                            ⚠️ Ve souboru je 1. vrstva {{ $t['initial'] }} °C, další {{ $t['other'] }} °C.
                                            Appka v kopii souboru nastaví {{ $t['new_initial'] ?: $t['initial'] }} °C a {{ $t['new_other'] ?: $t['other'] }} °C.
                                        </p>
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        {{-- Chytré vyrovnání podložky --}}
                        @php $advice = $this->bedLevelingAdvice; @endphp
                        <div class="bg-gray-50 rounded-lg px-3 py-2 mb-2">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-sm text-gray-600">Vyrovnání podložky</span>
                                <select wire:model.live="bedLevelingMode" class="border border-gray-300 rounded-lg px-2 py-1 text-sm bg-white">
                                    <option value="auto">Automaticky</option>
                                    <option value="always">Změřit</option>
                                </select>
                            </div>
                            @if($bedLevelingMode === 'auto' && $advice)
                                <p class="text-xs mt-1 {{ $advice['level'] ? 'text-amber-600' : 'text-green-700' }}">
                                    {{ $advice['level'] ? '📏 Změří se.' : '⏩ Neměří se.' }} {{ $advice['reason'] }}
                                </p>
                            @elseif($bedLevelingMode === 'always')
                                <p class="text-xs mt-1 text-amber-600">📏 Před tiskem se podložka změří a měření se uloží pro tuto podložku a teplotu.</p>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <label class="flex items-center justify-between bg-gray-50 rounded-lg px-3 py-2">
                                <span class="text-sm text-gray-600">Použít AMS</span>
                                <input wire:model="useAms" type="checkbox" class="rounded text-blue-600">
                            </label>
                            <label class="flex items-center justify-between bg-gray-50 rounded-lg px-3 py-2">
                                <span class="text-sm text-gray-600">Timelapse</span>
                                <input wire:model="useTimelapse" type="checkbox" class="rounded text-blue-600">
                            </label>
                            <label class="flex items-center justify-between bg-gray-50 rounded-lg px-3 py-2 {{ $fileHasLayerScan === false ? 'opacity-50 cursor-not-allowed' : '' }}"
                                @if($fileHasLayerScan === false) title="Soubor byl naslicovaný bez skenu 1. vrstvy (scan_first_layer = 0) - tiskárna nemá co spustit." @endif>
                                <span class="text-sm text-gray-600">
                                    Kontrola 1. vrstvy
                                    @if($fileHasLayerScan === false)<span class="block text-xs text-gray-400">není v souboru</span>@endif
                                </span>
                                <input wire:model="useLayerInspect" type="checkbox" class="rounded text-blue-600" @disabled($fileHasLayerScan === false)>
                            </label>
                            <label class="flex items-center justify-between bg-gray-50 rounded-lg px-3 py-2">
                                <span class="text-sm text-gray-600">Kalibrace průtoku</span>
                                <input wire:model="useFlowCali" type="checkbox" class="rounded text-blue-600">
                            </label>
                            <label class="flex items-center justify-between bg-gray-50 rounded-lg px-3 py-2">
                                <span class="text-sm text-gray-600">Vibrační kalibrace</span>
                                <input wire:model="useVibrationCali" type="checkbox" class="rounded text-blue-600">
                            </label>
                        </div>
                    </div>

                </div>

                @php
                    $dlgPlateEta = collect($file->metadata['plates'] ?? [])->firstWhere('index', $selectedPlate);
                    $dlgSeconds  = (int) ($dlgPlateEta['print_time_seconds'] ?? $file->metadata['print_time_seconds'] ?? 0);
                    // Vynechané objekty zkrátí tisk o svůj podíl na čase
                    $dlgSkipShare = collect($dlgPlateEta['objects_info'] ?? [])
                        ->whereIn('id', $skipObjects)->sum(fn ($o) => (float) ($o['time_share'] ?? 0));
                    $dlgSeconds   = (int) round($dlgSeconds * max(0.05, 1 - $dlgSkipShare));
                @endphp
                @if($dlgSeconds > 0)
                    {{-- Kdy by tisk skončil, kdyby se spustil teď (obnovuje se každých 30 s) --}}
                    <div class="px-6 pt-3 text-sm text-gray-600 flex items-center justify-center gap-1.5"
                        x-data="{
                            secs: {{ $dlgSeconds }},
                            now: Date.now(),
                            eta() {
                                const d = new Date(this.now + this.secs * 1000);
                                const t = d.toLocaleTimeString('cs-CZ', { hour: '2-digit', minute: '2-digit' });
                                const today = new Date(this.now).toDateString() === d.toDateString();
                                return today ? 'dnes v ' + t : d.toLocaleDateString('cs-CZ', { weekday: 'short', day: 'numeric', month: 'numeric' }) + ' v ' + t;
                            }
                        }"
                        x-init="setInterval(() => now = Date.now(), 30000)">
                        🏁 Hotovo přibližně <strong x-text="eta()"></strong>
                        <span class="text-xs text-gray-400">({{ \App\Models\PrintJob::formatSeconds($dlgSeconds) }}{{ $dlgSkipShare > 0 ? ' bez vynechaných objektů' : '' }})</span>
                    </div>
                @endif
                <div class="px-6 py-4 border-t border-gray-100 flex space-x-3">
                    <button wire:click="closePrintDialog"
                        class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 text-sm font-medium">
                        Zrušit
                    </button>
                    <button wire:click="confirmPrint"
                        wire:loading.attr="disabled"
                        wire:target="confirmPrint"
                        class="flex-1 px-4 py-2 bg-green-600 hover:bg-green-700 disabled:bg-green-300 text-white rounded-xl text-sm font-medium">
                        <span wire:loading.remove wire:target="confirmPrint">🖨 Odeslat a tisknout</span>
                        <span wire:loading wire:target="confirmPrint">⏳ Odesílám...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Přejmenovat --}}
    @if($showRenameModal)
        <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <div class="bg-white dark:bg-bambu-dark-2 rounded-xl shadow-xl p-6 w-full max-w-md mx-4 border border-gray-100 dark:border-bambu-dark-4">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-bambu-text mb-4">✏️ Přejmenovat</h3>
                <input wire:model="renameValue" type="text"
                    class="w-full border border-gray-200 dark:border-bambu-dark-4 rounded-lg px-4 py-2 text-sm mb-4 dark:bg-bambu-dark-3 dark:text-bambu-text">
                @error('renameValue') <p class="text-red-500 text-xs mb-4">{{ $message }}</p> @enderror
                <div class="flex justify-end space-x-3">
                    <button wire:click="$set('showRenameModal', false)"
                        class="px-4 py-2 text-sm text-gray-600 dark:text-bambu-text-dim">Zrušit</button>
                    <button wire:click="saveRename"
                        class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-medium">Uložit</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Přesunout --}}
    @if($showMoveModal)
        <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <div class="bg-white dark:bg-bambu-dark-2 rounded-xl shadow-xl p-6 w-full max-w-md mx-4 border border-gray-100 dark:border-bambu-dark-4">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-bambu-text mb-1">📂 Přesunout</h3>
                <p class="text-sm text-gray-500 dark:text-bambu-text-dim mb-4 truncate">{{ $file->original_name }}</p>
                <div class="space-y-1 max-h-64 overflow-y-auto mb-4">
                    <button wire:click="moveTo(null)"
                        class="w-full text-left px-3 py-2 rounded-lg text-sm hover:bg-gray-50 dark:hover:bg-bambu-dark-3 text-gray-700 dark:text-bambu-text flex items-center space-x-2">
                        <span>🏠</span><span>Kořenová složka</span>
                    </button>
                    @foreach($this->allFolders as $folder)
                        <button wire:click="moveTo({{ $folder->id }})"
                            class="w-full text-left px-3 py-2 rounded-lg text-sm hover:bg-gray-50 dark:hover:bg-bambu-dark-3 text-gray-700 dark:text-bambu-text flex items-center space-x-2">
                            <span>📁</span><span>{{ $folder->name }}</span>
                        </button>
                    @endforeach
                </div>
                <div class="flex justify-end">
                    <button wire:click="$set('showMoveModal', false)"
                        class="px-4 py-2 text-sm text-gray-600 dark:text-bambu-text-dim">Zrušit</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Potvrzení smazání --}}
    @if($showDeleteModal)
        <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <div class="bg-white dark:bg-bambu-dark-2 rounded-xl shadow-xl p-6 w-full max-w-md mx-4 border border-gray-100 dark:border-bambu-dark-4">
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-10 h-10 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center shrink-0">
                        <span class="text-red-600 text-xl">🗑️</span>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-bambu-text">Smazat soubor?</h3>
                        <p class="text-sm text-gray-500 dark:text-bambu-text-dim mt-0.5">Tato akce je nevratná.</p>
                    </div>
                </div>
                <p class="text-sm text-gray-700 dark:text-bambu-text bg-gray-50 dark:bg-bambu-dark-3 rounded-lg px-3 py-2 mb-5 truncate">
                    📄 {{ $file->original_name }}
                </p>
                <div class="flex space-x-3">
                    <button wire:click="$set('showDeleteModal', false)"
                        class="flex-1 px-4 py-2 border border-gray-300 dark:border-bambu-dark-4 text-gray-700 dark:text-bambu-text rounded-lg text-sm">Zrušit</button>
                    <button wire:click="deleteFile"
                        class="flex-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-medium">Smazat</button>
                </div>
            </div>
        </div>
    @endif

    @include('livewire.partials.image-lightbox')
</div>
