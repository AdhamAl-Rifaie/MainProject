@extends('dashboard.layout')
@section('title', $pharmacy->name)

@section('content')
    <a href="{{ route('dashboard') }}">All pharmacies</a>
    <h1>{{ $pharmacy->name }}</h1>

    <section>
        <p>{{ $pharmacy->address }}</p>
        <p>Status <strong>{{ ucfirst($pharmacy->status) }}</strong></p>
        <div class="actions">
            <form method="post" action="{{ route('dashboard.pharmacies.status', $pharmacy) }}">
                @csrf @method('PATCH')
                @if ($pharmacy->status === \App\Models\Pharmacy::SUSPENDED)
                    <button name="status" value="pending">Reopen for owner confirmation</button>
                @else
                    <button class="danger" name="status" value="suspended">Suspend pharmacy</button>
                @endif
            </form>
            <form method="post" action="{{ route('dashboard.pharmacies.destroy', $pharmacy) }}"
                  onsubmit="return window.confirm('Remove this pharmacy from the marketplace?')">
                @csrf @method('DELETE')
                <button class="danger">Remove pharmacy</button>
            </form>
        </div>
    </section>

    <section>
        <h2>Assign staff</h2>
        <form method="get" action="{{ route('dashboard.pharmacies.manage', $pharmacy) }}">
            <label>Account email <input name="email" type="email" value="{{ request('email') }}" required></label>
            <button>Find account</button>
        </form>
        @if ($candidate)
            <form method="post" action="{{ route('dashboard.pharmacies.staff.assign', $pharmacy) }}">
                @csrf @method('PUT')
                <input type="hidden" name="user_id" value="{{ $candidate->id }}">
                <p>{{ $candidate->name }} ({{ $candidate->email }})</p>
                @unless ($candidate->email_verified_at)
                    <p>Confirm the account belongs to the intended staff member before assigning access.</p>
                @endunless
                <label>Role at this pharmacy
                    <select name="role" required>
                        <option value="pharmacy_staff">Pharmacy staff</option>
                        <option value="admin">Pharmacy admin</option>
                        <option value="owner">Owner</option>
                    </select>
                </label>
                <button>Save assignment</button>
            </form>
        @elseif (request()->filled('email'))
            <p>No eligible account found.</p>
        @endif
    </section>

    <section>
        <h2>Staff</h2>
        <div class="table-scroll">
            <table>
                <thead><tr><th>Account</th><th>Role</th><th>Account status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse ($staff as $member)
                    <tr>
                        <td>{{ $member->name }}<br>{{ $member->email }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $member->pivot->role)) }}</td>
                        <td>{{ $member->suspended_at ? 'Suspended' : 'Enabled' }}</td>
                        <td class="actions">
                            <form method="post" action="{{ route('dashboard.pharmacies.staff.status', [$pharmacy, $member]) }}"
                                  @unless ($member->suspended_at) onsubmit="return window.confirm('Suspend this account across all pharmacies and devices?')" @endunless>
                                @csrf @method('PATCH')
                                <button name="suspended" value="{{ $member->suspended_at ? '0' : '1' }}">
                                    {{ $member->suspended_at ? 'Enable account' : 'Suspend account' }}
                                </button>
                            </form>
                            <form method="post" action="{{ route('dashboard.pharmacies.staff.remove', [$pharmacy, $member]) }}"
                                  onsubmit="return window.confirm('Remove this pharmacy assignment?')">
                                @csrf @method('DELETE')
                                <button>Remove assignment</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">No assigned staff.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $staff->links('pagination::simple-tailwind') }}
    </section>
@endsection
