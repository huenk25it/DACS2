<?php

namespace App\Http\Controllers\Mother;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ActivePregnancy;
use App\Services\ReportService;
use App\Support\VietnameseDate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __invoke(Request $request, ReportService $exports)
    {
        $data = $request->validate([
            'from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            'sections' => 'required|array|max:7', 'sections.*' => 'in:weights,meals,water,moods,symptoms,appointments,kicks',
            'format' => 'nullable|in:print,xlsx',
        ]);
        $profile = ActivePregnancy::profile($request);
        $tables = collect(JournalController::SECTIONS)->only(array_intersect($data['sections'], ['weights', 'meals', 'water', 'moods', 'symptoms', 'appointments']));
        $report = [];
        foreach ($tables as $section => [$table, $title]) {
            $dateColumn = $section === 'weights' ? 'recorded_on' : 'recorded_at';
            $fields = match ($section) {
                'weights' => ['recorded_on as day', 'kg as value'],
                'water' => ['recorded_at as day', 'ml as value'],
                'meals' => ['recorded_at as day', 'food_name as value', 'grams as details'],
                default => ['recorded_at as day', 'title as value', 'notes as details'],
            };
            $report[$title] = DB::table($table)->where('pregnancy_profile_id', $profile->id)
                ->whereDate($dateColumn, '>=', $data['from'])->whereDate($dateColumn, '<=', $data['to'])
                ->orderBy($dateColumn)->get($fields);
        }
        if (in_array('kicks', $data['sections'], true)) {
            $report['Cử động thai'] = DB::table('kick_count_sessions as s')->where('s.pregnancy_profile_id', $profile->id)
                ->whereDate('s.started_at', '>=', $data['from'])->whereDate('s.started_at', '<=', $data['to'])
                ->select(['s.started_at as day', 's.notes as details'])
                ->selectSub(DB::table('kick_count_events as e')->selectRaw('COUNT(*)')->whereColumn('e.kick_count_session_id', 's.id'), 'value')
                ->orderBy('s.started_at')->get();
        }
        foreach ($report as $records) {
            foreach ($records as $record) {
                $record->day = VietnameseDate::display($record->day, withTime: true);
            }
        }
        $data['from'] = VietnameseDate::display($data['from']);
        $data['to'] = VietnameseDate::display($data['to']);
        if (($data['format'] ?? 'print') === 'xlsx') {
            return $exports->excel($report, [
                'Tài khoản' => $request->user()->name, 'Từ ngày' => $data['from'], 'Đến ngày' => $data['to'],
                'Ngày đầu kỳ kinh cuối' => VietnameseDate::display($profile->lmp), 'Cân nặng trước thai kỳ (kg)' => $profile->starting_kg,
            ]);
        }

        return response()->view('mother.report', compact('report', 'profile', 'data'))
            ->header('Cache-Control', 'private, no-store');
    }
}
