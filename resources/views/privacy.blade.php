<x-guest-layout>
    <div class="mb-7">
        <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">Your information</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42]">Privacy Notice</h1>
        <p class="mt-2 text-sm leading-6 text-[#52676a]">How Tahanap uses information to help people find and offer rooms.</p>
    </div>

    <div class="space-y-5 text-sm leading-6 text-[#40575a]">
        <section>
            <h2 class="font-semibold text-[#123f42]">Information we collect</h2>
            <p class="mt-1">When you create an account, we store your name, email address, account type, password hash, and the time you accepted this notice. Profile and contact details you later provide are stored with your account.</p>
        </section>

        <section>
            <h2 class="font-semibold text-[#123f42]">How it is used</h2>
            <p class="mt-1">Account information supports sign-in, account management, room inquiries, visit coordination, and listing administration. Details you submit with an inquiry or visit request are shared with the landlord responsible for that listing so they can respond.</p>
        </section>

        <section>
            <h2 class="font-semibold text-[#123f42]">Visibility and retention</h2>
            <p class="mt-1">Your account email and other private contact details are not intended for public listing pages. If you publish a listing, users with a verified email can see your name and any phone number you provide. We retain information while needed to provide the service and meet applicable obligations. You can update your profile or delete your account from Account settings.</p>
        </section>

        <section>
            <h2 class="font-semibold text-[#123f42]">Keeping information safe</h2>
            <p class="mt-1">Tahanap applies account access controls and standard safeguards. Do not share your password. Contact the Tahanap administrator if you need help with an account data request.</p>
        </section>
    </div>

    <div class="mt-8 flex items-center justify-between border-t border-[#eeeae2] pt-5 text-sm">
        <a href="{{ url()->previous() }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">Go back</a>
        <a href="{{ route('register') }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">Create account</a>
    </div>
</x-guest-layout>
