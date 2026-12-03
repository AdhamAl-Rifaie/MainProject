@extends('dashboard.layout')

@section('content')
    <a href="{{ route('dashboard') }}">All pharmacies</a>
    <h1>Pickup orders</h1>
    @forelse ($orders as $order)
        <section>
            <h2>Order #{{ $order->id }} · {{ $order->pharmacy_name }}</h2>
            @php($status = $order->currentStatus())
            <p>{{ ucfirst(str_replace('_', ' ', $status)) }} · {{ number_format($order->total_minor / 100, 2) }} EGP</p>
            <dl>
                <dt>Customer</dt><dd>{{ $order->customer->name }} (#{{ $order->customer->id }})</dd>
                <dt>Email</dt><dd>{{ $order->customer->email }}</dd>
                <dt>Phone</dt><dd>{{ $order->customer->verified_phone ?? 'Unavailable' }}</dd>
            </dl>
            <ul>
                @foreach ($order->items as $item)
                    <li>{{ $item->quantity }} × {{ $item->product_name }} {{ $item->package_label }}</li>
                @endforeach
            </ul>
            @if ($canAdvance)
                <div class="actions">
                    @foreach (\App\Domain\Orders\Models\Order::TRANSITIONS[$status] ?? [] as $next)
                        <form method="post" action="{{ route('dashboard.pickup-orders.update', [$pharmacyId, $order]) }}">
                            @csrf
                            @method('PATCH')
                            <button name="status" value="{{ $next }}">{{ ucfirst(str_replace('_', ' ', $next)) }}</button>
                        </form>
                    @endforeach
                </div>
            @endif
        </section>
    @empty
        <p>No pickup orders yet.</p>
    @endforelse
    {{ $orders->links() }}
@endsection
