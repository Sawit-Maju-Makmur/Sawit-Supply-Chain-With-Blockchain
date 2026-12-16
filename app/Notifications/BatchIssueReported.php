<?php

namespace App\Notifications;

use App\Models\BatchIssue;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BatchIssueReported extends Notification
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
            'type' => 'batch_issue_reported',
            'title' => 'Masalah Batch Dilaporkan',
            'message' => "Masalah {$this->issue->category_label} dilaporkan pada batch {$this->issue->pengirimanTbs->kode_batch}.",
            'url' => route('pemasok.issues.show', $this->issue),
        ];
    }
}
