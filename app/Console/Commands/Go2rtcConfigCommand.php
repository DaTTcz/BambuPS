<?php

namespace App\Console\Commands;

use App\Models\Module;
use App\Services\CameraProvisionService;
use Illuminate\Console\Command;

/**
 * Přegeneruje go2rtc.yaml podle tiskáren a aktuální verze appky. Když se
 * konfigurace změnila a go2rtc běží, restartuje ho. Volá se při aktualizaci.
 */
class Go2rtcConfigCommand extends Command
{
    protected $signature = 'bambups:go2rtc-config';

    protected $description = 'Přegeneruje konfiguraci go2rtc (při změně ho restartuje)';

    public function handle(CameraProvisionService $service): int
    {
        if (!Module::isEnabled('go2rtc')) {
            $this->info('go2rtc je vypnuté - konfigurace se nemění.');
            return self::SUCCESS;
        }

        if (!$service->regenerateGo2rtcConfig()) {
            $this->info('Konfigurace go2rtc je aktuální.');
            return self::SUCCESS;
        }

        $service->restartGo2rtc();
        $this->info('Konfigurace go2rtc aktualizována, go2rtc restartován.');
        return self::SUCCESS;
    }
}
