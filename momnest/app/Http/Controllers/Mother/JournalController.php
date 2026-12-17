<?php

namespace App\Http\Controllers\Mother;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ActivePregnancy;
use App\Http\Requests\JournalRequest;
use App\Models\Food;
use App\Models\Nutrient;
use App\Services\JournalService;
use App\Services\PregnancyCalculationService;
use App\Services\WeightTrackingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class JournalController extends Controller
{
    public const SECTIONS = [
        'meals' => ['meal_items', 'Nhật ký ăn uống'],
        'water' => ['water_logs', 'Theo dõi nước uống'],
        'weights' => ['weight_logs', 'Theo dõi cân nặng'],
        'moods' => ['mood_logs', 'Nhật ký cảm xúc'],
        'symptoms' => ['symptom_logs', 'Nhật ký triệu chứng'],
        'appointments' => ['appointments', 'Lịch khám thai'],
        'memories' => ['pregnancy_memories', 'Album kỷ niệm'],
        'checklist' => ['checklist_items', 'Chuẩn bị đón bé'],
    ];

    public function index(Request $request, string $section, WeightTrackingService $weights, PregnancyCalculationService $pregnancy)
    {
        [$table, $title] = $this->section($section);
        $profile = ActivePregnancy::profile($request);
        $dateField = $section === 'weights' ? 'recorded_on' : 'recorded_at';
        $range = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
        ]);
        $query = DB::table($table)->where('pregnancy_profile_id', $profile->id)
            ->when($range['from'] ?? null, fn ($query, $date) => $query->where($dateField, '>=', $date))
            ->when($range['to'] ?? null, fn ($query, $date) => $query->where($dateField, '<', Carbon::parse($date)->addDay()->toDateString()));
        $editing = $request->filled('edit') ? (clone $query)->where('id', $request->integer('edit'))->first() : null;
        $entryNutrients = $editing && $section === 'meals'
            ? DB::table('meal_item_nutrients')->where('meal_item_id', $editing->id)->pluck('amount', 'nutrient_code') : collect();
        $pregnancyProgress = $pregnancy->calculate($profile);
        $weightSeries = $section === 'weights' ? (clone $query)->orderBy('recorded_on')->get() : collect();

        return view('mother.journal', [
            'section' => $section, 'title' => $title, 'editing' => $editing, 'entryNutrients' => $entryNutrients,
            'records' => (clone $query)->orderByDesc($dateField)->orderByDesc('id')->paginate(20)->withQueryString(),
            'foods' => $section === 'meals' ? Food::where('active', true)->with('source', 'stageWarnings.source')->orderBy('name')->get() : collect(),
            'trimester' => $pregnancyProgress['trimester'],
            'nutrients' => $section === 'meals' ? Nutrient::where('code', '<>', 'water')->get() : collect(),
            'savedMeals' => $section === 'meals' ? DB::table('saved_meals')->where('pregnancy_profile_id', $profile->id)->orderBy('name')->get() : collect(),
            'weightRange' => $section === 'weights' ? $weights->referenceRange($profile) : null,
            'weightSeries' => $weightSeries,
            'weightChart' => $section === 'weights' ? $weights->chart($profile, $weightSeries, $pregnancyProgress) : null,
            'weightTrend' => $section === 'weights' ? $weights->trend($profile, $weightSeries, $pregnancyProgress) : null,
            'baseline' => $profile->starting_kg,
            'progress' => $section === 'checklist' && (clone $query)->count() > 0
                ? round(100 * (clone $query)->where('completed', true)->count() / (clone $query)->count()) : 0,
        ]);
    }

    public function save(JournalRequest $request, string $section, JournalService $journal, ?int $entry = null)
    {
        [$table] = $this->section($section);
        $profile = ActivePregnancy::profile($request);
        $data = $request->validated();
        if ($section === 'meals') {
            $journal->meal($profile, $data, $entry);

            return redirect()->route('mother.journal', $section)->with('status', 'Đã lưu bữa ăn.');
        }

        $query = DB::table($table)->where('pregnancy_profile_id', $profile->id);
        $old = $entry === null ? null : (clone $query)->where('id', $entry)->first();
        abort_if($entry !== null && ! $old, 404);
        $file = $section === 'memories' ? $request->file('photo') : null;
        unset($data['photo']);

        $data = match ($section) {
            'water' => ['ml' => $data['ml'], 'recorded_at' => $old->recorded_at ?? now()],
            'weights' => $data,
            'checklist' => $data + ['completed' => false],
            default => collect($data)->except('completed')->all(),
        };
        if (isset($data['recorded_at'])) {
            $data['recorded_at'] = Carbon::parse($data['recorded_at'])->format('Y-m-d H:i:s');
        }

        $stored = $file?->store('memories/'.$request->user()->id, 'local');
        abort_if($file && ! $stored, 500);
        if ($stored) {
            $data['private_path'] = $stored;
        }
        $data['updated_at'] = now();
        try {
            DB::transaction(function () use ($query, $table, $profile, $entry, $section, $data) {
                if ($section === 'weights') {
                    DB::table('pregnancy_profiles')->where('id', $profile->id)->lockForUpdate()->first();
                    $duplicate = (clone $query)->where('recorded_on', $data['recorded_on'])
                        ->when($entry !== null, fn ($builder) => $builder->where('id', '<>', $entry))->exists();
                    if ($duplicate) {
                        throw ValidationException::withMessages(['recorded_on' => 'Ngày này đã có bản ghi cân nặng.']);
                    }
                }

                if ($entry !== null) {
                    $query->where('id', $entry)->update($data);
                } else {
                    DB::table($table)->insert($data + ['pregnancy_profile_id' => $profile->id, 'created_at' => now()]);
                }
            });
        } catch (Throwable $error) {
            if ($stored) {
                Storage::disk('local')->delete($stored);
            }
            throw $error;
        }
        if ($stored && ! empty($old?->private_path)) {
            Storage::disk('local')->delete($old->private_path);
        }
        if ($request->expectsJson() && $section === 'water') {
            return response()->json(['message' => 'Đã lưu nhật ký.', 'water' => (int) (clone $query)
                ->where('recorded_at', '>=', today())->where('recorded_at', '<', today()->addDay())->sum('ml')], 201);
        }

        return redirect()->route('mother.journal', $section)->with('status', 'Đã lưu nhật ký.');
    }

    public function delete(Request $request, string $section, int $entry)
    {
        [$table] = $this->section($section);
        $query = DB::table($table)->where('pregnancy_profile_id', ActivePregnancy::profile($request)->id)->where('id', $entry);
        $record = $query->first();
        abort_unless($record, 404);
        $query->delete();
        if (! empty($record->private_path)) {
            Storage::disk('local')->delete($record->private_path);
        }

        return back()->with('status', 'Đã xóa bản ghi.');
    }

    public function photo(Request $request, int $entry)
    {
        $record = DB::table('pregnancy_memories as m')
            ->join('pregnancy_profiles as p', 'p.id', '=', 'm.pregnancy_profile_id')
            ->where('p.user_id', $request->user()->id)->where('m.id', $entry)->first(['m.private_path']);
        abort_unless($record?->private_path && Storage::disk('local')->exists($record->private_path), 404);

        return Storage::disk('local')->response($record->private_path, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function copy(Request $request, JournalService $journal)
    {
        $data = $request->validate(['meal' => 'required|in:breakfast,lunch,dinner,snack']);
        $count = $journal->copyPrevious(ActivePregnancy::profile($request), $data['meal']);

        return back()->with('status', $count ? "Đã sao chép $count món." : 'Ngày hôm qua chưa ghi bữa này.');
    }

    public function undoWater(Request $request)
    {
        $query = DB::table('water_logs')->where('pregnancy_profile_id', ActivePregnancy::profile($request)->id)
            ->where('recorded_at', '>=', today())->where('recorded_at', '<', today()->addDay());
        DB::transaction(function () use ($query) {
            $last = (clone $query)->lockForUpdate()->orderByDesc('recorded_at')->orderByDesc('id')->first();
            if ($last) {
                $query->where('id', $last->id)->delete();
            }
        });

        return back()->with('status', 'Đã cập nhật nhật ký nước uống.');
    }

    private function section(string $section): array
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);

        return self::SECTIONS[$section];
    }
}
