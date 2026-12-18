<?php

namespace App\Services;

use ZipArchive;

class ThreeMfParserService
{
    /**
     * Verze parsování - zvýšit při každé změně, která mění uložená metadata.
     * Soubory se starší verzí se znovu načtou (bambups:reparse po aktualizaci,
     * případně při otevření detailu souboru).
     */
    public const VERSION = 11;

    public function parse(string $filePath): array
    {
        $zip = new ZipArchive();

        if ($zip->open($filePath) !== true) {
            return [];
        }

        $metadata = [];
        $plates   = [];

        // Zjistíme počet podložek
        $plateCount = 0;
        for ($i = 1; $i <= 36; $i++) {
            if ($zip->locateName("Metadata/plate_{$i}.json") !== false) {
                $plateCount = $i;
            }
        }
        if ($plateCount === 0) $plateCount = 1;

        // Náhled první podložky
        $thumbnail = $zip->getFromName('Metadata/plate_1.png');
        if ($thumbnail === false) {
            // Projekt bez náhledu první desky - vzít první dostupný
            for ($i = 2; $i <= 36 && $thumbnail === false; $i++) {
                $thumbnail = $zip->getFromName("Metadata/plate_{$i}.png");
            }
        }
        if ($thumbnail !== false) {
            $metadata['thumbnail_data'] = base64_encode($thumbnail);
        }

        // Parsujeme slice_info.config
        $sliceInfo = $zip->getFromName('Metadata/slice_info.config');
        if ($sliceInfo !== false) {
            $xml = @simplexml_load_string($sliceInfo);
            if ($xml && isset($xml->plate)) {
                foreach ($xml->plate as $plate) {
                    $plateData = [];

                    foreach ($plate->metadata as $item) {
                        $key   = (string) $item['key'];
                        $value = (string) $item['value'];

                        if ($key === 'index')            $plateData['index']              = (int) $value;
                        if ($key === 'prediction')       $plateData['print_time_seconds'] = (int) $value;
                        if ($key === 'weight')           $plateData['weight_g']           = (float) $value;
                        if ($key === 'support_used')     $plateData['support_used']       = $value === 'true';
                        if ($key === 'nozzle_diameters') $plateData['nozzle_diameter']    = $value;
                    }

		    // Celkový počet vrstev z layer_filament_lists – bereme maximum přes všechny filamenty
                    if (isset($plate->layer_filament_lists->layer_filament_list)) {
                        $maxLayer = 0;
                        foreach ($plate->layer_filament_lists->layer_filament_list as $lfl) {
                            $layerRanges = (string)($lfl['layer_ranges'] ?? '');
                            if ($layerRanges) {
                                $parts = explode(' ', trim($layerRanges));
                                $last = (int)end($parts);
                                if ($last > $maxLayer) $maxLayer = $last;
                            }
                        }
                        if ($maxLayer > 0) {
                            $plateData['total_layer_num'] = $maxLayer + 1;
                        }
                    }

                    // Filamenty
                    $filaments = [];
                    foreach ($plate->filament as $filament) {
                        $filaments[] = [
                            'type'           => (string) $filament['type'],
                            'color'          => (string) $filament['color'],
                            'used_g'         => (float)  $filament['used_g'],
                            'used_m'         => (float)  $filament['used_m'],
                            // "id" v XML je 1-indexované, ale gcode (M620 SxA)
                            // i ams_mapping používají 0-indexovaný extruder
                            // index - proto -1. Bez tohohle appka neví, na
                            // kterou POZICI v ams_mapping poli má zvolený
                            // AMS slot patřit, a tisk s AMS se zasekne na
                            // "čekám na filament", protože gcode žádá jiný
                            // index, než appka namapovala.
                            'extruder_index' => ((int) $filament['id']) - 1,
                        ];
                    }
                    if (!empty($filaments)) {
                        $plateData['filaments']       = $filaments;
                        $plateData['filament_used_g'] = array_sum(array_column($filaments, 'used_g'));
                        $plateData['filament_used_m'] = array_sum(array_column($filaments, 'used_m'));
                        $plateData['filament_type']   = implode(', ', array_unique(array_column($filaments, 'type')));
                    }

                    // Objekty
                    $objects = [];
                    foreach ($plate->object as $obj) {
                        if ((string)$obj['skipped'] !== 'true') {
                            $objects[] = (string) $obj['name'];
                        }
                    }
                    if (!empty($objects)) {
                        $plateData['objects'] = $objects;
                    }

                    $idx = $plateData['index'] ?? count($plates) + 1;

                    // Layer height + bed_type z plate_N.json
                    $plateJson = $zip->getFromName("Metadata/plate_{$idx}.json");
                    if ($plateJson) {
                        $pData = @json_decode($plateJson, true);
                        if ($pData) {
                            $layerH = $pData['bbox_objects'][0]['layer_height'] ?? null;
                            if ($layerH) {
                                $plateData['layer_height'] = round((float)$layerH, 2);
                            }
                            $plateData['bed_type'] = $pData['bed_type'] ?? null;
                        }
                    }

                    // Thumbnail
                    $plateThumb = $zip->getFromName("Metadata/plate_{$idx}.png");
                    if ($plateThumb !== false) {
                        $plateData['thumbnail_data'] = base64_encode($plateThumb);
                    }

                    // Má gcode?
                    $plateData['has_gcode'] = $zip->locateName("Metadata/plate_{$idx}.gcode") !== false;

                    $plates[] = $plateData;
                }
            }
        }

        // Pokud nemáme žádné plates z slice_info - typicky projekt (.3mf) bez
        // naslicovaného G-code. Desky skládáme z model_settings.config
        // (plater_id - spolehlivý seznam všech desek), plate_N.json a plate_N.png.
        if (empty($plates)) {
            $indices    = [];
            $thumbFiles = [];
            $plateNames = [];

            $modelSettings = $zip->getFromName('Metadata/model_settings.config');
            if ($modelSettings !== false) {
                $msXml = @simplexml_load_string($modelSettings);
                if ($msXml && isset($msXml->plate)) {
                    foreach ($msXml->plate as $p) {
                        $pid = null; $thumb = null; $pname = null;
                        foreach ($p->metadata as $item) {
                            $k = (string) $item['key'];
                            if ($k === 'plater_id')      $pid   = (int) $item['value'];
                            if ($k === 'thumbnail_file') $thumb = (string) $item['value'];
                            if ($k === 'plater_name')    $pname = trim((string) $item['value']);
                        }
                        if ($pid) {
                            $indices[$pid] = true;
                            if ($thumb) $thumbFiles[$pid] = $thumb;
                            if ($pname) $plateNames[$pid] = $pname;
                        }
                    }
                }
            }
            for ($i = 1; $i <= 36; $i++) {
                if ($zip->locateName("Metadata/plate_{$i}.json") !== false
                    || $zip->locateName("Metadata/plate_{$i}.png") !== false) {
                    $indices[$i] = true;
                }
            }
            ksort($indices);

            foreach (array_keys($indices) as $i) {
                $plateData = [
                    'index'     => $i,
                    'has_gcode' => $zip->locateName("Metadata/plate_{$i}.gcode") !== false,
                ];
                if (!empty($plateNames[$i])) {
                    $plateData['name'] = $plateNames[$i];
                }

                $plateJson = $zip->getFromName("Metadata/plate_{$i}.json");
                $pData     = $plateJson ? @json_decode($plateJson, true) : null;
                if ($pData) {
                    $plateData['bed_type'] = $pData['bed_type'] ?? null;
                    // Hodnoty jsou float32 (0.40000000596046) - zaokrouhlit
                    if (isset($pData['nozzle_diameter'])) {
                        $plateData['nozzle_diameter'] = (string) round((float) $pData['nozzle_diameter'], 2);
                    }
                    $lh = $pData['bbox_objects'][0]['layer_height'] ?? null;
                    if ($lh) {
                        $plateData['layer_height'] = round((float) $lh, 2);
                    }
                    $objects = array_values(array_unique(array_filter(array_column($pData['bbox_objects'] ?? [], 'name'))));
                    if ($objects) {
                        $plateData['objects'] = $objects;
                    }
                }

                $thumbName  = $thumbFiles[$i] ?? "Metadata/plate_{$i}.png";
                $plateThumb = $zip->getFromName($thumbName);
                if ($plateThumb === false && $thumbName !== "Metadata/plate_{$i}.png") {
                    $plateThumb = $zip->getFromName("Metadata/plate_{$i}.png");
                }
                if ($plateThumb !== false) {
                    $plateData['thumbnail_data'] = base64_encode($plateThumb);
                }

                $plates[] = array_filter($plateData, fn ($v) => $v !== null && $v !== '');
            }
        }

        // Souhrnné hodnoty
        if (!empty($plates)) {
            $metadata['plates']      = $plates;
            $metadata['plate_count'] = count($plates);

            $totalSeconds = array_sum(array_column($plates, 'print_time_seconds'));
            $totalGrams   = array_sum(array_column($plates, 'filament_used_g'));
            $totalMeters  = array_sum(array_column($plates, 'filament_used_m'));

            if ($totalSeconds > 0) {
                $metadata['print_time_seconds'] = $totalSeconds;
                $metadata['print_time']         = $this->formatSeconds($totalSeconds);
            }
            if ($totalGrams > 0) {
                $metadata['filament_used_g'] = round($totalGrams, 2);
                $metadata['filament_used_m'] = round($totalMeters, 2);
            }

            $allTypes = [];
            foreach ($plates as $p) {
                if (!empty($p['filament_type'])) $allTypes[] = $p['filament_type'];
            }
            if (!empty($allTypes)) {
                $metadata['filament_type'] = implode(', ', array_unique($allTypes));
            }

            $metadata['has_gcode'] = !empty(array_filter(array_column($plates, 'has_gcode')));

            if (isset($plates[0]['support_used'])) {
                $metadata['support_used'] = $plates[0]['support_used'];
            }
        }

	// Project settings – printer model + tiskové parametry
        $projectSettings = $zip->getFromName('Metadata/project_settings.config');
        if ($projectSettings !== false) {
            $json = @json_decode($projectSettings, true);
            if ($json) {
                $metadata['printer_model']        = $json['printer_model'] ?? null;
                $metadata['layer_height']         = $json['layer_height'] ?? null;
                $metadata['initial_layer_height'] = $json['initial_layer_print_height'] ?? null;
                // Teplota trysky - pole po filamentech projektu; bere se
                // filament, který deska skutečně používá (ne první v projektu)
                foreach ($metadata['plates'] ?? [] as $pi => $pl) {
                    $ex = $pl['filaments'][0]['extruder_index'] ?? null;
                    if ($ex !== null && ($t = \App\Services\GcodePatcherService::filamentNozzleTemps($json, (int) $ex))) {
                        $metadata['plates'][$pi]['nozzle_temp']               = $t['other'];
                        $metadata['plates'][$pi]['nozzle_temp_initial_layer'] = $t['initial'];
                    }
                }
                $firstPlate = $metadata['plates'][0] ?? [];
                $t0 = \App\Services\GcodePatcherService::filamentNozzleTemps($json, 0);
                $metadata['nozzle_temp']               = $firstPlate['nozzle_temp'] ?? $t0['other'] ?? null;
                $metadata['nozzle_temp_initial_layer'] = $firstPlate['nozzle_temp_initial_layer'] ?? $t0['initial'] ?? null;
                $metadata['support_type']         = $json['support_type'] ?? null;
                $metadata['spiral_mode']          = ($json['spiral_mode'] ?? '0') === '1';
                $metadata['infill_density']       = $json['sparse_infill_density'] ?? null;
                $metadata['infill_pattern']       = $json['sparse_infill_pattern'] ?? null;
                $metadata['wall_loops']           = $json['wall_loops'] ?? null;
                // Skutečně použitý profil je print_settings_id; default_print_profile
                // je jen výchozí profil tiskárny (např. 0.20mm Standard)
                $metadata['print_profile']        = ($json['print_settings_id'] ?? '') !== ''
                    ? $json['print_settings_id'] : ($json['default_print_profile'] ?? null);

		// Teplota podložky – podle curr_bed_type
                $bedType    = $json['curr_bed_type'] ?? '';
                $metadata['bed_type'] = $bedType;

                // Aliasy pro ROZPOZNÁNÍ curr_bed_type ze souboru (víc
                // možných řetězců může mířit na stejný skutečný klíč -
                // "High Temp Plate" a "Hot Plate" jsou stejná podložka).
                // Nejde je spolehlivě "uhodnout" z názvu - dřívější
                // dynamické hádání mělo bug (rtrim($str, '_temp') maže
                // znaky z množiny, ne podřetězec), což omylem vybíralo
                // "textured_cool_plate_temp" (40°C) místo správného
                // "textured_plate_temp" (100°C).
                $bedTypeAliases = [
                    'cool plate (supertack)'              => 'supertack_plate_temp',
                    'supertack plate'                      => 'supertack_plate_temp',   // OrcaSlicer
                    'cool plate'                           => 'cool_plate_temp',
                    'engineering plate'                    => 'eng_plate_temp',
                    'smooth pei plate / high temp plate'   => 'hot_plate_temp',
                    'high temp plate'                      => 'hot_plate_temp',
                    'hot plate'                             => 'hot_plate_temp',
                    'textured pei plate'                   => 'textured_plate_temp',
                    'textured cool plate'                  => 'textured_cool_plate_temp',
                ];

                // Teploty podložky jsou pole po filamentech - bereme filament
                // 1. desky (ne první filament projektu)
                $fi = (int) ($metadata['plates'][0]['filaments'][0]['extruder_index'] ?? 0);
                if (!isset($json['hot_plate_temp'][$fi]) && !isset($json['textured_plate_temp'][$fi])) {
                    $fi = 0;
                }

                $bedKey = $bedTypeAliases[strtolower(trim($bedType))] ?? null;

                if ($bedKey && isset($json[$bedKey][$fi])) {
                    $metadata['bed_temp'] = $json[$bedKey][$fi];
                    // Teplota podložky pro PRVNÍ vrstvu - stejný princip
                    // jako u výšky vrstvy (bed_temp = ustálená hodnota pro
                    // zbytek tisku, bed_temp_initial_layer = jen 1. vrstva).
                    $metadata['bed_temp_initial_layer'] = $json[$bedKey . '_initial_layer'][$fi] ?? $metadata['bed_temp'];
                } else {
                    // Neznámý/nový typ podložky - zkusíme přímý odvozený
                    // klíč, jinak necháme prázdné (radši nic než tichá
                    // špatná hodnota).
                    $fallbackKey = strtolower(trim($bedType));
                    $fallbackKey = preg_replace('/[^a-z0-9]+/', '_', $fallbackKey);
                    $fallbackKey = trim($fallbackKey, '_') . '_temp';
                    $metadata['bed_temp'] = $json[$fallbackKey][$fi] ?? null;
                    $metadata['bed_temp_initial_layer'] = $json[$fallbackKey . '_initial_layer'][$fi] ?? $metadata['bed_temp'];
		}

                // Čistý seznam pro NABÍDKU (dropdown) - přesně jeden
                // popisek na skutečný klíč, žádné duplicitní aliasy.
                // Popisky odpovídají oficiálnímu pojmenování v Bambu Studiu.
                $canonicalBedTypes = [
                    'Cool Plate (SuperTack)'              => 'supertack_plate_temp',
                    'Cool Plate'                           => 'cool_plate_temp',
                    'Textured Cool Plate'                  => 'textured_cool_plate_temp',
                    'Engineering Plate'                    => 'eng_plate_temp',
                    'Smooth PEI Plate / High Temp Plate'   => 'hot_plate_temp',
                    'Textured PEI Plate'                   => 'textured_plate_temp',
                ];

                $bedTempOptions = [];
                $canonicalLabelForCurrent = null;
                foreach ($canonicalBedTypes as $label => $key) {
                    if (isset($json[$key][$fi])) {
                        // initial = 1. vrstva (*_initial_layer), other = ostatní vrstvy
                        $bedTempOptions[$label] = [
                            'initial' => (int) ($json[$key . '_initial_layer'][$fi] ?? $json[$key][$fi]),
                            'other'   => (int) $json[$key][$fi],
                        ];
                    }
                    // Zjistíme, který kanonický popisek odpovídá souborem
                    // zvolené podložce ($bedKey), i když curr_bed_type byl
                    // alias (např. "Hot Plate" místo "Smooth PEI Plate /
                    // High Temp Plate") - appka pak umí správně předvybrat
                    // odpovídající položku v dropdownu.
                    if ($bedKey && $key === $bedKey) {
                        $canonicalLabelForCurrent = $label;
                    }
                }
                $metadata['bed_type_canonical'] = $canonicalLabelForCurrent ?? $bedType;
                $metadata['bed_temp_options'] = $bedTempOptions;
	    }
	}

        // Slicer a verze (OrcaSlicer zapisuje svou verzi, Bambu Studio jen X-BBL-Client-Version)
        $si = $zip->getFromName('Metadata/slice_info.config');
        if ($si !== false) {
            if (preg_match('/key="OrcaSlicer-Version" value="([^"]+)"/', $si, $vm)) {
                $metadata['slicer'] = 'OrcaSlicer ' . $vm[1];
            } elseif (preg_match('/key="X-BBL-Client-Version" value="([^"]+)"/', $si, $vm)) {
                $metadata['slicer'] = 'Bambu Studio ' . implode('.', array_map('intval', explode('.', $vm[1])));
            }
        }

        // Rozměry modelu v XY po deskách (plate_N.json: bbox_all = [minX, minY, maxX, maxY])
        foreach ($metadata['plates'] ?? [] as $pi => $pl) {
            $pj = json_decode((string) $zip->getFromName("Metadata/plate_{$pl['index']}.json"), true);
            // Sjednocení objektů (bez čistící věže); jinak bbox_all
            $bb = null;
            foreach ($pj['bbox_objects'] ?? [] as $obj) {
                $ob = $obj['bbox'] ?? null;
                if (is_array($ob) && count($ob) === 4) {
                    $bb = $bb ? [min($bb[0], $ob[0]), min($bb[1], $ob[1]), max($bb[2], $ob[2]), max($bb[3], $ob[3])] : $ob;
                }
            }
            $bb ??= $pj['bbox_all'] ?? null;
            if (is_array($bb) && count($bb) === 4) {
                $metadata['plates'][$pi]['size_x'] = round($bb[2] - $bb[0], 1);
                $metadata['plates'][$pi]['size_y'] = round($bb[3] - $bb[1], 1);
            }
        }

        // Vícebarevný tisk: počet výměn filamentu a odpad (proplach + čistící věž)
        $ps        = json_decode((string) $zip->getFromName('Metadata/project_settings.config'), true) ?: [];
        $densities = array_map('floatval', (array) ($ps['filament_density'] ?? []));
        $diameters = array_map('floatval', (array) ($ps['filament_diameter'] ?? []));
        $sequences = json_decode((string) $zip->getFromName('Metadata/filament_sequence.json'), true) ?: [];
        // Objekty desky (id a název) ze slice_info - pro vynechání objektů
        $plateObjects = [];
        if ($si !== false && ($sxml = @simplexml_load_string($si))) {
            foreach ($sxml->plate as $sp) {
                $pidx = null;
                foreach ($sp->metadata as $mm) {
                    if ((string) $mm['key'] === 'index') {
                        $pidx = (int) $mm['value'];
                    }
                }
                foreach ($sp->object as $so) {
                    $plateObjects[$pidx][(int) $so['identify_id']] = (string) $so['name'];
                }
            }
        }
        // Velikost podložky (printable_area = "0x0,256x0,256x256,0x256")
        if (!empty($ps['printable_area'])) {
            $pts = array_map(fn ($p) => array_map('floatval', explode('x', $p)), (array) $ps['printable_area']);
            $metadata['bed_size'] = [max(array_column($pts, 0)), max(array_column($pts, 1))];
        }

        foreach ($metadata['plates'] ?? [] as $pi => $pl) {
            $multi = count($pl['filaments'] ?? []) >= 2;
            if (!$multi && count($plateObjects[$pl['index']] ?? []) < 2) {
                continue; // jednobarevné s jedním objektem - není co počítat
            }
            $stream = $zip->getStream("Metadata/plate_{$pl['index']}.gcode");
            if (!$stream) {
                continue;
            }
            $scanner = new GcodeWasteScanner();
            while (($line = fgets($stream)) !== false) {
                $scanner->feed(rtrim($line));
            }
            fclose($stream);

            // Objekty s půdorysem (pořadí ze slice_info, bbox z gcode)
            $boxes    = $scanner->objects();
            $outlines = $scanner->outlines();
            $shares   = $scanner->timeShares();
            $objs     = [];
            foreach ($plateObjects[$pl['index']] ?? [] as $oid => $oname) {
                $objs[] = array_filter([
                    'id'      => $oid,
                    'name'    => $oname,
                    'bbox'    => $boxes[$oid] ?? null,
                    'outline' => $outlines[$oid] ?? null,   // obrys 1. vrstvy
                    'time_share' => $shares[$oid] ?? null,  // podíl na čase tisku (pro odhad po vynechání)
                ], fn ($v) => $v !== null);
            }
            if (count($objs) >= 2) {
                $metadata['plates'][$pi]['objects_info'] = $objs;
            }
            // Rozměry ze skutečných objektů (plate_N.json někdy obsahuje i čistící věž)
            $known = array_filter(array_column($objs, 'bbox'));
            if ($known) {
                $metadata['plates'][$pi]['size_x'] = round(max(array_column($known, 2)) - min(array_column($known, 0)), 1);
                $metadata['plates'][$pi]['size_y'] = round(max(array_column($known, 3)) - min(array_column($known, 1)), 1);
            }
            if (!$multi) {
                continue;
            }

            $w = $scanner->result($densities, $diameters);
            // Přesnější počet výměn ze sekvence filamentů (Bambu/Orca)
            $seq = $sequences["plate_{$pl['index']}"]['sequence'] ?? null;
            if (is_array($seq) && count($seq) > 1) {
                $w['filament_changes'] = count($seq) - 1;
            }
            // Odpad ke konkrétním filamentům desky (extruder_index = index v gcode)
            $byTool = $w['waste_by_tool'];
            unset($w['waste_by_tool']);
            [$flushSum, $towerSum, $applied] = [0.0, 0.0, false];
            foreach ($metadata['plates'][$pi]['filaments'] ?? [] as $fk => $f) {
                $tool = (int) ($f['extruder_index'] ?? $fk);
                $used = (float) ($f['used_g'] ?? 0);
                if (isset($byTool[$tool]) && $used > 0) {
                    $fg = $used * $byTool[$tool]['flush'];
                    $tg = $used * $byTool[$tool]['tower'];
                    $metadata['plates'][$pi]['filaments'][$fk]['waste_g'] = round($fg + $tg, 1);
                    $flushSum += $fg;
                    $towerSum += $tg;
                    $applied = true;
                }
            }
            if ($applied) {
                $w['waste_flush_g'] = round($flushSum, 1);
                $w['waste_tower_g'] = round($towerSum, 1);
            }
            if ($w['filament_changes'] > 0) {
                $metadata['plates'][$pi] += $w;
            }
        }

        // Výška modelu po deskách z hlavičky gcode ("; max_z_height: 60.00")
        foreach ($metadata['plates'] ?? [] as $pi => $pl) {
            $stream = $zip->getStream("Metadata/plate_{$pl['index']}.gcode");
            if ($stream) {
                $head = fread($stream, 16384);
                fclose($stream);
                if (preg_match('/^; max_z_height:\s*([\d.]+)/m', (string) $head, $mz)) {
                    $metadata['plates'][$pi]['max_z_height'] = (float) $mz[1];
                }
            }
        }
        if (!empty($metadata['plates'][0]['max_z_height'])) {
            $metadata['max_z_height'] = $metadata['plates'][0]['max_z_height'];
        }
        foreach (['size_x', 'size_y', 'filament_changes', 'waste_flush_g', 'waste_tower_g'] as $k) {
            if (!empty($metadata['plates'][0][$k])) {
                $metadata[$k] = $metadata['plates'][0][$k];
            }
        }
        $zip->close();

        $metadata['parser_version'] = self::VERSION;

        return array_filter($metadata, fn($v) => $v !== null && $v !== '');
    }

    public function extractThumbnail(string $filePath, string $destinationPath): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) return false;

        $thumbnail = $zip->getFromName('Metadata/plate_1.png');
        $zip->close();

        if ($thumbnail === false) return false;

        file_put_contents($destinationPath, $thumbnail);
        return true;
    }

    private function formatSeconds(int $seconds): string
    {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);

        if ($h > 0) return sprintf('%dh %02dm', $h, $m);
        return sprintf('%dm %02ds', $m, $seconds % 60);
    }
}
