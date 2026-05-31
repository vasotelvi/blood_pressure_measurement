<?php

namespace App\Http\Controllers;

use App\Models\CloudAccount;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    /**
     * Создает инвойс в Monobank и возвращает ссылку на оплату
     */
    public function createInvoice(Request $request)
    {
        $request->validate([
            'cloud_id' => 'required|string',
            'plan' => 'required|string', // Например: premium
        ]);

        $cloudId = $request->input('cloud_id');
        $planSlug = $request->input('plan');

        // Находим роль
        $role = Role::where('slug', $planSlug)->first();
        if (!$role || in_array($planSlug, ['free', 'banned'])) {
            return response()->json(['error' => 'Invalid plan'], 400);
        }

        // Для примера зададим жесткую цену (в копейках), например 100 грн = 10000 копеек
        // В реальном проекте цену можно хранить в таблице roles.
        $amount = 10000;

        // Инициализируем аккаунт если его нет
        $account = CloudAccount::firstOrCreate(
            ['cloud_id' => $cloudId],
            ['role' => 'free']
        );

        $orderReference = uniqid('order_') . '_' . $account->id;

        $token = env('MONOBANK_X_TOKEN');
        if (!$token) {
            return response()->json(['error' => 'Payment gateway not configured'], 500);
        }

        // Запрос к API Монобанка
        $response = Http::withHeaders([
            'X-Token' => $token
        ])->post('https://api.monobank.ua/api/merchant/invoice/create', [
                    'amount' => $amount,
                    'ccy' => 980, // UAH
                    'merchantPaymInfo' => [
                        'reference' => $orderReference,
                        'destination' => 'Добровільна оплата за ІТ-послуги (Cloud Access: ' . $planSlug . ')',
                        'comment' => 'Cloud ID: ' . $cloudId,
                        'basketOrder' => [
                            [
                                'name' => 'ІТ-послуги (Доступ: ' . $planSlug . ')',
                                'qty' => 1,
                                'sum' => $amount,
                                'icon' => '',
                                'unit' => 'шт.',
                            ]
                        ]
                    ],
                    'redirectUrl' => env('FRONTEND_URL', env('APP_URL')) . '/app/user?payment=success',
                    'webHookUrl' => env('APP_URL') . '/api/payment/webhook',
                    'validity' => 3600 // 1 hour
                ]);

        if ($response->successful()) {
            return response()->json([
                'pageUrl' => $response->json('pageUrl')
            ]);
        }

        Log::error('Monobank Create Invoice Error: ' . $response->body());
        return response()->json(['error' => 'Failed to create invoice'], 500);
    }

    /**
     * Webhook от Monobank об успешной/неуспешной оплате
     */
    public function webhook(Request $request)
    {
        // В реальном проекте тут нужна проверка подписи (X-Sign) для безопасности.
        // Сейчас реализуем базовую логику.

        $data = $request->all();
        Log::info('Monobank Webhook: ', $data);

        if (isset($data['status']) && $data['status'] === 'success') {
            $reference = $data['reference'] ?? ''; // order_ID

            // Парсим ID аккаунта из reference
            $parts = explode('_', $reference);
            $accountId = end($parts);

            if (is_numeric($accountId)) {
                $account = CloudAccount::find($accountId);
                if ($account) {
                    // Активируем премиум
                    $account->update(['role' => 'premium']);
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * Возвращает список тарифов и их ограничения
     */
    public function plans()
    {
        $plans = Role::whereIn('slug', ['free', 'premium'])->get();
        return response()->json([
            'plans' => $plans
        ]);
    }
}
