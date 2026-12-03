<?php

namespace App\Exports;

use App\Models\Attendance;
use App\Support\AttendanceStatusCalculator;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AttendanceExport implements FromCollection, WithHeadings
{
    /**
    * @return \Illuminate\Support\Collection
    */
     protected $filters;

    public function __construct($filters)
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = Attendance::with(['user', 'roles', 'sessions', 'attendanceLogs']);

        // Apply Filters
        if (!empty($this->filters['role'])) {
            $query->where('role', $this->filters['role']);
        }

        if (!empty($this->filters['session'])) {
            $query->where('session', $this->filters['session']);
        }

        if (!empty($this->filters['date_from']) && !empty($this->filters['date_to'])) {
            $query->whereBetween('date', [$this->filters['date_from'], $this->filters['date_to']]);
        }

        if (!empty($this->filters['search'])) {
            $query->whereHas('user', function ($q) {
                $q->where('name', 'LIKE', '%' . $this->filters['search'] . '%')
                  ->orWhere('phone', 'LIKE', '%' . $this->filters['search'] . '%');
            });
        }

        return $query->get()->map(function (Attendance $item) {
            $metrics = AttendanceStatusCalculator::forAttendance($item);

            return [
                'Name'       => $item->user->name ?? '',
            'Role'       => $item->roles->name ?? '',
                'Date'       => $item->date,
            'Session'    => $item->sessions->session_name ?? '',
                'Start Time' => $item->start_time,
                'End Time'   => $item->end_time,
                'Status'     => $metrics['status'],
                'Remarks'    => $item->remarks,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Name', 'Role', 'Date', 'Session',
            'Start Time', 'End Time', 'Status', 'Remarks'
        ];
    }
}
