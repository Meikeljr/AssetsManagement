<?php

namespace App\Support;

class MaintenanceChecklist
{
    /**
     * @var array<string, string>
     */
    public const HARDWARE = [
        'ups' => 'UPS',
        'fan' => 'Fan',
        'hard_drive' => 'Hard Drive',
        'memory' => 'Memory',
        'printer' => 'Printer',
        'scanner' => 'Scanner',
    ];

    /**
     * @var array<string, string>
     */
    public const OS_PREP = [
        'temp_files' => 'Delete temporary files',
        'browser_history' => 'Delete browser history and cache files',
        'internet_files' => 'Clean out Windows temporary internet files',
        'check_os' => 'Check the operating system and applications',
        'remove_software' => 'Remove unused software',
        'internet_connection' => 'Check the internet connection',
    ];

    /**
     * @var list<string>
     */
    public const HARDWARE_RESULTS = ['OK', 'Bermasalah', 'N/A'];

    /**
     * @var list<string>
     */
    public const OS_RESULTS = ['Selesai', 'Tidak', 'N/A'];

    /**
     * @var list<string>
     */
    public const CONSENT_KEYS = ['browser_history', 'internet_files', 'remove_software'];
}
