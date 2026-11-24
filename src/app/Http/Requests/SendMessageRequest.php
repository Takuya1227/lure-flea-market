<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        // 認可は MessagePolicy で行うため、ここでは true を返す
        return true;
    }

    public function rules(): array
    {
        return [
            // 本文と画像の少なくとも一方が必要
            'body'  => ['nullable', 'string', 'max:2000'],
            'image' => [
                'nullable',
                'file',
                'mimes:jpeg,png,webp',
                'max:5120', // 5MB
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'body.max'    => 'メッセージは2000文字以内で入力してください。',
            'image.mimes' => '画像はJPEG・PNG・WebP形式のみ対応しています。',
            'image.max'   => '画像は5MB以内でアップロードしてください。',
        ];
    }

    /**
     * バリデーション後の追加チェック: 本文と画像の両方が空の場合はエラー
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $hasBody  = filled($this->input('body'));
            $hasImage = $this->hasFile('image');

            if (!$hasBody && !$hasImage) {
                $validator->errors()->add('body', 'メッセージまたは画像のいずれかを入力してください。');
            }
        });
    }
}
