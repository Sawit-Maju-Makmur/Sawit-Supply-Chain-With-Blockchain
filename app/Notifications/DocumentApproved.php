<?php

namespace App\Notifications;

use App\Models\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DocumentApproved extends Notification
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
        $lahanName = $this->document->lahan?->nama_kebun ?? 'Lahan';

        return [
            'type'        => 'document_approved',
            'title'       => 'Dokumen Disetujui',
            'message'     => 'Dokumen "'.$this->document->type.'" pada lahan '.$lahanName.' telah disetujui.',
            'notes'       => $this->document->review_notes,
            'document_id' => $this->document->id,
            'lahan_id'    => $this->document->lahan_id,
            'url'         => route('pemasok.documents.index'),
        ];
    }
}
