@php($otherLocale = app()->getLocale() === 'fil' ? 'en' : 'fil')
<form method="POST" action="{{ route('language.update') }}">
    @csrf
    <input type="hidden" name="locale" value="{{ $otherLocale }}">
    <button type="submit" lang="{{ $otherLocale }}" class="text-sm font-semibold text-body underline decoration-gold underline-offset-4 hover:text-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">{{ \App\Http\Middleware\SetLocale::LANGUAGES[$otherLocale] }}</button>
</form>
