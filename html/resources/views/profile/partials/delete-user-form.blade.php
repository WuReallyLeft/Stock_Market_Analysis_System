<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-200">
            {{ __('刪除帳號') }}
        </h2>

        <p class="mt-1 text-sm text-gray-400">
            {{ __('一旦您的帳號被刪除，其所有的資源和資料將被永久刪除。在刪除您的帳號前，請下載任何您希望保留的資料或資訊。') }}
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('刪除帳號') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 bg-gray-800">
            @csrf
            @method('delete')

            <h2 class="text-lg font-medium text-gray-200">
                {{ __('您確定要刪除您的帳號嗎？') }}
            </h2>

            <p class="mt-1 text-sm text-gray-400">
                {{ __('一旦您的帳號被刪除，其所有的資源和資料將被永久刪除。請輸入您的密碼以確認您要永久刪除您的帳號。') }}
            </p>

            <div class="mt-6">
                <x-input-label for="password" value="{{ __('密碼') }}" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4 bg-gray-900 text-gray-300 border-gray-600"
                    placeholder="{{ __('密碼') }}"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('取消') }}
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    {{ __('刪除帳號') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
