<?php

namespace App\Notifications;

use App\Models\BatchIssue;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BatchIssueResponded extends Notification
{
    use Queueable;

    public function __construct(public readonly BatchIssue $issue) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'batch_issue_responded',
            'title' => 'Tanggapan Masalah Batch',
            'message' => "Pemasok telah menanggapi laporan Anda untuk batch {$this->issue->pengirimanTbs->kode_batch}.",
            'url' => route('eksportir.traceability.show', $this->issue->pengirimanTbs),
        ];
    }
}
