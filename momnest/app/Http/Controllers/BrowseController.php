<?php

namespace App\Http\Controllers;

use App\Models\Food;
use App\Models\FoodCategory;
use App\Models\Nutrient;
use App\Services\FoodSafetyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BrowseController extends Controller
{
    public function home(Request $request)
    {
        $showLibrary = (bool) $request->user()?->enabled;

        return view('site.home', [
            'showLibrary' => $showLibrary,
            'foods' => $showLibrary ? Food::where('active', true)->with('category')->limit(3)->get() : collect(),
            'articles' => $showLibrary ? DB::table('articles')->where('published', true)->latest()->limit(3)->get() : collect(),
        ]);
    }

    public function foods(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100', 'category' => 'nullable|integer',
            'safety' => 'nullable|in:safe,limit,avoid', 'trimester' => 'nullable|in:1,2,3',
            'nutrient' => 'nullable|exists:nutrients,code',
        ]);
        $query = Food::where('active', true)->with('category')
            ->when($filters['q'] ?? null, fn ($query, $value) => $query->where('search_name', 'like', '%'.FoodSafetyService::normalize($value).'%'))
            ->when($filters['category'] ?? null, fn ($query, $value) => $query->where('food_category_id', $value))
            ->when($filters['safety'] ?? null, fn ($query, $value) => $query->where('safety', $value))
            ->when($filters['trimester'] ?? null, fn ($query, $value) => $query->where(fn ($rule) => $rule->whereNull('trimester')->orWhere('trimester', $value)))
            ->when($filters['nutrient'] ?? null, fn ($query, $value) => $query->whereHas('nutrients', fn ($nutrients) => $nutrients->where('nutrient_code', $value)->where('food_nutrients.amount', '>', 0)));

        $foods = $query->orderBy('name')->paginate(18)->withQueryString();

        return $request->expectsJson() || $request->routeIs('api.foods')
            ? response()->json($foods)
            : view('site.foods', ['foods' => $foods, 'categories' => FoodCategory::orderBy('name')->get(), 'nutrients' => Nutrient::all()]);
    }

    public function food(Request $request, Food $food)
    {
        abort_unless($food->active, 404);
        DB::table('food_search_history')->insert([
            'food_id' => $food->id, 'user_id' => $request->user()?->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $favorite = $request->user()?->role === 'mother' && DB::table('favorite_foods')
            ->where('user_id', $request->user()->id)->where('food_id', $food->id)->exists();

        return view('site.food', ['food' => $food->load('category', 'source', 'nutrients', 'stageWarnings.source', 'ingredients'), 'favorite' => $favorite]);
    }

    public function articles(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:100']);
        $articles = DB::table('articles')->where('published', true)
            ->when($request->filled('q'), fn ($query) => $query->where('title', 'like', '%'.$request->input('q').'%'))
            ->latest()->paginate(12)->withQueryString();

        return view('site.articles', compact('articles'));
    }

    public function article(int $article)
    {
        $entry = DB::table('articles')->where('published', true)->where('id', $article)->first();
        abort_unless($entry, 404);
        $source = $entry->reference_source_id ? DB::table('reference_sources')->find($entry->reference_source_id) : null;

        return view('site.article', compact('entry', 'source'));
    }

    public function assistant(Request $request)
    {
        $question = $request->validate(['q' => 'nullable|string|max:250'])['q'] ?? '';
        $terms = collect(preg_split('/[^a-z0-9]+/', FoodSafetyService::normalize($question)))
            ->filter(fn ($term) => strlen($term) >= 3)
            ->diff(['lam', 'sao', 'nao', 'duoc', 'trong', 'giup', 'nen', 'muon', 'minh', 'biet'])
            ->unique();
        $matches = collect();
        if ($terms->isNotEmpty()) {
            $matches = DB::table('articles')->where('published', true)->get()
                ->map(function ($article) use ($terms) {
                    $title = FoodSafetyService::normalize($article->title);
                    $body = FoodSafetyService::normalize($article->body);
                    $article->score = $terms->sum(fn ($term) => str_contains($title, $term) ? 3 : (int) str_contains($body, $term));

                    return $article;
                })->filter(fn ($article) => $article->score > 1)->sortByDesc('score')->take(3);
        }

        return view('site.assistant', compact('question', 'matches'));
    }
}
