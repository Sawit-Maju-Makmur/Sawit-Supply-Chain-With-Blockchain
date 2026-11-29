<?php

namespace App\Notifications;

use App\Models\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class DocumentExpiringSoon extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Document $document,
        public readonly int $daysLeft,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $lahanName = $this->document->lahan?->name ?? 'Lahan';
        $expiresAt = $this->document->expires_at?->format('d/m/Y') ?? '-';

        return [
            'type'        => 'document_expiring_soon',
            'title'       => 'Dokumen Akan Kedaluwarsa',
            'message'     => "Dokumen "{$this->document->type}" pada lahan {$lahanName} akan kedaluwarsa dalam {$this->daysLeft} hari ({$expiresAt}).",
            'document_id' => $this->document->id,
            'lahan_id'    => $this->document->lahan_id,
            'days_left'   => $this->daysLeft,
            'url'         => route('pemasok.documents.index'),
        ];
    }
}
