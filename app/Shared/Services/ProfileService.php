<?php

namespace App\Shared\Services;

use App\Shared\Models\Person;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;

class ProfileService
{
    /**
     * Get the user profile with person data loaded.
     *
     * @param User $user The user to retrieve the profile for
     *
     * @return User
     */
    public function getProfile(User $user): User
    {
        return $user->load('person');
    }

    /**
     * Update user profile and person data.
     *
     * @param User $user The user to update
     * @param array $data Profile data containing 'person' and optional 'email' keys
     *
     * @return User
     */
    public function updateProfile(User $user, array $data): User
    {
        DB::transaction(function () use ($user, $data) {
            $user->person->update($data['person'] ?? []);

            if (! empty($data['email'])) {
                $user->update(['email' => $data['email']]);
            }
        });

        return $user->fresh()->load('person');
    }

    /**
     * Change the user's password after verifying the current one.
     *
     * @param User $user The user whose password to change
     * @param string $currentPassword The current password for verification
     * @param string $newPassword The new password to set
     *
     * @return bool
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): bool
    {
        if (! \Illuminate\Support\Facades\Hash::check($currentPassword, $user->password)) {
            throw new \Exception('La contraseña actual es incorrecta.');
        }

        $user->update(['password' => bcrypt($newPassword)]);

        return true;
    }

    /**
     * Get paginated attendance records for the user's employee profile.
     *
     * @param User $user The user to get attendance for
     * @param int $page The page number
     * @param int $perPage Results per page
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator|\Illuminate\Support\Collection
     */
    public function getAttendance(User $user, int $page = 1, int $perPage = 15)
    {
        $employee = $user->employee;

        if (! $employee) {
            return collect();
        }

        return \App\Shared\Models\StaffAttendance::where('employee_id', $employee->id)
            ->orderByDesc('date')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Get teacher schedules for the user's employee profile.
     *
     * @param User $user The user to get schedules for
     *
     * @return \Illuminate\Database\Eloquent\Collection|\Illuminate\Support\Collection
     */
    public function getSchedules(User $user)
    {
        $employee = $user->employee;

        if (! $employee) {
            return collect();
        }

        return $employee->teacherSchedules()->with('group')->get();
    }
}
