<?php

namespace App\Console\Commands;

use App\Models\Document;
use App\Models\Supplier;
use App\Notifications\DocumentExpired;
use App\Notifications\DocumentExpiringSoon;
use Illuminate\Console\Command;

class CheckDocumentExpiry extends Command
{
    protected $signature = 'documents:check-expiry
                            {--days=7 : Jumlah hari sebelum kedaluwarsa untuk peringatan dini}';

    protected $description = 'Periksa dokumen yang kedaluwarsa atau akan segera kedaluwarsa, lalu kirim notifikasi ke pemasok terkait.';

    public function handle(): int
    {
        $warnDays = (int) $this->option('days');

        $this->checkExpired();
        $this->checkExpiringSoon($warnDays);

        $this->info('Pemeriksaan kedaluwarsa dokumen selesai.');

        return self::SUCCESS;
    }

    private function checkExpired(): void
    {
        $expired = Document::query()
            ->whereDate('expires_at', '<', today())
            ->where('status', 'approved')
            ->with(['lahan.supplier.user'])
            ->get();

        foreach ($expired as $document) {
            $user = $this->userOf($document);
            if (! $user) {
                continue;
            }

            // Kirim notifikasi hanya jika belum ada yang terkirim hari ini
            $alreadyNotified = $user->notifications()
                ->where('type', DocumentExpired::class)
                ->whereDate('created_at', today())
                ->whereJsonContains('data->document_id', $document->id)
                ->exists();

            if (! $alreadyNotified) {
                $user->notify(new DocumentExpired($document));
                $this->line("  ↳ Notif kedaluwarsa → User #{$user->id} | Dok #{$document->id}");
            }
        }

        $this->info("Dokumen kedaluwarsa diproses: {$expired->count()}");
    }

    private function checkExpiringSoon(int $days): void
    {
        $soon = Document::query()
            ->whereDate('expires_at', '>=', today())
            ->whereDate('expires_at', '<=', today()->addDays($days))
            ->where('status', 'approved')
            ->with(['lahan.supplier.user'])
            ->get();

        foreach ($soon as $document) {
            $user = $this->userOf($document);
            if (! $user) {
                continue;
            }

            $daysLeft = (int) today()->diffInDays($document->expires_at);

            $alreadyNotified = $user->notifications()
                ->where('type', DocumentExpiringSoon::class)
                ->whereDate('created_at', today())
                ->whereJsonContains('data->document_id', $document->id)
                ->exists();

            if (! $alreadyNotified) {
                $user->notify(new DocumentExpiringSoon($document, $daysLeft));
                $this->line("  ↳ Notif {$daysLeft}h kedaluwarsa → User #{$user->id} | Dok #{$document->id}");
            }
        }

        $this->info("Dokumen segera kedaluwarsa diproses: {$soon->count()}");
    }

    private function userOf(Document $document): ?\App\Models\User
    {
        return $document->lahan?->supplier?->user
            ?? $document->plot?->supplier?->user;
    }
}
