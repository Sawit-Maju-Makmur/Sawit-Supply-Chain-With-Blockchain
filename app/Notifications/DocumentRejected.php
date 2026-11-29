<?php

namespace App\Notifications;

use App\Models\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DocumentRejected extends Notification implements ShouldQueue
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
        $lahanName = $document->lahan?->name ?? 'Lahan';

        return [
            'type'        => 'document_rejected',
            'title'       => 'Dokumen Ditolak',
            'message'     => "Dokumen "{$this->document->type}" pada lahan {$lahanName} telah ditolak.",
            'notes'       => $this->document->review_notes,
            'document_id' => $this->document->id,
            'lahan_id'    => $this->document->lahan_id,
            'url'         => route('pemasok.documents.index'),
        ];
    }
}
