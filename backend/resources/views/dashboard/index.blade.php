@extends('dashboard.layout')
@section('title', 'Dashboard')

@section('content')
    <h1>{{ $developer ? 'Marketplace operations' : 'Your pharmacies' }}</h1>

    @if ($developer)
        <section>
            <h2>Marketplace totals</h2>
            <dl class="metrics">
                @foreach ([
                    'total_users' => 'Users',
                    'total_customers' => 'Customers',
                    'enabled_customers' => 'Enabled customers',
                    'active_customers' => 'Active in 30 days',
                    'online_customers' => 'Seen in 5 minutes',
                    'total_pharmacies' => 'Pharmacies',
                    'active_pharmacies' => 'Active pharmacies',
                    'pending_pharmacies' => 'Pending pharmacies',
                    'suspended_pharmacies' => 'Suspended pharmacies',
                    'total_products' => 'Product records',
                ] as $key => $label)
                    <div><dt>{{ $label }}</dt><dd>{{ number_format($metrics[$key]) }}</dd></div>
                @endforeach
            </dl>
        </section>

        @if ($suspendedStaff->isNotEmpty() || $suspendedStaff->currentPage() > 1)
            <section>
                <h2>Suspended staff accounts</h2>
                @foreach ($suspendedStaff as $member)
                    <form class="actions" method="post" action="{{ route('dashboard.staff.enable', $member) }}">
                        @csrf @method('PATCH')
                        <span>{{ $member->name }} ({{ $member->email }})</span>
                        <button>Enable account</button>
                    </form>
                @endforeach
                {{ $suspendedStaff->withQueryString()->links('pagination::simple-tailwind') }}
            </section>
        @endif

        <section>
            <h2>Add pharmacy</h2>
            <form method="post" action="{{ route('dashboard.pharmacies.store') }}">
                @csrf
                <div class="fields">
                    <label>Name <input name="name" value="{{ old('name') }}" maxlength="255" required></label>
                    <label>Address <input name="address" value="{{ old('address') }}" maxlength="255" required></label>
                    <label>Email <input name="email" type="email" value="{{ old('email') }}" maxlength="255"></label>
                    <label>Phone <input name="phone" type="tel" value="{{ old('phone') }}" maxlength="255"></label>
                </div>
                <button>Add pharmacy</button>
            </form>
        </section>
    @endif

    <section>
        @if ($developer)
            <h2>Pharmacies</h2>
        @endif
        <div class="table-scroll">
            <table>
                <thead><tr><th>Name</th><th>Address</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                @forelse ($pharmacies as $pharmacy)
                    <tr>
                        <td>{{ $pharmacy->name }}</td>
                        <td>{{ $pharmacy->address }}</td>
                        <td>{{ ucfirst($pharmacy->status) }}</td>
                        <td>
                            @if ($developer)
                                <a href="{{ route('dashboard.pharmacies.manage', $pharmacy) }}">Manage pharmacy</a>
                            @elseif ($pharmacy->pivot->role === \App\Models\User::ROLE_OWNER && $pharmacy->status === \App\Models\Pharmacy::PENDING)
                                <form method="post" action="{{ route('dashboard.pharmacies.confirm', $pharmacy) }}">
                                    @csrf <button>Confirm pharmacy</button>
                                </form>
                            @else
                                {{ ucfirst(str_replace('_', ' ', $pharmacy->pivot->role)) }}
                            @endif
                            @if (!$developer && app()->environment('local') && $pharmacy->status === \App\Models\Pharmacy::ACTIVE)
                                <a href="{{ route('dashboard.pickup-orders.index', $pharmacy) }}">Pickup orders</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">No pharmacies found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $pharmacies->withQueryString()->links('pagination::simple-tailwind') }}
    </section>
@endsection
