<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn btn-main']) }}>
    {{ $slot }}
</button>
