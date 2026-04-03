<x-mail::message>
# Order Confirmation

Thank you for your purchase! Your order has been confirmed.

## Order Details
**Order Number:** {{ $order->order_number }}
**Event:** {{ $order->event->name }}
**Total:** {{ number_format($order->total, 2) }} {{ $order->currency }}
**Date:** {{ $order->paid_at->format('F j, Y g:i A') }}

## Your Tickets

@foreach($order->items as $item)
**Ticket {{ $loop->iteration }}**
Code: `{{ $item->ticket_code }}`
Type: {{ $item->ticket->name }}
Price: {{ number_format($item->price, 2) }} THB

---
@endforeach

## Event Information
**Date:** {{ $order->event->start_date->format('F j, Y') }}
**Time:** {{ $order->event->start_date->format('g:i A') }} - {{ $order->event->end_date->format('g:i A') }}
**Venue:** {{ $order->event->venue }}

Please present your ticket codes at the event entrance.

<x-mail::button :url="route('events.bizseed')">
View Event Details
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
