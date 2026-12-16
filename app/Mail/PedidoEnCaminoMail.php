<?php

namespace App\Mail;

use App\Models\Entrega;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PedidoEnCaminoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Entrega $entrega,
        public ?CarbonInterface $llegada,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf('Tu pedido %s va en camino', $this->entrega->pedido?->codigo),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.pedido-en-camino',
        );
    }
}
