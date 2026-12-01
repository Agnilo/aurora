<dialog id="aurora-admin-confirm" class="aurora-admin-confirm" aria-labelledby="aurora-admin-confirm-title"
    aria-describedby="aurora-admin-confirm-message" data-confirm-label="{{ t('admin.confirm_dialog.confirm') }}"
    data-delete-label="{{ t('button.delete') }}">
    <form method="dialog" class="aurora-admin-confirm-form">
        <h2 id="aurora-admin-confirm-title">{{ t('admin.confirm_dialog.title') }}</h2>
        <p id="aurora-admin-confirm-message" data-confirm-message></p>
        <div class="aurora-admin-confirm-actions">
            <button type="submit" value="cancel" class="btn btn-outline-secondary"
                autofocus>{{ t('button.cancel') }}</button>
            <button type="submit" value="confirm" class="btn btn-primary"
                data-confirm-accept>{{ t('admin.confirm_dialog.confirm') }}</button>
        </div>
    </form>
</dialog>