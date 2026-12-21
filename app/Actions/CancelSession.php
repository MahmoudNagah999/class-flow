<?php

namespace App\Actions;

use App\Enums\SessionStatus;
use App\Models\Session;

class CancelSession
{
    public function handle(Session $session): Session
    {
        $session->status = SessionStatus::Cancelled;
        $session->cancelled_at = now();
        $session->save();

        return $session;
    }

    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function execute(Session $session): Session
    {
        return $this->handle($session);
    }

    public function __invoke(Session $session): Session
    {
        return $this->handle($session);
    }
}
