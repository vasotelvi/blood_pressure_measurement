<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Models\SyncRecord;
use App\Models\CloudAccount;
use Carbon\Carbon;

#[Signature('records:clean')]
#[Description('Clean up old soft-deleted records and handle 2-month inactive accounts with support chat notification')]
class CleanOrphanedRecords extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        // 1. Permanently delete soft-deleted records untouched for over 30 days
        $deletedSoft = SyncRecord::where('is_deleted', true)
            ->where('updated_at', '<', Carbon::now()->subDays(30))
            ->delete();

        $this->info("Deleted {$deletedSoft} soft-deleted records older than 30 days.");

        // 2. Data Retention Policy: 2 Months (60 days) of Inactivity
        $cutoffDate = Carbon::now()->subDays(60);

        // Find inactive accounts that haven't been touched or synced in 60 days
        $inactiveAccounts = CloudAccount::where('updated_at', '<', $cutoffDate)
            ->where(function($query) use ($cutoffDate) {
                $query->whereDoesntHave('records')
                    ->orWhereNotExists(function($q) use ($cutoffDate) {
                        $q->select(\DB::raw(1))
                          ->from('sync_records')
                          ->whereColumn('sync_records.cloud_id', 'cloud_accounts.cloud_id')
                          ->where('updated_at', '>=', $cutoffDate);
                    });
            })
            ->where(function($query) use ($cutoffDate) {
                $query->whereDoesntHave('supportMessages')
                    ->orWhereNotExists(function($q) use ($cutoffDate) {
                        $q->select(\DB::raw(1))
                          ->from('support_messages')
                          ->whereColumn('support_messages.cloud_account_id', 'cloud_accounts.id')
                          ->where('created_at', '>=', $cutoffDate);
                    });
            })
            ->get();

        $warningsSent = 0;
        foreach ($inactiveAccounts as $account) {
            $hasWarning = $account->supportMessages()
                ->where('sender_role', 'admin')
                ->where('message', 'like', '%Warning: Your cloud slot has been inactive%')
                ->exists();

            if (!$hasWarning) {
                $warningMsg = "[UA] Попередження: Ваш хмарний слот не використовувався більше 2 місяців. Якщо ви не надішлете будь-яку відповідь у цей чат протягом 7 днів, цей слот буде вважатися покинутим, а всі його дані на сервері будуть видалені.\n\n" .
                             "[RU] Предупреждение: Ваш облачный слот не использовался более 2 месяцев. Если вы не отправите любой ответ в этот чат в течение 7 дней, этот слот будет считаться заброшенным, а все его данные на сервере будут удалены.\n\n" .
                             "[EN] Warning: Your cloud slot has been inactive for over 2 months. If you do not send any reply in this chat within 7 days, this slot will be considered abandoned and all its server-side data will be permanently deleted.";

                $account->supportMessages()->create([
                    'sender_role' => 'admin',
                    'message' => $warningMsg,
                ]);

                // Touch the account so its updated_at changes
                $account->touch();
                $warningsSent++;
            }
        }
        $this->info("Sent {$warningsSent} abandonment warnings to inactive accounts.");

        // 3. Delete warned accounts if they haven't responded within 7 days
        $warningCutoff = Carbon::now()->subDays(7);

        $warnedAccounts = CloudAccount::whereHas('supportMessages', function($q) use ($warningCutoff) {
            $q->where('sender_role', 'admin')
              ->where('message', 'like', '%Warning: Your cloud slot has been inactive%')
              ->where('created_at', '<', $warningCutoff);
        })->get();

        $deletedCount = 0;
        foreach ($warnedAccounts as $account) {
            $warning = $account->supportMessages()
                ->where('sender_role', 'admin')
                ->where('message', 'like', '%Warning: Your cloud slot has been inactive%')
                ->latest()
                ->first();

            if ($warning) {
                $warningTime = $warning->created_at;

                // Check if there was any sync activity since the warning
                $hasNewSync = $account->records()
                    ->where('updated_at', '>', $warningTime)
                    ->exists();

                // Check if user has sent any support messages since the warning
                $hasNewUserMessage = $account->supportMessages()
                    ->where('sender_role', 'user')
                    ->where('created_at', '>', $warningTime)
                    ->exists();

                if (!$hasNewSync && !$hasNewUserMessage) {
                    $account->records()->delete();
                    $account->supportMessages()->delete();
                    $account->delete();
                    $deletedCount++;
                }
            }
        }
        $this->info("Permanently deleted {$deletedCount} abandoned cloud accounts and their data.");
    }
}
