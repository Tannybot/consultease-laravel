<section class="ce-hero">
    <div class="ce-kicker">Consultation hub</div>
    <h2>Welcome back, <span>{{ explode(' ', trim($name))[0] }}.</span></h2>
    <p>{{ $summary }}</p>
    <div class="ce-actions">
        @foreach($actions as [$symbol, $text, $url])
            <a href="{{ $url }}" class="ce-button {{ $loop->first ? 'bright' : 'ghost' }}">
                <x-icon :name="$symbol" /> {{ $text }}
            </a>
        @endforeach
    </div>
</section>
<div class="ce-metrics">
    @foreach($metrics as [$symbol, $text, $value, $note, $target])
        <a class="ce-metric" href="{{ route($target) }}">
            <span class="ce-tile"><x-icon :name="$symbol" /></span>
            <span>{{ $text }}</span>
            <strong>{{ $value }}</strong>
            <small>{{ $note }}</small>
        </a>
    @endforeach
</div>
<div class="ce-overview">
    @include('shared.agenda')
    <aside class="ce-tip">
        <div class="ce-kicker"><x-icon name="tip" /> Quick tip</div>
        <h2>{{ $tip }}</h2>
        <p>{{ $detail }}</p>
        <a class="ce-button" href="{{ $guideUrl }}">{{ $guideLabel }} <x-icon name="arrow" /></a>
    </aside>
</div>
