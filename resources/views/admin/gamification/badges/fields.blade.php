<div class="mb-3">
    <label class="form-label" for="badge-name">{{ t('admin.consistency.name') }}</label>
    <input id="badge-name" type="text" name="name" class="form-control @error('name') is-invalid @enderror"
        value="{{ old('name', $badge?->name) }}" required>
    @error('name')
    <div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
    <label class="form-label" for="badge-description">{{ t('goals.description') }}</label>
    <textarea id="badge-description" name="description" class="form-control @error('description') is-invalid @enderror"
        rows="3">{{ old('description', $badge?->description) }}</textarea>
    @error('description')
    <div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-4">
    <label class="form-label" for="badge-icon">{{ t('admin.badge_image') }}</label>
    @if($badge?->icon_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($badge->icon_path))
        <div class="mb-2"><img src="{{ asset('storage/' . $badge->icon_path) }}" alt="" width="64" height="64"></div>
    @elseif($badge)
        <div class="mb-2"><x-lucide-medal class="aurora-icon text-muted" width="40" height="40" aria-hidden="true" /></div>
    @endif
    <input id="badge-icon" type="file" name="icon" class="form-control @error('icon') is-invalid @enderror"
        accept=".png,.jpg,.jpeg,.webp,.gif,image/png,image/jpeg,image/webp,image/gif">
    <div class="form-text">{{ t('admin.badge_icon_hint_formats') }}</div>
    @error('icon')
    <div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-4">
    <label class="form-label" for="badge-active">{{ t('mascot.admin.status') }}</label>
    <select id="badge-active" name="active" class="form-select @error('active') is-invalid @enderror" required>
        <option value="1" @selected((string) old('active', $badge ? (int) $badge->active : 1) === '1')>
            {{ t('mascot.admin.published') }}</option>
        <option value="0" @selected((string) old('active', $badge ? (int) $badge->active : 1) === '0')>
            {{ t('mascot.admin.draft') }}</option>
    </select>
    <div class="form-text">{{ t('badges.admin_draft_hint') }}</div>
    @error('active')
    <div class="invalid-feedback">{{ $message }}</div>@enderror
</div>