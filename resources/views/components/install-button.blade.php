{{-- Shown by app.js when the browser can add the site to the home screen. --}}
<button type="button" data-install-app {{ $attributes->merge(['class' => 'hidden']) }}>{{ __('Add to home screen') }}</button>
