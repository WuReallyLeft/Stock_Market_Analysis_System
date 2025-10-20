<x-guest-layout>
    <div class="mb-4 text-sm text-gray-400">
        {{ __('這是應用程式的安全區域。請在繼續之前確認您的密碼。') }}
    </div>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('密碼')" class="text-gray-300" />

            <x-text-input id="password" class="block mt-1 w-full bg-gray-900 text-gray-300 border-gray-600"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex justify-end mt-4">
            <x-primary-button>
                {{ __('確認') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
