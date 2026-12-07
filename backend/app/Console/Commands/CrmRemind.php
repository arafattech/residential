<?php

namespace App\Console\Commands;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\LeadTask;
use Filament\Notifications\Notification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class CrmRemind extends Command
{
    protected $signature = 'crm:remind';

    protected $description = 'Tell the owner of each follow-up task that it is due (once per task)';

    public function handle(): int
    {
        $n = 0;
        LeadTask::with(['lead', 'user'])->whereNull('done_at')->whereNull('reminded_at')->whereNotNull('due_at')->where('due_at', '<=', now())
            ->orderBy('due_at')->each(function (LeadTask $t) use (&$n) {
                $t->forceFill(['reminded_at' => now()])->saveQuietly();
                if (! $t->user || ! $t->lead) {
                    return;
                }
                $url = LeadResource::getUrl('edit', ['record' => $t->lead]);
                try {
                    Notification::make()->title('Follow-up due')->body("{$t->title} ({$t->lead->name})")->warning()
                        ->actions([\Filament\Actions\Action::make('open')->label('Open lead')->url($url)])->sendToDatabase($t->user);
                    Mail::raw("Follow-up due: {$t->title}\nLead: {$t->lead->name}\n\n{$url}", fn ($m) => $m->to($t->user->email)->subject("[CRM] Follow-up due: {$t->lead->name}"));
                } catch (Throwable $e) {
                    report($e);
                }
                $n++;
            });
        $this->info("Reminded {$n} task(s).");

        return self::SUCCESS;
    }
}
