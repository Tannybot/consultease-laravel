@extends('layouts.access', [
    'title' => $label,
    'tag' => 'Confirm appointment',
    'icon' => 'check',
    'intro' => $session->title,
])

@section('content')
    <form class="auth-form confirmation-form" action="{{ $action }}" method="POST">
        @csrf
        <strong><x-icon name="calendar" /> {{ $session->scheduledate }} at {{ substr($session->scheduletime, 0, 5) }}</strong>
        @if(isset($booking))
            <p>{{ $session->facname }} / Manila time</p>
            <label>Meeting type
                <select name="mode" class="input-text" required><option>Face-to-face</option><option>Online</option></select>
            </label>
            <label>Category
                <select name="category" class="input-text" required>
                    @foreach(\App\Services\Appointments::CATEGORIES as $category)
                        <option>{{ $category }}</option>
                    @endforeach
                </select>
            </label>
            <label>Purpose<input class="input-text" name="purpose" type="text" required maxlength="1000" value="{{ session('draft_id') == $session->scheduleid ? session('draft_purpose') : '' }}"></label>
            <label>Accommodation request (optional)<input class="input-text" name="accommodation" type="text" maxlength="500"></label>
            <small>Only you and your faculty member see these notes. Faculty confirmation is required.</small>
        @else
            <label>Consultation outcome<input class="input-text" name="outcome" required maxlength="2000"></label>
            <label>Follow-up (optional)<input class="input-text" name="follow_up" maxlength="1000"></label>
        @endif
        <div class="auth-actions">
            <a class="ce-button soft" href="{{ $back }}">Cancel</a>
            <button class="ce-button" type="submit">{{ $label }}</button>
        </div>
    </form>
@endsection
