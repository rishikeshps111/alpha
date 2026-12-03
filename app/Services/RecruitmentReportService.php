<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class RecruitmentReportService
{
    private function database(): Connection
    {
        $name = config('recruitment-report.connection');
        if (! $name || ! config("database.connections.{$name}.database")) {
            abort(503, 'Recruitment reporting is not configured.');
        }

        return DB::connection($name);
    }

    public function registrations(array $filters): Builder
    {
        $db = $this->database();
        // Include pre-change duplicates in the same name/phone history without
        // rewriting or deleting any original visitor or access-log records.
        $identities = $db->table('recruitment_visitors')
            ->selectRaw('MIN(id) AS id, name, phone, MIN(created_at) AS registered_at, MAX(created_at) AS last_registered_at')
            ->groupBy('name', 'phone');

        $query = $db->query()->fromSub($identities, 'registrations')->select('registrations.*');
        if (($search = $filters['search'] ?? '') !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.$search.'%');
            });
        }

        return $this->dates($query, 'registered_at', $filters)->orderByDesc('id');
    }

    public function visitor(int $id): object
    {
        return $this->database()->table('recruitment_visitors')->find($id) ?? abort(404);
    }

    public function visits(object $visitor, array $filters): Builder
    {
        $query = $this->database()->table('recruitment_access_logs as logs')
            ->join('recruitment_visitors as visitor', 'visitor.id', '=', 'logs.recruitment_visitor_id')
            ->leftJoin('users as owner', 'owner.id', '=', 'logs.user_id')
            ->leftJoin('document_boxes as document', function ($join) {
                $join->on('document.id', '=', 'logs.resource_id')->on('document.user_id', '=', 'logs.user_id')
                    ->whereIn('logs.action', ['document_view', 'document_pdf', 'document_front', 'document_back']);
            })
            ->where('visitor.name', $visitor->name)->where('visitor.phone', $visitor->phone)
            ->select(['logs.id', 'logs.action', 'logs.resource_id', 'logs.visited_at',
                'owner.id as owner_id', 'owner.name as owner_name', 'owner.mobile as owner_mobile',
                'document.client_name as document_name']);

        return $this->dates($query, 'logs.visited_at', $filters)->orderByDesc('logs.visited_at')->orderByDesc('logs.id');
    }

    private function dates(Builder $query, string $column, array $filters): Builder
    {
        if (! empty($filters['date_from'])) {
            $query->where($column, '>=', CarbonImmutable::parse($filters['date_from'], 'Asia/Kolkata')->startOfDay()->utc()->format('Y-m-d H:i:s'));
        }
        if (! empty($filters['date_to'])) {
            $query->where($column, '<', CarbonImmutable::parse($filters['date_to'], 'Asia/Kolkata')->addDay()->startOfDay()->utc()->format('Y-m-d H:i:s'));
        }

        return $query;
    }
}
