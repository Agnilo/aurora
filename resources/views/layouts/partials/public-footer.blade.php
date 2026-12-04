<footer class="welcome-footer">
    @include('legal.preview-links')
    <p class="welcome-footer-tagline">{{ t('welcome.tagline') }}</p>
    <span class="welcome-footer-year">© {{ now()->year }}</span>
    <div class="welcome-footer-actions">
        <span class="welcome-footer-wordmark" aria-hidden="true">
            <img class="welcome-footer-logo" src="{{ asset('images/welcome/wordmark-1024-cropped.png') }}" alt="">
        </span>
    </div>
</footer>