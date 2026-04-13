<?php

namespace App\Support\ShopDock;

use App\Models\MailTemplate;
use Illuminate\Support\Facades\DB;

class SyncMailTemplates
{
    /**
     * @return array{templates_count:int}
     */
    public function handle(): array
    {
        return DB::transaction(function (): array {
            $count = 0;

            foreach (DefaultMailTemplateCatalog::templates() as $template) {
                MailTemplate::query()->updateOrCreate(
                    ['key' => $template['key']],
                    [
                        'label' => $template['label'],
                        'subject' => $template['subject'],
                        'heading' => $template['heading'],
                        'intro' => $template['intro'],
                        'body' => $template['body'] ?? null,
                        'footer' => $template['footer'],
                        'action_label' => $template['action_label'],
                        'position' => $template['position'],
                        'is_active' => true,
                    ]
                );

                $count++;
            }

            return [
                'templates_count' => $count,
            ];
        });
    }
}
