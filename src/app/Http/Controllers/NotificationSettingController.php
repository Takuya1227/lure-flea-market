<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationSettingController extends Controller
{
    /**
     * 通知設定画面を表示
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        // デフォルト値: 全て ON
        $settings = array_merge([
            'new_message'        => true,
            'lure_sold'          => true,
            'transaction_status' => true,
            'price_changed'      => true,
        ], $user->notification_settings ?? []);

        return view('mypage.notification-settings', compact('user', 'settings'));
    }

    /**
     * 通知設定を更新
     */
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'new_message'        => ['nullable', 'in:0,1'],
            'lure_sold'          => ['nullable', 'in:0,1'],
            'transaction_status' => ['nullable', 'in:0,1'],
            'price_changed'      => ['nullable', 'in:0,1'],
        ]);

        $settings = [
            'new_message'        => $request->input('new_message', '0') === '1',
            'lure_sold'          => $request->input('lure_sold', '0') === '1',
            'transaction_status' => $request->input('transaction_status', '0') === '1',
            'price_changed'      => $request->input('price_changed', '0') === '1',
        ];

        $request->user()->update(['notification_settings' => $settings]);

        return redirect()->route('mypage.notifications.edit')
            ->with('success', '通知設定を保存しました。');
    }
}
