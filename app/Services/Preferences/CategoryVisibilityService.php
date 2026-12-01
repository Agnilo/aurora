<?php

namespace App\Services\Preferences;

use App\Models\Category;
use App\Models\User;

class CategoryVisibilityService
{
    public function ids(User $user): array
    {
        return $this->query($user)->pluck('id')->map(fn($id) => (int) $id)->all();
    }

    public function categories(User $user)
    {
        return $this->query($user)->get();
    }

    private function query(User $user)
    {
        $ids = app(SurveyPreferencesService::class)->categoryIds($user);
        return Category::query()
            ->when(!empty($ids), fn($query) => $query->whereIn('id', $ids))
            ->orderBy('order');
    }
}
