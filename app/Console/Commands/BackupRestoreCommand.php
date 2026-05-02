<?php

namespace App\Console\Commands;

use App\Models\Lead;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BackupRestoreCommand extends Command
{
    protected $signature = 'backup:restore {filename : Backup file path under storage/app}';

    protected $description = 'Restore leads from a backup JSON file';

    public function handle(): int
    {
        $filename = $this->argument('filename');

        if (! Storage::exists($filename)) {
            $this->error("Backup file not found: {$filename}");
            return self::FAILURE;
        }

        $content = Storage::get($filename);
        $backupData = json_decode($content, true);

        if (! is_array($backupData) || ! isset($backupData['tenant']['id']) || ! isset($backupData['leads'])) {
            $this->error('Invalid backup file format.');
            return self::FAILURE;
        }

        $tenantId = $backupData['tenant']['id'];
        $restored = 0;

        foreach ($backupData['leads'] as $leadData) {
            $criteria = ['tenant_id' => $tenantId];

            if (! empty($leadData['email'])) {
                $criteria['email'] = $leadData['email'];
            } elseif (! empty($leadData['phone'])) {
                $criteria['phone'] = $leadData['phone'];
            } else {
                continue;
            }

            Lead::updateOrCreate($criteria, array_merge($leadData, ['tenant_id' => $tenantId]));
            $restored++;
        }

        $this->info("Restored {$restored} lead(s) from backup.");
        return self::SUCCESS;
    }
}
