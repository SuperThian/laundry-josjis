@if (config('services.turnstile.enabled') && config('services.turnstile.site_key'))
    @once
        @push('scripts')<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>@endpush
    @endonce
    <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-appearance="interaction-only" data-theme="light"></div>
    @error('cf-turnstile-response')<p class="error">{{ $message }}</p>@enderror
@endif
