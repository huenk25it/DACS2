<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Nutrient;
use App\Models\User;
use App\Notifications\PregnancyReminder;
use App\Services\FoodSafetyService;
use App\Services\RecipeService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    private const RESOURCES = [
        'users' => ['users', 'Tài khoản', 'name', []],
        'foods' => ['foods', 'Thực phẩm và món ăn', 'name', [
            'name' => ['Tên món', 'required|string|max:150'], 'food_category_id' => ['Danh mục', 'required|exists:food_categories,id'],
            'reference_source_id' => ['Nguồn', 'nullable|exists:reference_sources,id|required_if:status,reviewed'],
            'description' => ['Mô tả và nguyên liệu', 'nullable|string|max:5000|required_if:status,reviewed'],
            'image' => ['URL ảnh', 'nullable|url:http,https|max:500'], 'portion_g' => ['Khẩu phần (g)', 'required|numeric|between:1,5000'],
            'safety' => ['Độ an toàn', 'required|in:safe,limit,avoid'], 'diet' => ['Chế độ ăn', 'required|in:standard,vegetarian,vegan'],
            'allergens' => ['Dị nguyên', 'nullable|string|max:500'], 'allergens_verified' => ['Đã kiểm tra dị nguyên', 'required|boolean'],
            'preparation' => ['Cách chế biến', 'nullable|string|max:3000|required_if:status,reviewed'],
            'warning' => ['Lý do cảnh báo', 'nullable|string|max:3000|required_if:safety,avoid,limit'],
            'trimester' => ['Tam cá nguyệt', 'nullable|in:1,2,3'], 'status' => ['Kiểm duyệt', 'required|in:demo,reviewed'],
            'active' => ['Đang hiển thị', 'required|boolean'],
        ]],
        'categories' => ['food_categories', 'Danh mục thực phẩm', 'name', ['name' => ['Tên danh mục', 'required|string|max:100']]],
        'sources' => ['reference_sources', 'Nguồn tham khảo', 'title', [
            'title' => ['Tên nguồn', 'required|string|max:255'], 'url' => ['URL', 'required|url:http,https|max:500'],
        ]],
        'warnings' => ['food_safety_warnings', 'Cảnh báo theo tam cá nguyệt', 'trimester', [
            'food_id' => ['Thực phẩm', 'required|exists:foods,id'],
            'reference_source_id' => ['Nguồn', 'required|exists:reference_sources,id'],
            'trimester' => ['Tam cá nguyệt', 'required|in:1,2,3'],
            'safety' => ['Mức cảnh báo', 'required|in:limit,avoid'],
            'warning' => ['Lý do và điều kiện áp dụng', 'required|string|max:3000'],
        ]],
        'menus' => ['sample_menus', 'Thực đơn mẫu', 'name', [
            'name' => ['Tên thực đơn', 'required|string|max:150'],
            'description' => ['Mô tả', 'required|string|max:3000'],
            'reference_source_id' => ['Nguồn', 'nullable|exists:reference_sources,id|required_if:published,1'],
            'trimester' => ['Tam cá nguyệt', 'nullable|in:1,2,3'],
            'published' => ['Đã kiểm duyệt và xuất bản', 'required|boolean'],
        ]],
        'articles' => ['articles', 'Bài viết', 'title', [
            'title' => ['Tiêu đề', 'required|string|max:150'], 'category' => ['Chuyên mục', 'required|string|max:80'],
            'body' => ['Nội dung', 'required|string|max:30000'],
            'reference_source_id' => ['Nguồn', 'nullable|exists:reference_sources,id|required_if:published,1'],
            'published' => ['Đã kiểm duyệt và xuất bản', 'required|boolean'],
        ]],
        'audit' => ['admin_audit_logs', 'Nhật ký quản trị', 'resource', []],
    ];

    public function index()
    {
        return view('admin.dashboard', ['stats' => [
            'Tài khoản' => DB::table('users')->count(),
            'Tài khoản mới trong tháng' => DB::table('users')->where('created_at', '>=', today()->startOfMonth())->count(),
            'Phiên hoạt động hôm nay' => DB::table('sessions')->whereNotNull('user_id')->where('last_activity', '>=', today()->timestamp)->distinct()->count('user_id'),
            'Phiên hoạt động 30 ngày' => DB::table('sessions')->whereNotNull('user_id')->where('last_activity', '>=', today()->subDays(30)->timestamp)->distinct()->count('user_id'),
            'Hồ sơ hoạt động' => DB::table('pregnancy_profiles')->where('active', true)->count(),
            'Thực phẩm và món ăn' => DB::table('foods')->count(),
            'Lượt tra cứu' => DB::table('food_search_history')->count(),
            'Mục nhật ký bữa ăn' => DB::table('meal_items')->count(),
        ]]);
    }

    public function resource(Request $request, string $resource)
    {
        [$table, $title, $name, $fields] = $this->definition($resource);
        $filters = $request->validate(['q' => 'nullable|string|max:120', 'order' => 'nullable|in:asc,desc']);
        $rows = DB::table($table)->when($filters['q'] ?? null, fn ($query, $value) => $query->where($name, 'like', '%'.$value.'%'))
            ->orderBy($name, $filters['order'] ?? 'asc')->orderBy('id')->paginate(20)->withQueryString();
        $entry = $fields && $request->filled('edit') ? DB::table($table)->find($request->integer('edit')) : null;

        return view('admin.resource', [
            'rows' => $rows, 'title' => $title, 'name' => $name, 'fields' => $fields, 'resource' => $resource,
            'entry' => $entry, 'categories' => DB::table('food_categories')->orderBy('name')->pluck('name', 'id'),
            'sources' => DB::table('reference_sources')->orderBy('title')->pluck('title', 'id'),
            'foods' => in_array($resource, ['warnings', 'menus'], true) ? DB::table('foods')->orderBy('name')->pluck('name', 'id') : collect(),
            'menuItems' => $resource === 'menus' && $entry ? DB::table('sample_menu_items as i')->join('foods as f', 'f.id', '=', 'i.food_id')
                ->where('i.sample_menu_id', $entry->id)->get(['i.*', 'f.name']) : collect(),
            'nutrients' => $resource === 'foods' ? Nutrient::all() : collect(),
            'values' => $resource === 'foods' && $entry
                ? DB::table('food_nutrients')->where('food_id', $entry->id)->pluck('amount', 'nutrient_code') : collect(),
            'ingredientChoices' => $resource === 'foods' ? DB::table('foods')
                ->where(fn ($query) => $query->where('active', true)
                    ->when($entry, fn ($group) => $group->orWhereIn('id', DB::table('recipe_ingredients')
                        ->where('recipe_food_id', $entry->id)->select('ingredient_food_id'))))
                ->whereNotIn('id', DB::table('recipe_ingredients')->select('recipe_food_id'))
                ->when($entry, fn ($query) => $query->where('id', '<>', $entry->id))->orderBy('name')->pluck('name', 'id') : collect(),
            'recipeIngredients' => $resource === 'foods' && $entry ? DB::table('recipe_ingredients')->where('recipe_food_id', $entry->id)
                ->get(['ingredient_food_id as food_id', 'grams'])->map(fn ($row) => (array) $row)->all() : [],
        ]);
    }

    public function save(Request $request, RecipeService $recipes, string $resource, ?int $entry = null)
    {
        [$table, , , $fields] = $this->definition($resource);
        abort_unless($fields, 403);
        $rules = collect($fields)->map(fn ($field) => $field[1])->all();
        if ($resource === 'categories') {
            $rules['name'] = ['required', 'string', 'max:100', Rule::unique($table)->ignore($entry)];
        }
        if ($resource === 'foods') {
            $rules += [
                'nutrients' => 'sometimes|array|max:12', 'nutrients.*' => 'nullable|numeric|between:0,100000',
                'ingredients' => 'sometimes|array|max:20', 'ingredients.*' => 'array:food_id,grams',
                'ingredients.*.food_id' => 'nullable|integer|exists:foods,id', 'ingredients.*.grams' => 'nullable|numeric|between:0.01,5000',
            ];
        }
        if ($resource === 'warnings') {
            $rules['trimester'] = ['required', 'in:1,2,3',
                Rule::unique($table)->where('food_id', $request->integer('food_id'))->ignore($entry)];
        }
        if ($resource === 'menus' && $request->boolean('published') && (! $entry
            || ! DB::table('sample_menu_items')->where('sample_menu_id', $entry)->exists())) {
            return back()->withInput()->withErrors(['published' => 'Lưu thực đơn và thêm món trước khi xuất bản.']);
        }

        $data = $request->validate($rules);
        $data['updated_at'] = now();
        if ($resource === 'foods') {
            $data['search_name'] = FoodSafetyService::normalize($data['name']);
        }

        DB::transaction(function () use ($request, $recipes, $resource, $table, $entry, $data) {
            $values = $data['nutrients'] ?? [];
            $ingredients = $data['ingredients'] ?? null;
            unset($data['nutrients'], $data['ingredients']);
            if ($entry !== null) {
                abort_unless(DB::table($table)->where('id', $entry)->lockForUpdate()->first(), 404);
                DB::table($table)->where('id', $entry)->update($data);
                $id = $entry;
            } else {
                $id = DB::table($table)->insertGetId($data + ['created_at' => now()]);
            }
            if ($resource === 'foods') {
                $isRecipe = $ingredients !== null
                    ? $recipes->saveIngredients($id, $ingredients)
                    : DB::table('recipe_ingredients')->where('recipe_food_id', $id)->exists();
                if (! $isRecipe) {
                    DB::table('food_nutrients')->where('food_id', $id)->delete();
                    foreach (Nutrient::where('code', '<>', 'water')->pluck('code') as $code) {
                        if (isset($values[$code])) {
                            DB::table('food_nutrients')->insert(['food_id' => $id, 'nutrient_code' => $code, 'amount' => $values[$code]]);
                        }
                    }
                } elseif ($ingredients === null) {
                    $recipes->refresh($id);
                }
                $recipes->refreshDependentRecipes($id);
            }
            $this->audit($request, $resource, $id, $entry ? 'update' : 'create');
        }, 3);

        return redirect()->route('admin.resource', $resource)->with('status', 'Đã lưu dữ liệu.');
    }

    public function delete(Request $request, RecipeService $recipes, string $resource, int $entry)
    {
        [$table, , , $fields] = $this->definition($resource);
        abort_unless($fields, 403);
        try {
            DB::transaction(function () use ($request, $recipes, $resource, $table, $entry) {
                $query = DB::table($table)->where('id', $entry);
                abort_unless($query->exists(), 404);
                $resource === 'foods' ? $query->update(['active' => false, 'updated_at' => now()]) : $query->delete();
                if ($resource === 'foods') {
                    $recipes->refreshDependentRecipes($entry);
                }
                $this->audit($request, $resource, $entry, $resource === 'foods' ? 'archive' : 'delete');
            });
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 547) {
                throw $exception;
            }

            return back()->withErrors(['delete' => 'Mục này đang được sử dụng. Hãy cập nhật các mục liên quan trước.']);
        }

        return back()->with('status', 'Đã cập nhật danh mục quản trị.');
    }

    public function broadcast(Request $request)
    {
        $data = $request->validate(['message' => 'required|string|max:500']);
        User::where('role', 'mother')->where('enabled', true)->chunkById(100, function ($users) use ($data) {
            foreach ($users as $user) {
                $user->notify(new PregnancyReminder($data['message']));
            }
        });
        $this->audit($request, 'notifications', 0, 'broadcast');

        return back()->with('status', 'Đã gửi thông báo.');
    }

    public function accountStatus(Request $request, int $entry)
    {
        $data = $request->validate(['enabled' => 'required|boolean']);
        DB::transaction(function () use ($request, $entry, $data) {
            $user = User::where('role', 'mother')->lockForUpdate()->findOrFail($entry);
            $user->forceFill(['enabled' => $data['enabled'], 'remember_token' => null])->save();
            if (! $data['enabled']) {
                DB::table('sessions')->where('user_id', $entry)->delete();
            }
            $this->audit($request, 'users', $entry, $data['enabled'] ? 'enable' : 'disable');
        });

        return back()->with('status', 'Đã cập nhật trạng thái tài khoản.');
    }

    public function menuItem(Request $request, int $entry, ?int $item = null)
    {
        DB::transaction(function () use ($request, $entry, $item) {
            abort_unless(DB::table('sample_menus')->where('id', $entry)->lockForUpdate()->first(), 404);
            if ($item !== null) {
                abort_unless(DB::table('sample_menu_items')->where('sample_menu_id', $entry)->where('id', $item)->delete(), 404);
                if (! DB::table('sample_menu_items')->where('sample_menu_id', $entry)->exists()) {
                    DB::table('sample_menus')->where('id', $entry)->update(['published' => false, 'updated_at' => now()]);
                }
            } else {
                $data = $request->validate([
                    'food_id' => ['required', Rule::exists('foods', 'id')->where('active', true)->where('status', 'reviewed')->where('safety', 'safe')],
                    'meal' => 'required|in:breakfast,lunch,dinner,snack', 'grams' => 'required|numeric|between:1,5000',
                ]);
                $key = ['sample_menu_id' => $entry, 'food_id' => $data['food_id'], 'meal' => $data['meal']];
                DB::table('sample_menu_items')->updateOrInsert($key, ['grams' => $data['grams']]);
            }
            $this->audit($request, 'menus', $entry, $item === null ? 'add-item' : 'remove-item');
        });

        return back()->with('status', 'Đã cập nhật món trong thực đơn.');
    }

    private function definition(string $resource): array
    {
        abort_unless(isset(self::RESOURCES[$resource]), 404);

        return self::RESOURCES[$resource];
    }

    private function audit(Request $request, string $resource, int $id, string $operation): void
    {
        DB::table('admin_audit_logs')->insert([
            'user_id' => $request->user()->id, 'resource' => $resource, 'resource_id' => $id,
            'operation' => $operation, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
