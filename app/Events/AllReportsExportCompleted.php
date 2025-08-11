<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AllReportsExportCompleted
{
    use Dispatchable, SerializesModels;

    public User $user;
    public bool $success;
    public array $data;

    /**
     * Create a new event instance.
     */
    public function __construct(User $user, bool $success, array $data = [])
    {
        $this->user = $user;
        $this->success = $success;
        $this->data = $data;
    }
}
