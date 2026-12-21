<?php

namespace App\Notifications;

use App\Models\Evaluation;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EvaluationScheduled extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Evaluation $evaluation,
        public string $event = 'created',
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail', WebPushChannel::class];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'evaluation.'.$this->event,
            'evaluation_id' => $this->evaluation->id,
            'title' => $this->evaluation->title,
            'held_on' => $this->evaluation->held_on?->toDateString(),
            'coefficient' => $this->evaluation->coefficient,
            'max_score' => $this->evaluation->max_score,
            'status' => $this->evaluation->status?->value,
            'message' => $this->message(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject())
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line($this->message())
            ->line('Date : '.$this->evaluation->held_on?->format('d/m/Y'))
            ->line('Coefficient : '.$this->evaluation->coefficient)
            ->line('Barème : /'.$this->evaluation->max_score);
    }

    /**
     * @return array<string, mixed>
     */
    public function toWebPush(object $notifiable): array
    {
        return [
            'title' => $this->subject(),
            'body' => $this->message(),
            'data' => [
                'evaluation_id' => $this->evaluation->id,
                'event' => $this->event,
            ],
        ];
    }

    private function subject(): string
    {
        return match ($this->event) {
            'updated' => 'Évaluation modifiée : '.$this->evaluation->title,
            'cancelled' => 'Évaluation annulée : '.$this->evaluation->title,
            default => 'Nouvelle évaluation : '.$this->evaluation->title,
        };
    }

    private function message(): string
    {
        $date = $this->evaluation->held_on?->format('d/m/Y');

        return match ($this->event) {
            'updated' => 'L\'évaluation « '.$this->evaluation->title.' » a été modifiée ('.$date.').',
            'cancelled' => 'L\'évaluation « '.$this->evaluation->title.' » a été annulée.',
            default => 'Une évaluation « '.$this->evaluation->title.' » est planifiée le '.$date.'.',
        };
    }
}
