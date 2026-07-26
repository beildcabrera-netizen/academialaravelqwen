<?php

namespace App\Shared\Services;

use App\Shared\Models\ReminderMessage;
use Illuminate\Support\Facades\DB;

class ReminderMessageService
{
    /**
     * Get paginated reminder messages with optional filters.
     *
     * @param string|null $type Optional type filter (e.g. 'birthday', 'payment_due')
     * @param bool|null $isActive Optional active status filter
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getAll($type = null, $isActive = null)
    {
        $query = ReminderMessage::query();

        if ($type) {
            $query->where('type', $type);
        }

        if ($isActive !== null) {
            $query->where('is_active', $isActive);
        }

        return $query->orderByDesc('created_at')->paginate(15);
    }

    /**
     * Create a new reminder message.
     *
     * @param array $data The reminder message attributes
     *
     * @return ReminderMessage
     */
    public function create(array $data): ReminderMessage
    {
        return ReminderMessage::create($data);
    }

    /**
     * Update an existing reminder message.
     *
     * @param int $id The reminder message ID
     * @param array $data The attributes to update
     *
     * @return ReminderMessage
     */
    public function update(int $id, array $data): ReminderMessage
    {
        $message = ReminderMessage::findOrFail($id);
        $message->update($data);
        return $message->fresh();
    }

    /**
     * Soft-delete a reminder message by setting it inactive.
     *
     * @param int $id The reminder message ID
     *
     * @return bool
     */
    public function delete(int $id): bool
    {
        $message = ReminderMessage::findOrFail($id);
        $message->update(['is_active' => false]);
        return true;
    }

    /**
     * Get all active overdue payment reminder messages.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getOverdue()
    {
        return ReminderMessage::where('type', 'payment_due')
            ->where('is_active', true)
            ->get();
    }
}
