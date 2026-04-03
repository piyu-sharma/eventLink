<?php

namespace App\Observers;

use App\Models\UserConnection;
use Illuminate\Support\Facades\Cache;

class UserConnectionObserver
{
    /**
     * Handle the UserConnection "created" event.
     */
    public function created(UserConnection $userConnection): void
    {
        $this->invalidateConnectionsCount($userConnection);
    }

    /**
     * Handle the UserConnection "deleted" event.
     */
    public function deleted(UserConnection $userConnection): void
    {
        $this->invalidateConnectionsCount($userConnection);
    }

    /**
     * Handle the UserConnection "force deleted" event.
     */
    public function forceDeleted(UserConnection $userConnection): void
    {
        $this->invalidateConnectionsCount($userConnection);
    }

    /**
     * Invalidate the connections_count cache for both users in the connection.
     */
    private function invalidateConnectionsCount(UserConnection $userConnection): void
    {
        Cache::forget("user:{$userConnection->user_id}:connections_count");
        Cache::forget("user:{$userConnection->connected_user_id}:connections_count");
    }
}
