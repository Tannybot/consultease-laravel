@php $home = $about ? url('/') : ''; @endphp
<header class="mast">
    <div class="mast-panel">
        <x-brand />
        <button class="menu-toggle" type="button" aria-label="Navigation menu" aria-expanded="false" aria-controls="navigation" hidden>
            <x-icon name="menu" /><x-icon name="close" />
        </button>
        <nav id="navigation" aria-label="Main">
            <a href="{{ $home }}#main" @unless($about) aria-current="page" @endunless><x-icon name="dashboard" /> Home</a>
            <a href="{{ $home }}#about"><x-icon name="book" /> How it works</a>
            @foreach(__('guides') as $role => $guide)
                <details name="navigation">
                    <summary><x-icon :name="$role === 'student' ? 'cap' : 'faculty'" /> For {{ $role === 'student' ? 'students' : 'faculty' }} <x-icon name="right" /></summary>
                    <div class="nav-list">
                        @foreach($guide['steps'] as $title => $text)
                            <a href="{{ $home }}#{{ $role }}-{{ $loop->iteration }}">{{ $title }}</a>
                        @endforeach
                        <a href="{{ route('signup.'.$role) }}">{{ ucfirst($role) }} sign up <x-icon name="diagonal" /></a>
                    </div>
                </details>
            @endforeach
            <a href="{{ $home }}#faq"><x-icon name="chat" /> FAQs</a>
            <a href="{{ route('about') }}" @if($about) aria-current="page" @endif><x-icon name="users" /> About Us</a>
            @unless(isset($dashboard))
                <a class="mobile-create" href="{{ route('signup') }}"><x-icon name="plus" /> Create account</a>
            @endunless
        </nav>
        @isset($dashboard)
            @include('shared.promo', ['title' => 'Your consultations', 'label' => 'Go to dashboard', 'href' => $dashboard])
        @else
            @include('shared.promo', ['title' => 'Ready to meet?', 'label' => 'Join ConsultEase', 'href' => route('signup')])
        @endisset
    </div>
    @if($about)
        <div class="about-crumb"><a href="{{ url('/') }}">Home</a><x-icon name="right" /> About Us</div>
    @else
        <div class="guide-search" role="search" hidden>
            <x-icon name="search" />
            <input aria-label="Find a guide" type="search" placeholder="Search guides and FAQs" autocomplete="off" aria-controls="guide-results">
            <div id="guide-results" hidden></div>
        </div>
    @endif
    <x-theme-toggle />
    <div class="account-links">
        @isset($dashboard)
            <a href="{{ $dashboard }}">Dashboard</a>
        @else
            @unless($about)
                <a href="{{ route('about') }}">About Us</a>
            @endunless
            <a href="{{ route('login') }}" data-login>Sign in</a>
            <a href="{{ route('signup') }}" class="ce-button" data-magnet>Create account</a>
        @endisset
    </div>
</header>
