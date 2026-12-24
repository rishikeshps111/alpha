<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RegistrationShareStatusResolver
{
    public function statuses(Collection $registrations): array
    {
        $keys = $registrations->map(fn ($registration) => self::phoneKey($registration->mobile))
            ->filter()->unique()->values()->all();
        if ($keys === []) return [];

        $candidates = collect($keys)->flatMap(fn (string $key) => strlen($key) === 10
            ? [$key, '91'.$key] : [$key])->unique()->all();
        $matches = [];
        $rows = DB::table('follow_up_hr_assignments as assignments')
            ->join('users', 'users.id', '=', 'assignments.user_id')
            ->where(function ($query) use ($candidates) {
                $query->whereIn(DB::raw(self::sqlPhone('users.phone')), $candidates)
                    ->orWhereIn(DB::raw(self::sqlPhone('users.mobile_no')), $candidates);
            })
            ->get(['assignments.id', 'assignments.is_reviewed', 'users.phone', 'users.mobile_no']);

        foreach ($rows as $row) {
            foreach (array_unique(array_filter([self::phoneKey($row->phone), self::phoneKey($row->mobile_no)])) as $key) {
                if (in_array($key, $keys, true)) $matches[$key][] = (bool) $row->is_reviewed;
            }
        }

        $statuses = [];
        foreach ($keys as $key) {
            $statuses[$key] = count($matches[$key] ?? []) === 1
                ? ($matches[$key][0] ? 'Marked' : 'Not marked') : 'Not available';
        }

        return $statuses;
    }

    public static function phoneKey(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') return null;

        return strlen($digits) === 12 && str_starts_with($digits, '91')
            ? substr($digits, 2) : $digits;
    }

    private static function sqlPhone(string $column): string
    {
        foreach ([' ', '-', '+', '(', ')', '.', '/'] as $character) {
            $column = "REPLACE($column, '$character', '')";
        }

        return $column;
    }
}
