<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ admin_is_rtl() ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{config('admin.title')}} | {{ trans('aliakel-admin::admin.two_factor') }}</title>

  @if(!is_null($favicon = Admin::favicon()))
  <link rel="shortcut icon" href="{{$favicon}}">
  @endif

  <link rel="stylesheet" href="{{ admin_asset("vendor/laravel-admin/laravel-admin/admin.css") }}">
  @if(admin_is_rtl())
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap">
  @endif
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 px-4 {{ admin_is_rtl() ? 'font-cairo' : '' }}" data-skin="{{ config('admin.skin') }}">
  <div class="w-full max-w-sm rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h1 class="mb-1 block text-center text-2xl font-semibold text-slate-900">{{ trans('aliakel-admin::admin.two_factor') }}</h1>

    @if($recoveryCodes = session('two_factor_recovery_codes'))
      <p class="mb-4 text-center text-sm text-slate-500">{{ trans('aliakel-admin::admin.two_factor_recovery_help') }}</p>
      <pre class="mb-4 text-center text-sm" dir="ltr">{{ implode("\n", $recoveryCodes) }}</pre>
      <div class="text-center">
        <a href="{{ admin_url('/') }}" class="btn btn-primary">{{ trans('aliakel-admin::admin.two_factor_continue') }}</a>
      </div>
    @else
      <p class="mb-4 text-center text-sm text-slate-500">{{ trans('aliakel-admin::admin.two_factor_'.$step.'_help') }}</p>

      @if($step === 'setup')
      <div class="mb-3 flex justify-center">{!! $qrCode !!}</div>
      <p class="mb-4 text-center text-sm text-slate-600" dir="ltr"><code>{{ implode(' ', str_split($secret, 4)) }}</code></p>
      @endif

      <form action="{{ admin_url('auth/two-factor'.['setup' => '/enable', 'challenge' => '', 'manage' => '/disable'][$step]) }}" method="post" class="space-y-4">
        <div>
          @foreach($errors->get('code') as $message)
            <p class="mb-1 text-sm text-red-600" role="alert">{!! admin_icon('fa-times-circle-o') !!} {{$message}}</p>
          @endforeach
          <input type="text" class="form-control" dir="ltr" name="code" aria-label="{{ trans('aliakel-admin::admin.two_factor_code') }}" placeholder="{{ trans('aliakel-admin::admin.two_factor_code') }}" autocomplete="one-time-code" @if($step === 'setup')inputmode="numeric"@endif required autofocus>
        </div>
        @if($step !== 'manage' && ($trustDays = \AliAkel\Admin\Auth\TwoFactor::trustDays()))
        <label class="inline-flex items-center gap-2 text-sm text-slate-600">
          <input type="checkbox" name="trust_device" value="1">
          {{ trans('aliakel-admin::admin.two_factor_trust', ['days' => $trustDays]) }}
        </label>
        @endif
        <input type="hidden" name="_token" value="{{ csrf_token() }}">
        <div class="flex items-center justify-between gap-3">
          @if($step === 'manage' || ($step === 'setup' && !config('admin.two_factor.force')))
          <a href="{{ admin_url('/') }}" class="text-sm text-slate-500">{{ trans('aliakel-admin::admin.two_factor_back') }}</a>
          @else
          <a href="{{ admin_url('auth/logout') }}" class="text-sm text-slate-500">{{ trans('admin.logout') }}</a>
          @endif
          <button type="submit" class="btn {{ $step === 'manage' ? 'btn-danger' : 'btn-primary' }}">{{ trans('aliakel-admin::admin.two_factor_'.$step.'_submit') }}</button>
        </div>
      </form>
    @endif
  </div>
</body>
</html>
