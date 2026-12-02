<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>حساب أجزخانة</title>
    <style>
        body { margin: 0; background: #eff6ff; color: #172b46; font: 16px system-ui, sans-serif; }
        main { max-width: 28rem; margin: 8vh auto; padding: 1.5rem; }
        section { padding: 1.5rem; border-radius: 1rem; background: white; box-shadow: 0 6px 24px #172b4610; }
        label, form { display: grid; gap: .75rem; }
        input, button { box-sizing: border-box; width: 100%; padding: .75rem; border-radius: .5rem; font: inherit; }
        input { border: 1px solid #b6c7dc; }
        button { border: 0; background: #135ac1; color: white; cursor: pointer; }
        [role="alert"] { color: #a62236; }
    </style>
</head>
<body>
<main><section>
    <h1>حساب أجزخانة</h1>
    @if ($errors->any())
        <ul role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    @if ($mode === 'forgot')
        <h2>استعادة كلمة المرور</h2>
        <form method="post" action="{{ route('password.email') }}">
            @csrf
            <label>البريد الإلكتروني <input type="email" dir="ltr" name="email" value="{{ old('email') }}" required></label>
            <button>إرسال رابط الاستعادة</button>
        </form>
    @elseif ($mode === 'reset')
        <h2>إعادة تعيين كلمة المرور</h2>
        <form method="post" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label>البريد الإلكتروني <input type="email" dir="ltr" readonly name="email" value="{{ $email }}"></label>
            <label>كلمة المرور الجديدة <input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
            <label>تأكيد كلمة المرور <input type="password" name="password_confirmation" autocomplete="new-password" required></label>
            <button>حفظ كلمة المرور</button>
        </form>
    @elseif ($mode === 'verify')
        <form method="post" action="{{ $action }}">@csrf<button>تأكيد البريد الإلكتروني</button></form>
    @elseif ($mode === 'invite')
        <h2>دعوة للانضمام إلى {{ $pharmacy }}</h2>
        <p>{{ $invitedAsManager ? 'مدير الصيدلية' : 'موظف في الصيدلية' }}</p>
        <p><bdi>{{ $email }}</bdi></p>
        @if ($requiresVerification)
            <p>استعد كلمة المرور وأكّد البريد الإلكتروني للحساب الحالي قبل قبول الدعوة.</p>
        @endif
        <form method="post" action="{{ $action }}">
            @csrf
            @unless ($registered)
                <label>الاسم <input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="255" required></label>
                <label>كلمة المرور <input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
                <label>تأكيد كلمة المرور <input type="password" name="password_confirmation" autocomplete="new-password" required></label>
            @endunless
            <button>قبول الدعوة</button>
        </form>
    @else
        <p role="status">{{ $message }}</p>
    @endif
</section></main>
</body>
</html>
