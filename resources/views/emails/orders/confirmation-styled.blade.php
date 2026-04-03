<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Event Tickets</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #4B2976 0%, #B53A70 100%);
            color: #333;
        }
        .email-container {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
            background: linear-gradient(135deg, #4B2976 0%, #B53A70 100%);
            padding: 40px 20px;
        }
        .success-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .success-title {
            color: white;
            font-size: 24px;
            font-weight: 500;
            margin: 0 0 10px 0;
        }
        .success-subtitle {
            color: rgba(255, 255, 255, 0.9);
            font-size: 16px;
            margin: 0;
        }
        .order-info {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            color: white;
        }
        .order-info h3 {
            margin: 0 0 15px 0;
            font-size: 18px;
            font-weight: 600;
        }
        .order-detail {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
        }
        .order-detail strong {
            font-weight: 600;
        }
        .ticket-container {
            margin-bottom: 30px;
        }
        .ticket {
            background: white;
            border-radius: 20px;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            margin-bottom: 20px;
        }
        .contact-card {
            padding: 20px;
        }
        .contact-header {
            background: linear-gradient(90deg, #4B2976 18%, #B53A70 100%);
            border-radius: 10px;
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }
        .avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
            flex-shrink: 0;
        }
        .contact-info {
            flex: 1;
            color: white;
        }
        .contact-name {
            font-size: 18px;
            font-weight: 600;
            margin: 0 0 4px 0;
        }
        .contact-title {
            font-size: 14px;
            margin: 0 0 2px 0;
            opacity: 0.9;
        }
        .contact-org {
            font-size: 12px;
            margin: 0;
            opacity: 0.8;
        }
        .event-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .event-details h4 {
            margin: 0 0 10px 0;
            color: #4B2976;
            font-size: 16px;
            font-weight: 600;
        }
        .event-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 6px;
            font-size: 13px;
            color: #666;
        }
        .ticket-barcode {
            padding: 20px;
            border-top: 1px dashed #e0e0e0;
            text-align: center;
        }
        .serial-number {
            font-size: 14px;
            color: #666;
            margin-bottom: 15px;
        }
        .barcode-placeholder {
            background: #000;
            height: 60px;
            width: 80%;
            margin: 0 auto;
            background-image: repeating-linear-gradient(
                90deg,
                #000 0px,
                #000 2px,
                #fff 2px,
                #fff 4px
            );
        }
        .social-icons {
            display: flex;
            gap: 8px;
            justify-content: center;
            margin-top: 15px;
        }
        .social-icon {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #f0f0f0;
        }
        .cta-button {
            display: inline-block;
            background: white;
            color: #4B2976;
            padding: 12px 24px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            margin: 20px auto;
            text-align: center;
        }
        .footer {
            text-align: center;
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
            margin-top: 30px;
        }
        @media (max-width: 600px) {
            .email-container {
                padding: 20px 10px;
            }
            .contact-header {
                flex-direction: column;
                text-align: center;
            }
            .event-info {
                flex-direction: column;
                gap: 4px;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Success Header -->
        <div class="success-header">
            <h1 class="success-title">Purchase successful!</h1>
            <p class="success-subtitle">Your tickets are ready</p>
        </div>

        <!-- Order Information -->
        <div class="order-info">
            <h3>Order Details</h3>
            <div class="order-detail">
                <span>Order Number:</span>
                <strong>{{ $order->order_number }}</strong>
            </div>
            <div class="order-detail">
                <span>Event:</span>
                <strong>{{ $order->event->name }}</strong>
            </div>
            <div class="order-detail">
                <span>Total:</span>
                <strong>{{ number_format($order->total / 100, 2) }} {{ $order->currency }}</strong>
            </div>
            <div class="order-detail">
                <span>Date:</span>
                <strong>{{ $order->paid_at->format('F j, Y g:i A') }}</strong>
            </div>
        </div>

        <!-- Tickets -->
        <div class="ticket-container">
            @foreach($order->items as $index => $item)
            <div class="ticket">
                <!-- Contact Card Section -->
                <div class="contact-card">
                    <div class="contact-header">
                        <div class="avatar">
                            {{ substr($order->user->name ?? 'U', 0, 1) }}
                        </div>
                        <div class="contact-info">
                            <h3 class="contact-name">{{ $order->user->name ?? 'Event Attendee' }}</h3>
                            <p class="contact-title">Event Participant</p>
                            <p class="contact-org">{{ $order->event->name }}</p>
                        </div>
                    </div>

                    <!-- Event Details -->
                    <div class="event-details">
                        <h4>Event Information</h4>
                        <div class="event-info">
                            <span>Date:</span>
                            <strong>{{ $order->event->start_date->format('F j, Y') }}</strong>
                        </div>
                        <div class="event-info">
                            <span>Time:</span>
                            <strong>{{ $order->event->start_date->format('g:i A') }} - {{ $order->event->end_date->format('g:i A') }}</strong>
                        </div>
                        <div class="event-info">
                            <span>Venue:</span>
                            <strong>{{ $order->event->venue }}</strong>
                        </div>
                        <div class="event-info">
                            <span>Ticket Type:</span>
                            <strong>{{ $item->ticket->name }}</strong>
                        </div>
                        <div class="event-info">
                            <span>Price:</span>
                            <strong>{{ number_format($item->price / 100, 2) }} {{ $order->currency }}</strong>
                        </div>
                    </div>

                    <!-- Social Icons Placeholder -->
                    <div class="social-icons">
                        <div class="social-icon"></div>
                        <div class="social-icon"></div>
                        <div class="social-icon"></div>
                        <div class="social-icon"></div>
                        <div class="social-icon"></div>
                        <div class="social-icon"></div>
                    </div>
                </div>

                <!-- Barcode Section -->
                <div class="ticket-barcode">
                    <div class="serial-number">Serial No. {{ $item->ticket_code }}</div>
                    <div class="barcode-placeholder"></div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Call to Action -->
        <div style="text-align: center;">
            <a href="{{ route('events.bizseed') }}" class="cta-button">
                View Event Details
            </a>
        </div>

        <!-- Instructions -->
        <div style="background: rgba(255, 255, 255, 0.1); border-radius: 15px; padding: 20px; margin-top: 30px; color: white; text-align: center;">
            <h3 style="margin: 0 0 10px 0; font-size: 18px;">Important Instructions</h3>
            <p style="margin: 0; font-size: 14px; line-height: 1.5;">
                Please present your ticket codes at the event entrance. Save this email or take screenshots of your tickets for easy access at the venue.
            </p>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>Thank you for choosing {{ config('app.name') }}!</p>
            <p>For support, contact us at support@linkmyexpo.com</p>
        </div>
    </div>
</body>
</html>