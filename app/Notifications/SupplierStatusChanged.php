<?php

namespace App\Notifications;

use App\Models\Supplier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class SupplierStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $fromStatus,
        public readonly string $toStatus,
        public readonly ?string $reason = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $fromLabel = Supplier::STATUSES[$this->fromStatus] ?? ucfirst($this->fromStatus);
        $toLabel   = Supplier::STATUSES[$this->toStatus] ?? ucfirst($this->toStatus);

        return [
            'type'        => 'supplier_status_changed',
            'title'       => 'Status Pemasok Diperbarui',
            'message'     => "Status usaha Anda berubah dari {$fromLabel} menjadi {$toLabel}.",
            'reason'      => $this->reason,
            'from_status' => $this->fromStatus,
            'to_status'   => $this->toStatus,
            'url'         => route('pemasok.dashboard'),
        ];
    }
}
