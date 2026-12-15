<x-app-layout>
    <x-slot name="header">
        <h2>Профиль</h2>
    </x-slot>

    <div class="stack">
        <section class="panel">
            @include('profile.partials.update-profile-information-form')
        </section>

        <section class="panel">
            @include('profile.partials.update-password-form')
        </section>

        <section class="panel">
            @include('profile.partials.delete-user-form')
        </section>
    </div>
</x-app-layout>
