@props(['name'])
@php($paths = [
    'search' => 'M21 21l-4.3-4.3M10.5 18a7.5 7.5 0 1 0 0-15 7.5 7.5 0 0 0 0 15Z',
    'heart' => 'M12 20.5S3.5 15.6 3.5 9.3A4.8 4.8 0 0 1 12 6.4a4.8 4.8 0 0 1 8.5 2.9c0 6.3-8.5 11.2-8.5 11.2Z',
    'message' => 'M4 5h16v11H9.5L5 20v-4H4V5Z',
    'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7.5 8.5a7.5 7.5 0 0 1 15 0',
    'users' => 'M9 11.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm-6.5 8a6.5 6.5 0 0 1 13 0M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14a6.5 6.5 0 0 1 3.5 5.5',
    'home' => 'M4 11l8-7 8 7v9h-5.5v-6h-5v6H4v-9Z',
    'list' => 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01',
    'flag' => 'M5 21V4h13l-2.5 4.5L18 13H5',
    'check' => 'M5 12.5l4.5 4.5L19 7.5',
    'clock' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-14v5l3.5 2',
    'calendar' => 'M4 6h16v14H4V6Zm0 4.5h16M8 3.5V7m8-3.5V7',
    'camera' => 'M4 8h3.5L9 5.5h6L16.5 8H20v11H4V8Zm8 8.5a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
    'wifi' => 'M3 9.5a13 13 0 0 1 18 0M6.3 13a8.3 8.3 0 0 1 11.4 0M9.5 16.4a3.7 3.7 0 0 1 5 0M12 19.5h.01',
    'water' => 'M12 3.5s6 6.3 6 10.7a6 6 0 0 1-12 0c0-4.4 6-10.7 6-10.7Z',
    'door' => 'M6 21V3.5h12V21M3.5 21h17M14.5 12.5h.01',
    'walk' => 'M13 5.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3ZM9 21l2.5-6.5M15.5 21l-1-5-3-2.500 1-5.500-4 2-.5 3.500M12.500 8l2.500 3.500 3 .5',
    'more' => 'M5 12h.01M12 12h.01M19 12h.01',
    'close' => 'M6 6l12 12M18 6L6 18',
])
<svg {{ $attributes->merge(['class' => 'h-5 w-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $name === 'more' ? 3 : 1.9 }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] }}" /></svg>
