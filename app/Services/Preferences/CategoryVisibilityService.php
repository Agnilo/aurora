<?php

namespace App\Services\Preferences;

use App\Models\Category;
use App\Models\User;

class CategoryVisibilityService
{
    /**
     * @return list<int>
     */
    public function ids(User $user): array
    {
        /** @var list<int|string> $ids Category primary keys returned by the query. */
        $ids = $this->query($user)->pluck('id')->all();
        return array_map('intval', $ids);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Category>
     */
    public function categories(User $user)
    {
        return $this->query($user)->get();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Category>
     */
    private function query(User $user)
    {
        $ids = app(SurveyPreferencesService::class)->categoryIds($user);
        return Category::query()
            ->when(!empty($ids), fn($query) => $query->whereIn('id', $ids))
            ->orderBy('order');
    }
}
