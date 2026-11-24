<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">通知設定</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8 space-y-5">

            @if (session('success'))
                <div class="flex items-start gap-3 p-4 bg-white border border-gray-200 border-l-4 border-l-green-500 rounded-lg shadow-sm">
                    <svg class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span class="text-sm text-gray-800">{{ session('success') }}</span>
                </div>
            @endif

            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="font-medium text-gray-900">メール通知設定</h3>
                    <p class="text-sm text-gray-500 mt-1">受け取るメール通知をON/OFFで管理できます。</p>
                </div>

                <form action="{{ route('mypage.notifications.update') }}" method="POST" class="p-6 space-y-5"
                      x-data="{
                          settings: {
                              new_message:        {{ $settings['new_message'] ? 'true' : 'false' }},
                              lure_sold:          {{ $settings['lure_sold'] ? 'true' : 'false' }},
                              transaction_status: {{ $settings['transaction_status'] ? 'true' : 'false' }},
                              price_changed:      {{ $settings['price_changed'] ? 'true' : 'false' }},
                          }
                      }">
                    @csrf
                    @method('PATCH')

                    {{-- 新着メッセージ --}}
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-900">新着メッセージ</p>
                            <p class="text-xs text-gray-500">取引相手からメッセージが届いたときに通知</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="new_message" :value="settings.new_message ? '1' : '0'">
                            <button type="button"
                                    @click="settings.new_message = !settings.new_message"
                                    :class="settings.new_message ? 'bg-blue-500' : 'bg-gray-200'"
                                    class="relative inline-flex items-center w-11 h-6 rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-1">
                                <span :class="settings.new_message ? 'translate-x-6' : 'translate-x-1'"
                                      class="inline-block w-4 h-4 bg-white rounded-full shadow transition-transform"></span>
                            </button>
                        </label>
                    </div>

                    {{-- 商品が売れた --}}
                    <div class="flex items-center justify-between border-t border-gray-100 pt-5">
                        <div>
                            <p class="text-sm font-medium text-gray-900">商品が売れた</p>
                            <p class="text-xs text-gray-500">出品した商品が購入されたときに通知</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="lure_sold" :value="settings.lure_sold ? '1' : '0'">
                            <button type="button"
                                    @click="settings.lure_sold = !settings.lure_sold"
                                    :class="settings.lure_sold ? 'bg-blue-500' : 'bg-gray-200'"
                                    class="relative inline-flex items-center w-11 h-6 rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-1">
                                <span :class="settings.lure_sold ? 'translate-x-6' : 'translate-x-1'"
                                      class="inline-block w-4 h-4 bg-white rounded-full shadow transition-transform"></span>
                            </button>
                        </label>
                    </div>

                    {{-- 取引ステータス変更 --}}
                    <div class="flex items-center justify-between border-t border-gray-100 pt-5">
                        <div>
                            <p class="text-sm font-medium text-gray-900">取引ステータス変更</p>
                            <p class="text-xs text-gray-500">発送・受取・完了・キャンセルなどのステータス変更時に通知</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="transaction_status" :value="settings.transaction_status ? '1' : '0'">
                            <button type="button"
                                    @click="settings.transaction_status = !settings.transaction_status"
                                    :class="settings.transaction_status ? 'bg-blue-500' : 'bg-gray-200'"
                                    class="relative inline-flex items-center w-11 h-6 rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-1">
                                <span :class="settings.transaction_status ? 'translate-x-6' : 'translate-x-1'"
                                      class="inline-block w-4 h-4 bg-white rounded-full shadow transition-transform"></span>
                            </button>
                        </label>
                    </div>

                    {{-- お気に入り商品値下げ --}}
                    <div class="flex items-center justify-between border-t border-gray-100 pt-5">
                        <div>
                            <p class="text-sm font-medium text-gray-900">お気に入り商品値下げ</p>
                            <p class="text-xs text-gray-500">いいねした商品が値下げされたときに通知</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="price_changed" :value="settings.price_changed ? '1' : '0'">
                            <button type="button"
                                    @click="settings.price_changed = !settings.price_changed"
                                    :class="settings.price_changed ? 'bg-blue-500' : 'bg-gray-200'"
                                    class="relative inline-flex items-center w-11 h-6 rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-1">
                                <span :class="settings.price_changed ? 'translate-x-6' : 'translate-x-1'"
                                      class="inline-block w-4 h-4 bg-white rounded-full shadow transition-transform"></span>
                            </button>
                        </label>
                    </div>

                    <div class="border-t border-gray-100 pt-5">
                        <button type="submit"
                                class="w-full py-2.5 bg-blue-500 hover:bg-blue-600 text-white font-medium rounded-lg transition text-sm">
                            設定を保存する
                        </button>
                    </div>
                </form>
            </div>

            <div class="text-center">
                <a href="{{ route('dashboard') }}" class="text-sm text-indigo-600 hover:underline">
                    マイページに戻る
                </a>
            </div>

        </div>
    </div>
</x-app-layout>
