@php($otherLocale = app()->getLocale() === 'fil' ? 'en' : 'fil')
<form method="POST" action="{{ route('language.update') }}">
    @csrf
    <input type="hidden" name="locale" value="{{ $otherLocale }}">
    <button type="submit" lang="{{ $otherLocale }}" class="text-sm font-semibold text-[#40575a] underline decoration-[#c57d2a] underline-offset-4 hover:text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ \App\Http\Middleware\SetLocale::LANGUAGES[$otherLocale] }}</button>
</form>
