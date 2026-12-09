@if($actor = $payment?->confirmationActor())
    <p class="mb-2"><strong>{{ $payment->method === \App\Models\Payment::CASH ? 'Recibido por' : 'Validado por' }}:</strong> {{ $actor->name }}</p>
@endif
