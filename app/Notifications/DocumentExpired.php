<?php

namespace App\Notifications;

use App\Models\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class DocumentExpired extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Document $document,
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
            'type'        => 'document_expired',
            'title'       => 'Dokumen Kedaluwarsa',
            'message'     => "Dokumen "{$this->document->type}" pada lahan {$lahanName} telah kedaluwarsa sejak {$expiresAt}. Segera perbarui dokumen tersebut.",
            'document_id' => $this->document->id,
            'lahan_id'    => $this->document->lahan_id,
            'url'         => route('pemasok.documents.index'),
        ];
    }
}
