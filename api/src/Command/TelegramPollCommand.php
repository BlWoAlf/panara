<?php

namespace App\Command;

use App\Service\OrderService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:telegram:poll', description: 'Poll Telegram for messages')]
final class TelegramPollCommand extends Command
{
    public function __construct(
        private readonly OrderService $orders,
        #[Autowire('%env(default::TELEGRAM_BOT_TOKEN)%')]
        private readonly ?string $token,
        #[Autowire('%env(default::TELEGRAM_ALLOWED_USER_IDS)%')]
        private readonly ?string $allowedUserIds,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!preg_match('/^\d+:[A-Za-z0-9_-]+$/D', $this->token ?? '')) {
            $output->writeln('<error>Set a valid TELEGRAM_BOT_TOKEN.</error>');

            return self::FAILURE;
        }
        if (!preg_match('/^\s*\d+(?:\s*,\s*\d+)*\s*$/D', $this->allowedUserIds ?? '')) {
            $output->writeln('<error>Set TELEGRAM_ALLOWED_USER_IDS to a comma-separated list of Telegram user IDs.</error>');

            return self::FAILURE;
        }

        $allowedIds = array_map('trim', explode(',', $this->allowedUserIds));
        $offset = 0;
        $output->writeln('Polling Telegram. Press Ctrl+C to stop.');

        while (true) {
            try {
                $updates = $this->request('getUpdates', [
                    'offset' => $offset,
                    'timeout' => 25,
                    'allowed_updates' => ['message', 'callback_query'],
                ]);
                foreach ($updates as $update) {
                    if (isset($update['callback_query'])) {
                        $this->handleCallback($update['callback_query'], $allowedIds);
                    } else {
                        $this->handleMessage($update['message'] ?? [], $allowedIds);
                    }
                    $offset = $update['update_id'] + 1;
                }
            } catch (\RuntimeException $exception) {
                $output->writeln('<error>'.$exception->getMessage().'</error>');

                return self::FAILURE;
            }
        }
    }

    private function handleMessage(array $message, array $allowedIds): void
    {
        if (($message['chat']['type'] ?? null) !== 'private'
            || !in_array((string) ($message['from']['id'] ?? ''), $allowedIds, true)
        ) {
            return;
        }

        $chatId = $message['chat']['id'];
        switch (trim($message['text'] ?? '')) {
            case '/start':
                $this->sendMenu($chatId);
                break;
            case '/orders':
                $this->sendOrders($chatId);
                break;
        }
    }

    private function handleCallback(array $callback, array $allowedIds): void
    {
        $chat = $callback['message']['chat'] ?? [];
        $this->request('answerCallbackQuery', ['callback_query_id' => $callback['id']]);

        if (($chat['type'] ?? null) !== 'private'
            || !in_array((string) ($callback['from']['id'] ?? ''), $allowedIds, true)
        ) {
            return;
        }

        switch ($callback['data'] ?? null) {
            case 'start':
                $this->sendMenu($chat['id']);
                break;
            case 'orders':
                $this->sendOrders($chat['id']);
                break;
        }
    }

    private function sendMenu(int $chatId): void
    {
        $this->request('sendMessage', [
            'chat_id' => $chatId,
            'text' => 'Меню',
            'reply_markup' => [
                'inline_keyboard' => [[
                    ['text' => 'Список работ', 'callback_data' => 'orders'],
                ]],
            ],
        ]);
    }

    private function sendOrders(int $chatId): void
    {
        $lines = [];
        foreach ($this->orders->getOrders(1, 10) as $order) {
            $lines[] = sprintf(
                '#%d | %s | %s | статус %d',
                $order->getId(),
                $order->getWorkDatetime()->format('d.m.Y H:i'),
                $order->getVehicle() ? $order->getVehicle()->getName() : 'Авто не указан',
                $order->getStatus(),
            );
        }

        $this->request('sendMessage', [
            'chat_id' => $chatId,
            'text' => $lines ? implode("\n", $lines) : 'Заявок пока нет.',
            'reply_markup' => [
                'inline_keyboard' => [[
                    ['text' => 'Назад', 'callback_data' => 'start'],
                ]],
            ],
        ]);
    }

    private function request(string $method, array $payload): array|true
    {
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/json',
            'content' => json_encode($payload, JSON_THROW_ON_ERROR),
            'timeout' => 35,
            'ignore_errors' => true,
            'follow_location' => 0,
        ]]);
        $body = @file_get_contents('https://api.telegram.org/bot'.$this->token.'/'.$method, false, $context);
        $response = $body === false ? null : json_decode($body, true);

        $result = $response['result'] ?? null;
        $validResult = $method === 'answerCallbackQuery' ? $result === true : is_array($result);
        if (($response['ok'] ?? false) !== true || !$validResult) {
            throw new \RuntimeException(sprintf(
                'Telegram %s failed (API error code: %d).',
                $method,
                $response['error_code'] ?? 0,
            ));
        }

        return $result;
    }
}
