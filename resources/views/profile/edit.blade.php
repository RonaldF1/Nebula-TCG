<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>

            {{-- Mis compras --}}
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <section class="max-w-xl">
                    <header>
                        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                            {{ __('Mis compras') }}
                        </h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            {{ __('Aquí verás el historial de tus pedidos una vez que realices tu primera compra.') }}
                        </p>
                    </header>

                    <div class="mt-6">
                        {{--
                            Cuando exista el modelo Order (Fase 2/5), reemplazar por algo como:

                            @forelse (auth()->user()->orders as $order)
                                <div class="border-b py-3 flex justify-between text-sm">
                                    <span>#{{ $order->numero_seguimiento }}</span>
                                    <span>{{ $order->created_at->format('d/m/Y') }}</span>
                                    <span>₡{{ number_format($order->total, 2) }}</span>
                                    <span class="capitalize">{{ $order->estado }}</span>
                                </div>
                            @empty
                                <p class="text-sm text-gray-500">Todavía no tienes pedidos.</p>
                            @endforelse
                        --}}
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            {{ __('Todavía no tienes pedidos.') }}
                        </p>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
